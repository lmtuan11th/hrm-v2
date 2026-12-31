<?php
declare(strict_types=1);

namespace App\Service\Portal;

use App\Model\Entity\PortalAccess;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyEvidenceService;
use App\Service\DutyFields;
use App\Service\DutySnapshot;
use App\Service\Report\WorkdayReportAssignments;
use Cake\ORM\Locator\LocatorAwareTrait;
use DateTimeImmutable;

final class PortalDutyService
{
    use LocatorAwareTrait;

    public function __construct(private readonly PortalAccess $access)
    {
    }

    /** The evidence reader includes the preceding night and the following rest date. */
    public function duties(DateTimeImmutable $start, DateTimeImmutable $end, bool $plansOnly = false): array
    {
        $from = $start->format('Y-m-d');
        $to = $end->format('Y-m-d');
        $id = $this->access->employeeId;
        $context = $this->approved($from, $to);
        $assignments = new WorkdayReportAssignments($this->fetchTable('WorkHistories'));
        $assignments->load([$id], ['date_from' => $start->modify('-1 day')->format('Y-m-d'), 'date_to' => $to]);
        $records = [];
        if (!$plansOnly && $context['duties']) {
            $query = $this->fetchTable('Workdays')->find('visible')->useWriteRole()
                ->select(['work_date', 'shift_id', 'in_time_root', 'out_time_root', 'work_hours'])
                ->where(['employee_id' => $id, 'work_date >=' => $from, 'work_date <' => $end->modify('+1 day')->format('Y-m-d')])
                ->enableHydration(false);
            foreach ($query as $row) {
                $day = DutyFields::day($row['work_date']);
                if ($assignments->forDay($id, $day)['tracking'] !== 'NoInOut') {
                    $records[$day][] = Rules::dates($row, ['in_time_root', 'out_time_root']);
                }
            }
        }
        $days = (new DutyEvidenceService())->period($context, $from, $to, $records);
        $result = [];
        foreach ($days as $date => $day) {
            foreach ($day['turns'] ?? [] as $turn) {
                $result[$date]['turns'][] = [
                    'type' => $turn['duty_type_name'],
                    'code' => $turn['duty_type_code'],
                    'unit' => $assignments->forDay($id, $date)['org_structure_name'],
                    'windows' => $turn['windows'],
                    'status' => $turn['status_label'],
                    'rest_date' => $turn['rest']['rest_date'] ?? null,
                    'policy' => $turn['policy_name'],
                    'requires_log' => $turn['requires_attendance_log'],
                    'confirmation' => $plansOnly ? null : ($turn['warning'] ?? 'Đã xác nhận'),
                ];
            }
            foreach ($day['rests'] ?? [] as $rest) {
                if ($rest['linked']) {
                    $result[$date]['rests'][] = [
                        'duty_date' => $rest['duty_date'],
                        'type' => $rest['duty_type_name'],
                        'rest_type' => $rest['rest_type_label'],
                        'policy' => $rest['policy_name'],
                    ];
                }
            }
        }
        if (!$plansOnly) {
            $this->addSavedResults($result, $context, $days, $from, $to);
        }
        ksort($result);

        return $result;
    }

    private function approved(string $from, string $to): array
    {
        $db = $this->fetchTable('WorkHistories')->getConnection();
        $id = $this->access->employeeId;
        $context = (new DutyEvidenceService())->load($db, [$id], $from, $to)[$id] ?? [];
        $context['duties'] = array_filter($context['duties'] ?? [], static fn(array $row): bool =>
            $row['status'] === 'Approved' && (int)$row['employee_id'] === $id
        );
        $context['rests'] = array_intersect_key($context['rests'] ?? [], $context['duties']);
        return $context;
    }

    /** Validate both the saved owner and every underlying assignment before displaying a credit. */
    public function verifiedResults(string $from, string $to, array $snapshots): array
    {
        if (!$snapshots) {
            return [];
        }
        $context = $this->approved($from, $to);
        $days = (new DutyEvidenceService())->period($context, $from, $to, []);

        return array_filter($snapshots, fn(array $rows, string $day): bool =>
            $this->validSources($rows, $context, $days[$day] ?? []), ARRAY_FILTER_USE_BOTH);
    }

    /** A rest in the new month may be stored in a different attendance period. */
    private function addSavedResults(array &$result, array $context, array $days, string $from, string $to): void
    {
        $db = $this->fetchTable('Attendances')->getConnection();
        $ids = $db->selectQuery()->from(['d' => 'duty_daily_adjustments'])
            ->innerJoin(['a' => 'attendances'], 'a.id = d.attendance_id AND a.employee_id = d.employee_id')
            ->select(['d.attendance_id'])->distinct()->useWriteRole()
            ->where(Rules::active('a'))->where(Rules::active('d'))
            ->where(['d.employee_id' => $this->access->employeeId, 'd.work_date >=' => $from, 'd.work_date <=' => $to])
            ->execute()->fetchAll('assoc');
        $snapshots = (new DutySnapshot($db))->load(array_column($ids, 'attendance_id'));
        $owners = [];
        $periods = $this->fetchTable('Attendances')->find('visible')->useWriteRole()
            ->select(['id', 'attendance_month'])->where(['employee_id' => $this->access->employeeId])
            ->enableHydration(false);
        $months = [];
        foreach ($periods as $period) {
            $months[$period['attendance_month']?->format('Y-m') ?? ''][] = $period['id'];
        }
        $unique = [];
        foreach ($months as $headers) {
            if (count($headers) === 1) {
                $unique[$headers[0]] = true;
            }
        }
        foreach ($snapshots as $attendanceId => $dates) {
            foreach ($dates as $date => $rows) {
                if ($date < $from || $date > $to) {
                    continue;
                }
                if (!isset($unique[$attendanceId]) || isset($owners[$date]) || !$this->validSources($rows, $context, $days[$date] ?? [])) {
                    $result[$date]['conflict'] = true;
                    unset($result[$date]['adjustments']);
                    continue;
                }
                $owners[$date] = $attendanceId;
                $result[$date]['adjustments'] = self::adjustments($rows);
            }
        }
    }

    private function validSources(array $rows, array $context, array $day): bool
    {
        $rests = array_column(array_filter($day['rests'] ?? [], static fn($rest) => $rest['linked']), null, 'id');
        foreach ($rows as $row) {
            if ((int)$row['employee_id'] !== $this->access->employeeId) {
                return false;
            }
            if (isset($row['duty_rest_id']) && (!isset($rests[$row['duty_rest_id']])
                || (int)$rests[$row['duty_rest_id']]['duty_policy_id'] !== (int)$row['duty_policy_id'])
            ) {
                return false;
            }
            foreach ($row['turns'] ?? [] as $turn) {
                $duty = $context['duties'][$turn['id']] ?? null;
                if (!$duty || $duty['duty_date'] !== $row['work_date']
                    || (int)$duty['duty_policy_id'] !== (int)$row['duty_policy_id']
                ) {
                    return false;
                }
            }
        }

        return true;
    }

    public static function adjustments(array $rows): array
    {
        $values = [];
        foreach ($rows as $row) {
            $values[] = [
                'kind' => isset($row['duty_rest_id']) ? 'Ra trực' : 'Trực',
                'base' => $row['base_paid_days'],
                'adjustment' => $row['adjustment_paid_days'],
                'result' => $row['result_paid_days'],
                'calculated_at' => $row['calculated_at'] ?? null,
                'confirmation' => implode(' · ', array_column($row['turns'] ?? [], 'evidence_label')),
            ];
        }

        return $values;
    }
}
