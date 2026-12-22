<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use Cake\Datasource\Locator\LocatorInterface;
use DateTimeImmutable;
use Generator;

/** Read saved balances without invoking the calculator. */
final class LeaveBudgetReadService
{
    public const COLUMNS = [
        'employee_code' => 'Mã NV',
        'employee_name' => 'Họ và tên',
        'department' => 'Bộ phận',
        'budget' => 'Phép cấp đến tháng',
        'carry' => 'Phép tồn nhập',
        'end' => 'Hạn dùng',
        'used_last_year' => 'Đã dùng phép tồn',
        'remain_last_year' => 'Tồn còn hiệu lực',
        'expired_last_year' => 'Tồn hết hạn',
        'current_used' => 'Dùng phép năm nay',
        'used' => 'Tổng đã nghỉ',
        'remain' => 'Tổng còn',
        'state' => 'Trạng thái',
        'description' => 'Ghi chú',
        'calculated_at' => 'Lần phân tích',
    ];
    public const MONTHS = [
        'date' => 'Tháng',
        'budget' => 'Phép cấp',
        'add_in' => 'Tồn hiệu dụng',
        'used_in_month' => 'Nghỉ trong tháng',
        'used' => 'Đã nghỉ lũy kế',
        'used_last_year' => 'Đã dùng phép tồn',
        'remain_last_year' => 'Tồn còn hiệu lực',
        'expired_last_year' => 'Tồn hết hạn',
        'remain' => 'Tổng còn',
    ];

    /** Use the same connection and locator as the controller. */
    public function __construct(private readonly LocatorInterface $tables)
    {
    }

    /** Resolve the requested year and historical department before processing any IDs. */
    public function people(int $year, int $month, array $orgIds, array $ids = []): Generator
    {
        $db = $this->tables->get('LeaveBudgets')->getConnection();
        $selected = (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))
            ->modify('last day of this month')->format('Y-m-d');
        $tree = new OrgStructureHierarchyService($this->tables->get('OrgStructures'));
        $orgs = array_fill_keys($tree->getSelfAndDescendantIdsForMany($orgIds), true);
        if (array_diff($orgIds, array_keys($orgs))) {
            throw new ApiProblemException('Đơn vị không hợp lệ.', 422);
        }
        $query = $db->selectQuery()->from('employees')
            ->select(['id', 'code', 'employee_name', 'date_employment', 'date_quit'])
            ->where(AttendanceConfigurationRules::active('employees'))
            ->where(['OR' => ['date_employment IS' => null, 'date_employment <' => ($year + 1) . '-01-01']])
            ->where(['OR' => ['date_quit IS' => null, 'date_quit >' => "$year-01-01 00:00:00"]])
            ->orderByAsc('code')->orderByAsc('id');
        if ($ids) {
            $query->where(['id IN' => $ids]);
        }
        $people = $query->execute();
        $batch = [];
        while ($employee = $people->fetch('assoc')) {
            $batch[(int)$employee['id']] = $employee;
            if (count($batch) === 100) {
                yield from $this->assign($batch, $year, $selected, $orgs);
                $batch = [];
            }
        }
        if ($batch) {
            yield from $this->assign($batch, $year, $selected, $orgs);
        }
    }

    /** Month-end assignment is clipped to the employment interval for historical employees. */
    private function assign(array $batch, int $year, string $selected, array $orgs): Generator
    {
        $table = $this->tables->get('WorkHistories');
        $query = $table->find('visible')->find(
            'intersecting',
            employeeId: array_keys($batch),
            from: "$year-01-01",
            to: "$year-12-31",
        )
            ->select(['employee_id', 'date_effective', 'date_expiry', 'date_quit', 'org_structure_id',
                'department' => 'o.org_structure_name'])
            ->leftJoin(['o' => 'org_structures'], ['o.id = WorkHistories.org_structure_id'])
            ->disableHydration()->disableResultsCasting();
        $history = [];
        foreach ($query as $row) {
            $history[$row['employee_id']][] = $row;
        }
        foreach ($batch as $id => $person) {
            $day = $selected;
            if ($person['date_employment']) {
                $day = max($day, substr($person['date_employment'], 0, 10));
            }
            if ($person['date_quit']) {
                $day = min($day, (new DateTimeImmutable($person['date_quit']))->modify('-1 day')->format('Y-m-d'));
            }
            $matches = array_filter($history[$id] ?? [], static fn($h) => substr($h['date_effective'], 0, 10) <= $day
                && (!$h['date_expiry'] || substr($h['date_expiry'], 0, 10) >= $day)
                && (!$h['date_quit'] || substr($h['date_quit'], 0, 10) > $day));
            $assignment = count($matches) === 1 ? reset($matches) : [];
            if ($orgs && !isset($orgs[$assignment['org_structure_id'] ?? 0])) {
                continue;
            }
            yield $id => [
                'employee_id' => $id, 'employee_code' => $person['code'], 'employee_name' => $person['employee_name'],
                'department' => $assignment['department'] ?? null,
            ];
        }
    }

    /** Build an authorized selection in batches and return saved rows for the requested page or workbook. */
    public function list(int $year, int $month, array $orgIds, array $ids, ?int $page): array
    {
        $result = ['rows' => [], 'months' => [], 'total' => 0, 'page_size' => 50];
        $batch = [];
        foreach ($this->people($year, $month, $orgIds, $ids) as $id => $person) {
            $batch[$id] = $person;
            if (count($batch) === 100) {
                $this->collect($batch, $year, $month, $page, $result);
                $batch = [];
            }
        }
        if ($batch) {
            $this->collect($batch, $year, $month, $page, $result);
        }

        return $result;
    }

    /** Keep complete snapshots in the workbook, and only page rows in web results. */
    private function collect(array $people, int $year, int $month, ?int $page, array &$result): void
    {
        $headers = $this->tables->get('LeaveBudgets')->find()->where([
            'employee_id IN' => array_keys($people), 'year_budget' => $year, 'leave_type' => 'AnnualLeave',
        ])->disableHydration()->all()->indexBy('employee_id')->toArray();
        $visible = array_filter($headers, static fn($row) => !$row['is_deleted']);
        $details = [];
        if ($visible) {
            $query = $this->tables->get('LeaveBudgetDetails')->find()
                ->where(AttendanceConfigurationRules::active('LeaveBudgetDetails'))
                ->where(['leave_budget_id IN' => array_column($visible, 'id')])
                ->orderByAsc('month')->disableHydration();
            foreach ($query as $row) {
                $details[$row['leave_budget_id']][$row['month']->format('Y-m-d')] = $row;
            }
        }
        $key = sprintf('%04d-%02d-01', $year, $month);
        foreach ($people as $id => $person) {
            $index = $result['total']++;
            if ($page !== null && intdiv($index, 50) !== $page - 1) {
                continue;
            }
            $header = $visible[$id] ?? [];
            $rows = $details[$header['id'] ?? 0] ?? [];
            $saved = $rows[$key] ?? [];
            $row = $person + $this->snapshot($saved) + [
                'carry' => isset($header['addin_last_year']) ? (float)$header['addin_last_year'] : null,
                'end' => isset($header['expire_last_year']) ? $header['expire_last_year']->format('Y-m-d') : null,
                'description' => $header['description'] ?? null,
                'calculated_at' => isset($saved['modified']) ? $saved['modified']->format('Y-m-d H:i:s') : null,
                'current_used' => isset($saved['used'], $saved['used_last_year'])
                    ? round((float)$saved['used'] - (float)$saved['used_last_year'], 4) : null,
                'state' => $this->state($header, $saved),
                'version' => LeaveBudgetAnalysisService::carryVersion($headers[$id] ?? []),
            ];
            $result['rows'][] = $row;
            if ($page === null) {
                foreach ($this->monthly($rows, $year) as $detail) {
                    $result['months'][] = $person + $detail + ['state' => $row['state']];
                }
                if (count($result['months']) > 10000) {
                    throw new ApiProblemException('Tệp quá lớn. Hãy thu hẹp đơn vị hoặc nhân viên.', 422);
                }
            }
        }
    }

    /** A missing or stale snapshot always has an explicit status. */
    private function state(array $header, array $saved): string
    {
        if (!$saved) {
            return 'Chưa phân tích';
        }
        foreach (array_keys(self::MONTHS) as $field) {
            if ($field !== 'date' && !isset($saved[$field])) {
                return 'Cần đối soát';
            }
        }

        $snapshotCarry = (float)$saved['used_last_year'] + (float)$saved['remain_last_year']
            + (float)$saved['expired_last_year'];
        $changed = (isset($header['modified'], $saved['modified']) && $header['modified'] > $saved['modified'])
            || abs((float)$header['addin_last_year'] - $snapshotCarry) > 0.00005;

        return $changed ? 'Cần phân tích lại' : 'Đã phân tích';
    }

    /** Values are converted once for Web and Excel, including NULL and negative balances. */
    private function snapshot(array $saved): array
    {
        $values = [];
        foreach (array_keys(self::MONTHS) as $field) {
            if ($field !== 'date') {
                $values[$field] = isset($saved[$field]) ? (float)$saved[$field] : null;
            }
        }

        return $values;
    }

    /** Supply twelve month slots for display, including missing values. */
    private function monthly(array $rows, int $year): array
    {
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $key = sprintf('%04d-%02d-01', $year, $month);
            $months[] = ['date' => $key] + $this->snapshot($rows[$key] ?? []);
        }

        return $months;
    }
}
