<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Exception\ApiProblemException;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OrgStructureHierarchyService;
use Cake\Database\Connection;
use Cake\Database\Query\SelectQuery;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;

/** Select people by period and authorize their historical assignments before reading any pay data. */
final class EmployeeProvider
{
    private readonly Connection $db;
    private readonly OrgStructureHierarchyService $tree;
    private readonly ?array $scope;

    /** Use the same linked-employee organization boundary as the salary history screens. */
    public function __construct(private readonly LocatorInterface $tables, int $actorId, bool $all)
    {
        $this->db = $tables->get('Employees')->getConnection();
        $this->tree = new OrgStructureHierarchyService($tables->get('OrgStructures'));
        if ($all) {
            $this->scope = null;

            return;
        }
        $actor = $this->db->selectQuery()->from('users')->innerJoin('employees', 'employees.id = users.employee_id')
            ->select(['org_structure_id' => 'employees.org_structure_id'])
            ->where(['users.id' => $actorId, 'users.is_active' => 1] + Rules::active('employees'))
            ->useWriteRole()->execute()->fetch('assoc');
        $unit = (int)($actor['org_structure_id'] ?? 0);
        $this->scope = $unit > 0 ? $this->tree->getSelfAndDescendantIds($unit) : [];
        if (!$this->scope) {
            throw new ApiProblemException('Tài khoản chưa có phạm vi truy cập dữ liệu lương.', 403);
        }
    }

    /** Return null only when the actor has explicit company-wide access. */
    public function units(): ?array
    {
        return $this->scope;
    }

    /** Reject access before reading any unit data. */
    public function requireUnit(int $unit): void
    {
        if ($unit < 1 || ($this->scope !== null && !in_array($unit, $this->scope, true))) {
            throw new ApiProblemException('Đơn vị ngoài phạm vi được phép.', 403);
        }
    }

    /** Return only authorized organization options and active payroll catalogs. */
    public function options(): array
    {
        $options = ['org_structure_id' => $this->tree->getTreeOptions($this->scope)];
        foreach (['payroll_group', 'payroll_table'] as $key) {
            $table = $key . 's';
            $options[$key . '_id'] = $this->db->selectQuery()->from($table)
                ->select(['id', 'code', 'name' => $key . '_name'])->where(Rules::active($table))
                ->orderByAsc($key . '_name')->execute()->fetchAll('assoc');
        }

        return $options;
    }

    /** Apply the period boundary to both lookup and detail, including employees who have since left. */
    public function people(array $filters, string $from, string $to): SelectQuery
    {
        $query = $this->db->selectQuery()->from(['e' => 'employees'])
            ->select([
                'id' => 'e.id', 'code' => 'e.code', 'name' => 'e.employee_name', 'gender' => 'e.gender',
                'dob' => 'e.dob', 'date_employment' => 'e.date_employment',
                'date_end_probation' => 'e.date_end_probation', 'date_quit' => 'e.date_quit',
            ])->where(Rules::active('e'))->orderByAsc('e.code')->orderByAsc('e.id');
        $headers = $this->db->selectQuery()->from('attendances')->select('employee_id')
            ->where(Rules::active('attendances'))
            ->where(['attendance_month >=' => $from, 'attendance_month <=' => $to . ' 23:59:59']);
        $query->where(['OR' => [
            ['e.id IN' => $headers],
            ['AND' => [
                ['OR' => ['e.date_employment IS' => null, 'e.date_employment <=' => $to . ' 23:59:59']],
                ['OR' => ['e.date_quit IS' => null, 'e.date_quit >=' => $from]],
            ]],
        ]]);
        $histories = $this->histories($from, $to)->select('h.employee_id');
        if ($this->scope !== null) {
            // A monthly total cannot be disclosed when any part belongs to an unauthorized department.
            $outside = (clone $histories)->where(['OR' => [
                'h.org_structure_id IS' => null, 'h.org_structure_id NOT IN' => $this->scope,
            ]]);
            $linkedOutside = $this->db->selectQuery()->from(['a' => 'attendances'])->select('a.employee_id')
                ->leftJoin(
                    ['linked' => 'work_histories'],
                    'linked.id = a.work_history_id AND linked.employee_id = a.employee_id',
                )
                ->where(Rules::active('a'))->where([
                    'a.employee_id IS NOT' => null, 'a.work_history_id IS NOT' => null,
                    'a.attendance_month >=' => $from, 'a.attendance_month <=' => $to . ' 23:59:59',
                    'OR' => ['linked.org_structure_id IS' => null, 'linked.org_structure_id NOT IN' => $this->scope],
                ]);
            $query->where(['e.id NOT IN' => $outside])->where(['e.id NOT IN' => $linkedOutside])->where(['OR' => [
                ['e.id IN' => $histories],
                ['e.org_structure_id IN' => $this->scope],
            ]]);
        }
        if (!empty($filters['payroll_status'])) {
            $saved = $this->db->selectQuery()->from('payrolls')->select('employee_id')
                ->where([
                    'employee_id IS NOT' => null, 'is_deleted' => 0,
                    'payroll_month >=' => $from, 'payroll_month <=' => $to . ' 23:59:59',
                ]);
            if ($filters['payroll_status'] === 'new') {
                $query->where(['e.id NOT IN' => $saved]);
            } else {
                $saved->where(['status' => $filters['payroll_status']]);
                $query->where(['e.id IN' => $saved]);
            }
        }
        if (!empty($filters['employee_ids'])) {
            $query->where(['e.id IN' => $filters['employee_ids']]);
        }
        if (!empty($filters['keyword'])) {
            $keyword = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['e.code LIKE' => $keyword, 'e.employee_name LIKE' => $keyword]]);
        }
        $matching = clone $histories;
        $hasFilter = false;
        if (!empty($filters['org_structure_id'])) {
            $ids = $this->tree->getSelfAndDescendantIds($filters['org_structure_id'], $this->scope);
            $matching->where($ids ? ['h.org_structure_id IN' => $ids] : ['1 = 0']);
            $hasFilter = true;
        }
        foreach (['payroll_group_id', 'payroll_table_id'] as $field) {
            if (!empty($filters[$field])) {
                $matching->where(['h.' . $field => $filters[$field]]);
                $hasFilter = true;
            }
        }
        if ($hasFilter) {
            $query->where(['e.id IN' => $matching]);
        }

        return $query;
    }

    /** Restrict stored results to the actual linked assignment, even for inconsistent legacy records. */
    public function visibleHistories(string $from, string $to, int $unit = 0): SelectQuery
    {
        $query = $this->histories($from, $to)->select('h.id');
        if ($unit) {
            $ids = $this->tree->getSelfAndDescendantIds($unit, $this->scope);
            $query->where($ids ? ['h.org_structure_id IN' => $ids] : ['1 = 0']);
        }
        if ($this->scope !== null) {
            $query->where(['h.org_structure_id IN' => $this->scope]);
        }

        return $query;
    }

    /** Use inclusive dates and never treat an expired or resigned assignment as current. */
    private function histories(string $from, string $to): SelectQuery
    {
        return $this->db->selectQuery()->from(['h' => 'work_histories'])->where(Rules::active('h'))
            ->where([
                'h.employee_id IS NOT' => null,
                'h.date_effective <=' => $to . ' 23:59:59',
                ['OR' => ['h.date_expiry IS' => null, 'h.date_expiry >=' => $from]],
                ['OR' => ['h.date_quit IS' => null, 'h.date_quit >=' => $from]],
            ]);
    }

    /** Fetch all matching histories in one query with the labels of their actual assignments. */
    public function assignments(array $ids, string $from, string $to): array
    {
        $query = $this->histories($from, $to)->where(['h.employee_id IN' => $ids])
            ->select([
                'h.id', 'h.employee_id', 'h.date_effective', 'h.date_expiry', 'h.date_quit',
                'h.org_structure_id', 'h.payroll_group_id', 'h.payroll_table_id',
            ])->orderByAsc('h.date_effective')->orderByAsc('h.id');
        $references = [
            'org_structure', 'payroll_group', 'payroll_table', 'job_title', 'position', 'labor_form', 'location',
        ];
        foreach ($references as $key) {
            $table = $key . 's';
            $query->leftJoin([$table => $table], ["$table.id = h.{$key}_id", Rules::active($table)])
                ->select([$key . '_code' => $table . '.code', $key . '_name' => $table . '.' . $key . '_name']);
        }
        $result = [];
        foreach ($query->execute()->fetchAll('assoc') as $row) {
            $row['from'] = max($from, substr($row['date_effective'], 0, 10));
            $row['to'] = $to;
            foreach (['date_expiry', 'date_quit'] as $field) {
                if ($row[$field]) {
                    $row['to'] = min($row['to'], substr($row[$field], 0, 10));
                }
            }
            $result[$row['employee_id']][] = $row;
        }

        return $result;
    }

    /** Use dates as of the requested period, not the server date. */
    public function populate(array &$context, array $person, array $histories): void
    {
        $from = $context['date_from'];
        $to = $context['date_to'];
        $context['work_histories'] = $histories;
        $last = $histories ? $histories[array_key_last($histories)] : [];
        foreach (['org_structure', 'payroll_group', 'payroll_table'] as $field) {
            $context[$field . '_id'] = $last[$field . '_id'] ?? null;
            $context[$field . '_name'] = $last[$field . '_name'] ?? null;
        }
        $context['work_history_id'] = $last['id'] ?? null;
        $context['variables'] += [
            'EmployeeCode' => $person['code'], 'Gender' => $person['gender'],
            'PayrollMonth' => $from, 'LastMonth' => $to, 'CountDay' => (int)substr($to, 8),
        ];
        foreach (
            ['DOB' => 'dob', 'DateEmployment' => 'date_employment', 'DateEndProbation' => 'date_end_probation',
            'DateQuit' => 'date_quit'] as $name => $column
        ) {
            if ($person[$column]) {
                $context['variables'][$name] = substr($person[$column], 0, 10);
            }
        }
        if (!empty($last['date_quit'])) {
            $assignmentQuit = substr($last['date_quit'], 0, 10);
            if (isset($context['variables']['DateQuit']) && $context['variables']['DateQuit'] !== $assignmentQuit) {
                $context['conflicts']['DateQuit'] = 'Ngày nghỉ việc trên hồ sơ và lịch sử công tác khác nhau.';
                $context['conflicts']['IsTerminal'] = $context['conflicts']['DateQuit'];
            }
            $context['variables']['DateQuit'] = $assignmentQuit;
        }
        $hire = $context['variables']['DateEmployment'] ?? null;
        $quit = $context['variables']['DateQuit'] ?? null;
        $probation = $context['variables']['DateEndProbation'] ?? null;
        if ($hire && $quit && $quit < $hire) {
            $context['errors'][] = 'Ngày nghỉ việc trước ngày vào làm.';
        }
        if ($hire && $hire <= $to) {
            $context['variables']['SeniorityMonth'] = ((int)substr($from, 0, 4) - (int)substr($hire, 0, 4)) * 12
                + (int)substr($from, 5, 2) - (int)substr($hire, 5, 2) + 1;
            $context['variables']['IsFirstMonth'] = (int)($hire >= $from);
        }
        if ($quit) {
            $context['variables']['IsTerminal'] = (int)($quit >= $from && $quit <= $to);
            $context['variables']['IsAfter15Terminal'] = (int)($quit > substr($from, 0, 8) . '15' && $quit <= $to);
            $context['variables']['IsNextWFromTerminal'] = (int)($quit === (new DateTimeImmutable($to))
                ->modify('+1 day')->format('Y-m-d'));
        } elseif ($hire && $hire <= $to) {
            $context['variables']['IsTerminal'] = 0;
        }
        if ($probation && $hire && $probation < $hire) {
            $context['conflicts']['IsProbation'] = 'Ngày hết thử việc trước ngày vào làm.';
        }
        if ($probation) {
            $midMonth = substr($from, 0, 8) . '15';
            $context['variables']['IsProbation'] = $probation < $from ? 0 : ($probation <= $midMonth ? 2 : 1);
        }
        $counts = ['CountSat' => 0, 'CountSun' => 0];
        $end = new DateTimeImmutable($to);
        for ($date = new DateTimeImmutable($from); $date <= $end; $date = $date->modify('+1 day')) {
            if ($date->format('N') === '6') {
                $counts['CountSat']++;
            } elseif ($date->format('N') === '7') {
                $counts['CountSun']++;
            }
        }
        $context['variables'] += $counts;
        if (!$histories) {
            $context['missing'][] = 'Thiếu lịch sử công tác trong kỳ.';

            return;
        }
        $previous = null;
        foreach ($histories as $history) {
            if ($previous !== null && $previous >= $history['from']) {
                $context['errors'][] = 'Lịch sử công tác chồng lấn.';
            }
            $previous = $history['to'];
        }
        $codes = ['OrgStructure', 'JobTitle', 'Position', 'LaborForm', 'PayrollGroup', 'PayrollTable', 'Location'];
        foreach ($codes as $key) {
            $field = strtolower((string)preg_replace('/([a-z])([A-Z])/', '$1_$2', $key)) . '_code';
            $context['variables'][$key . 'Code'] = $last[$field] ?? null;
        }
        if (count($histories) > 1) {
            $context['errors'][] = 'Nhiều lịch sử công tác trong kỳ. Chưa thể phân bổ công cho từng lịch sử.';
            foreach (
                ['payroll_group' => 'nhóm lương', 'payroll_table' => 'mẫu bảng lương',
                'org_structure' => 'bộ phận'] as $key => $label
            ) {
                if (count(array_unique(array_column($histories, $key . '_id'))) > 1) {
                    $context['warnings'][] = "Thay đổi $label giữa kỳ. Dòng tổng hợp hiển thị lịch sử cuối kỳ.";
                }
            }
        }
        $fields = ['org_structure' => 'bộ phận', 'payroll_group' => 'nhóm lương', 'payroll_table' => 'mẫu bảng lương'];
        foreach ($fields as $key => $label) {
            if (!$last[$key . '_name'] || !$last[$key . '_code']) {
                $context['missing'][] = "Thiếu $label theo lịch sử công tác.";
            }
        }
    }
}
