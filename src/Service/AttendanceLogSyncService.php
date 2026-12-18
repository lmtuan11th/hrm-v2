<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttendanceLog;
use App\Model\Table\AttendanceLogsTable;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Core\Configure;
use Cake\Database\Driver\Sqlserver;
use Cake\Log\Log;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Throwable;

final class AttendanceLogSyncService
{
    private const BATCH_SIZE = 500;
    private const COUNTERS = [
        'read', 'inserted', 'existing', 'unknown_employee', 'ambiguous_employee',
        'unknown_device', 'invalid', 'failed', 'filtered',
    ];

    /** Use the caller’s locator for both web requests and isolated jobs. */
    public function __construct(
        private readonly AttendanceLogsTable $logs,
        private readonly LocatorInterface $tables,
    ) {
    }

    /** Reject the entire configuration if a serial or location is ambiguous. */
    public function devices(array $locations): array
    {
        $names = array_column($locations, 'name', 'id');
        $config = Configure::read('HRM.attendanceLogDevices');
        $devices = [];
        if (!is_array($config) || !array_is_list($config)) {
            return [];
        }
        foreach ($config as $item) {
            $serial = $item['serial'] ?? null;
            $location = $item['location_id'] ?? null;
            if (
                !is_string($serial) || $serial === '' || $serial !== trim($serial) || mb_strlen($serial) > 32
                || isset($devices[$serial]) || !is_int($location) || empty($names[$location])
                || mb_strlen($names[$location]) > 50
            ) {
                return [];
            }
            $devices[$serial] = ['serial' => $serial, 'location_id' => $location, 'name' => $names[$location]];
        }

        return $devices;
    }

    /** Expand only existing units before any access to the source. */
    public function organizationIds(mixed $values): array
    {
        if (!is_array($values) || !array_is_list($values)) {
            throw new ApiProblemException('Đơn vị phải là danh sách ID.', 422);
        }
        if (!$values) {
            return [];
        }
        $ids = array_map($this->positiveId(...), $values);
        $tree = new OrgStructureHierarchyService($this->tables->get('OrgStructures'));
        $expanded = $tree->getSelfAndDescendantIdsForMany($ids);
        if (array_diff($ids, $expanded)) {
            throw new ApiProblemException('Đơn vị không tồn tại hoặc đã lưu trữ.', 422);
        }

        return $expanded;
    }

    /** Do not let malformed IDs fall back to an unfiltered import. */
    private function positiveId(mixed $id): int
    {
        if (
            (!is_int($id) && !is_string($id)) || !preg_match('/^[1-9]\d{0,9}$/D', (string)$id)
            || (int)$id > Rules::MAX_UNSIGNED_ID
        ) {
            throw new ApiProblemException('ID lọc nhật ký không hợp lệ.', 422);
        }

        return (int)$id;
    }

    /** Resolve a bounded request. An empty result must never trigger an unrestricted read. */
    private function scope(array $input): array
    {
        $allowed = ['date_from', 'date_to', 'employee_id', 'location_id', 'machine_no', 'org_structure_ids'];
        if (array_diff(array_keys($input), $allowed)) {
            throw new ApiProblemException('Điều kiện tải log không được hỗ trợ.', 422);
        }
        foreach (['date_from', 'date_to'] as $field) {
            $value = $input[$field] ?? null;
            $date = is_string($value) && preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D', $value)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
            if (!$date || $date->format('Y-m-d') !== $value || $value === '9999-12-31') {
                throw new ApiProblemException('Nhập đủ ngày bắt đầu và kết thúc hợp lệ.', 422);
            }
            $dates[$field] = $date;
        }
        $from = $dates['date_from'];
        $to = $dates['date_to'];
        if ($from > $to || $from->diff($to)->days >= 31) {
            throw new ApiProblemException('Chọn khoảng thời gian từ 1 đến 31 ngày.', 422);
        }
        $orgs = $this->organizationIds($input['org_structure_ids'] ?? []);
        $employee = $input['employee_id'] ?? '';
        $employee = $employee === '' ? null : $this->positiveId($employee);
        $location = $input['location_id'] ?? '';
        $location = $location === '' ? null : $this->positiveId($location);
        $serial = $input['machine_no'] ?? '';
        $locations = OptionService::getReferenceList($this->logs->getConnection(), 'locations');
        $devices = $this->devices($locations);
        if (
            !$devices || Configure::read('HRM.attendanceLogTimezone') !== 'Asia/Ho_Chi_Minh'
            || date_default_timezone_get() !== 'Asia/Ho_Chi_Minh'
        ) {
            throw new ApiProblemException('Cần xác nhận cấu hình máy và múi giờ nguồn trước khi tải.', 422);
        }
        if (
            !is_string($serial) || ($serial !== '' && !isset($devices[$serial]))
            || ($location && !in_array($location, array_column($locations, 'id')))
        ) {
            throw new ApiProblemException('Máy chấm công hoặc địa điểm không hợp lệ.', 422);
        }
        $serials = [];
        if ($location || $serial !== '') {
            $devices = array_filter($devices, static fn($d) => (!$location || $location === $d['location_id'])
                && ($serial === '' || $serial === $d['serial']));
            $serials = array_column($devices, 'serial');
        }
        $badge = null;
        if ($employee || $orgs) {
            $query = $this->tables->get('Employees')->find()->select(['card_code'])
                ->where(Rules::active('Employees'))
                ->where(['Employees.card_code IS NOT' => null, 'Employees.card_code !=' => '']);
            if ($employee) {
                $query->where(['Employees.id' => $employee]);
            }
            if ($orgs) {
                $query->where(['Employees.org_structure_id IN' => $orgs]);
            }
            $first = $query->first();
            if (!$first || trim($first->card_code) === '') {
                return [];
            }
            if ($employee) {
                $badge = trim($first->card_code);
            }
        }
        $start = $from->format('Y-m-d H:i:s');
        $stop = $to->modify('+1 day')->format('Y-m-d H:i:s');

        return $devices ? compact('start', 'stop', 'orgs', 'employee', 'devices', 'serials', 'badge') : [];
    }

    /** Stream source events and return counts for committed and unprocessed rows. */
    public function sync(array $input, int $actor): array
    {
        $begin = hrtime(true);
        $this->positiveId($actor);
        $scope = $this->scope($input);
        $stats = array_fill_keys(self::COUNTERS, 0);
        $status = 'success';
        $batch = [];
        $stage = 'source';
        try {
            if ($scope) {
                $source = $this->tables->get('AttCheckInOut');
                $driver = $source->getConnection()->getDriver();
                if ($driver instanceof Sqlserver) {
                    $config = $driver->config();
                    foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
                        if ((string)($config[$key] ?? '') === '' || !$config['port']) {
                            throw new RuntimeException('Missing source configuration');
                        }
                    }
                }
                $idField = (string)Configure::read('HRM.attendanceLogSourceId');
                $events = $source->events(
                    $scope['start'],
                    $scope['stop'],
                    $scope['badge'],
                    $scope['serials'],
                    $idField,
                );
                foreach ($events as $event) {
                    $stats['read']++;
                    $batch[] = $event;
                    if (count($batch) === self::BATCH_SIZE) {
                        $stage = 'batch';
                        $this->commitBatch($batch, $scope, $actor, $stats);
                        $batch = [];
                        $stage = 'source';
                    }
                }
                if ($batch) {
                    $stage = 'batch';
                    $this->commitBatch($batch, $scope, $actor, $stats);
                }
            }
            $unmapped = $stats['unknown_employee'] + $stats['ambiguous_employee'] + $stats['unknown_device'];
            if ($unmapped || $stats['invalid']) {
                $status = 'partial';
            }
        } catch (Throwable $error) {
            $stats['failed'] = $stats['read'] - array_sum(array_diff_key($stats, ['read' => true]));
            $status = $stats['inserted'] || $stats['existing'] ? 'partial' : 'failed';
            $stats['error_stage'] = $stage;
            Log::error('Attendance log sync failed at ' . $stage . ' (' . $error::class . ')');
        }

        return $stats + ['status' => $status, 'elapsed_ms' => (int)round((hrtime(true) - $begin) / 1e6)];
    }

    /** Only publish insertion counts after the MySQL transaction succeeds. */
    private function commitBatch(array $batch, array $scope, int $actor, array &$stats): void
    {
        $db = $this->logs->getConnection();
        $counts = array_fill_keys(self::COUNTERS, 0);
        $rows = $this->mapRows($batch, $scope, $actor, $counts);
        foreach ($counts as $key => $count) {
            $stats[$key] += $count;
        }
        if ($rows) {
            $inserted = Rules::write($db, fn() => $this->insertMissing($rows));
            $stats['inserted'] += $inserted;
            $stats['existing'] += count($rows) - $inserted;
        }
    }

    /** Retrieve all possible badge owners, including people outside the requested unit. */
    private function employees(array $badges): array
    {
        $db = $this->logs->getConnection();
        $employees = $db->selectQuery()->from(['e' => 'employees'])
            ->select([
                'id', 'card_code', 'date_card_code', 'date_employment', 'date_quit', 'location_id', 'org_structure_id',
            ])
            ->where(Rules::active('e'))->where(['card_code IN' => $badges])->execute()->fetchAll('assoc');
        $byBadge = $history = [];
        foreach ($employees as $row) {
            $byBadge['#' . trim($row['card_code'])][] = $row;
        }
        if ($employees) {
            $records = $db->selectQuery()->from(['h' => 'work_histories'])
                ->select(['employee_id', 'location_id', 'date_effective', 'date_expiry'])
                ->where(Rules::active('h'))->where(['employee_id IN' => array_column($employees, 'id')])->execute();
            foreach ($records->fetchAll('assoc') as $record) {
                $history[$record['employee_id']][] = $record;
            }
        }

        return [$byBadge, $history];
    }

    /** Use the device location only to disambiguate an otherwise shared badge. */
    private function resolve(array $matches, array $history, string $day, int $location): array
    {
        $eligible = $local = [];
        foreach ($matches as $row) {
            if (
                substr((string)$row['date_employment'], 0, 10) > $day
                || substr((string)$row['date_card_code'], 0, 10) > $day
                || ($row['date_quit'] && substr($row['date_quit'], 0, 10) <= $day)
            ) {
                continue;
            }
            $eligible[] = $row;
            $records = $history[$row['id']] ?? [];
            $locations = $records ? [] : [(int)$row['location_id']];
            foreach ($records as $record) {
                if (
                    $record['date_effective'] && substr($record['date_effective'], 0, 10) <= $day
                    && (!$record['date_expiry'] || substr($record['date_expiry'], 0, 10) >= $day)
                ) {
                    $locations[] = (int)$record['location_id'];
                }
            }
            if (in_array($location, $locations, true)) {
                $local[] = $row;
            }
        }

        return count($eligible) > 1 && count($local) === 1 ? $local : $eligible;
    }

    /** Preserve source precision for identity and seconds for HRM consumption. */
    private function mapRows(array $batch, array $scope, int $actor, array &$counts): array
    {
        $badges = array_unique(array_map(static fn($event) => trim((string)$event['badge']), $batch));
        [$employees, $history] = $this->employees(array_values($badges));
        $rows = [];
        foreach ($batch as $event) {
            $serial = trim((string)$event['serial']);
            $device = $scope['devices'][$serial] ?? null;
            if (!$device) {
                $counts['unknown_device']++;
                continue;
            }
            $type = match (strtoupper(trim((string)$event['direction']))) {
                'I', 'IN' => 'In',
                'O', 'OUT' => 'Out',
                default => null,
            };
            $raw = $event['punched'];
            $time = $raw instanceof DateTimeInterface
                ? $raw->format('Y-m-d H:i:s.u') : str_replace('T', ' ', (string)$raw);
            $second = substr($time, 0, 19);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $second);
            if (
                !$type || !$date || $date->format('Y-m-d H:i:s') !== $second
                || !preg_match('/^.{19}(\.\d{1,7})?$/D', $time)
                || $second < $scope['start'] || $second >= $scope['stop']
                || (array_key_exists('event_id', $event) && trim((string)$event['event_id']) === '')
            ) {
                $counts['invalid']++;
                continue;
            }
            $badge = trim((string)$event['badge']);
            $matches = $this->resolve(
                $badge === '' ? [] : ($employees['#' . $badge] ?? []),
                $history,
                substr($second, 0, 10),
                $device['location_id'],
            );
            if (count($matches) !== 1) {
                $counts[$matches ? 'ambiguous_employee' : 'unknown_employee']++;
                continue;
            }
            $employee = $matches[0];
            if (
                ($scope['employee'] && $scope['employee'] !== (int)$employee['id'])
                || ($scope['orgs'] && !in_array((int)$employee['org_structure_id'], $scope['orgs'], true))
            ) {
                $counts['filtered']++;
                continue;
            }
            $identity = isset($event['event_id']) ? ['id', (string)$event['event_id']]
                : ['punch', $badge, $second, rtrim(substr($time, 20), '0'), $serial];
            $code = 'SQL:' . substr(hash('sha256', json_encode(['attlog', $identity], JSON_THROW_ON_ERROR)), 0, 28);
            if (isset($rows[$code])) {
                $counts['existing']++;
                continue;
            }
            $rows[$code] = [
                'code' => $code,
                'employee_id' => (int)$employee['id'],
                'card_code' => $badge,
                'machine_no' => $serial,
                'location' => $device['name'],
                'time_log' => $second,
                'log_type' => $type,
                'status_type' => 'Valid',
                'created_by' => (string)$actor,
                'modified_by' => (string)$actor,
                'is_deleted' => false,
            ];
        }

        return $rows;
    }

    /** Caller holds the shared MySQL lock until commit. Include tombstones and pre-import rows. */
    private function insertMissing(array $rows): int
    {
        $times = array_column($rows, 'time_log');
        $existing = $this->logs->getConnection()->selectQuery()->useWriteRole()->from('attendance_logs')
            ->select(['code', 'employee_id', 'time_log', 'machine_no'])
            ->where(['OR' => [
                'code IN' => array_keys($rows),
                'AND' => [
                    'employee_id IN' => array_unique(array_column($rows, 'employee_id')),
                    'time_log >=' => min($times),
                    'time_log <=' => max($times),
                ],
            ]])->execute();
        $legacy = [];
        foreach ($existing->fetchAll('assoc') as $old) {
            unset($rows[$old['code']]);
            if (AttendanceLog::origin($old['code']) === 'legacy') {
                $legacy[$old['employee_id']][$old['time_log']][$old['machine_no']] = true;
            }
        }
        foreach ($rows as $code => $row) {
            if (isset($legacy[$row['employee_id']][$row['time_log']][$row['machine_no']])) {
                unset($rows[$code]);
            }
        }
        if (!$rows) {
            return 0;
        }
        $fields = array_keys(reset($rows));
        $entities = $this->logs->newEntities(array_values($rows), [
            'fields' => $fields,
            'accessibleFields' => array_fill_keys($fields, true),
            'associated' => [],
        ]);
        $this->logs->saveManyOrFail($entities, ['atomic' => false, 'associated' => []]);

        return count($entities);
    }
}
