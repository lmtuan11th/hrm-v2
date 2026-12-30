<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\AppContractType;
use App\Enum\ContractType;
use App\Model\Table\EmployeesTable;
use App\Model\Table\WorkHistoriesTable;
use App\Service\DutyFields;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use Cake\ORM\Locator\LocatorInterface;
use Cake\ORM\Table;

final class HrReportSource
{
    private readonly EmployeesTable $employees;
    private readonly OrgStructureHierarchyService $tree;
    private readonly ?array $scope;
    private ?array $units;
    private array $histories = [];
    private array $issues = [];

    public function __construct(private readonly LocatorInterface $tables, int $userId)
    {
        $this->employees = $tables->get('Employees');
        $this->tree = new OrgStructureHierarchyService($tables->get('OrgStructures'));
        $this->scope = $this->units = $this->employees->exportUnits($userId);
    }

    public function lookup(string $keyword): array
    {
        $options = OptionService::searchEmployees($this->employees, $keyword, $this->scope);
        if (!$options) {
            return [];
        }
        $visible = $this->employees->find('visible')->select(['id'])
            ->where(['Employees.id IN' => array_column($options, 'id')])->enableHydration(false);
        if ($this->scope !== null) {
            $visible->where(['Employees.org_structure_id IN' => $this->scope]);
        }
        $ids = $visible->all()->extract('id')->toList();

        return array_values(array_filter($options, static fn(array $row): bool => in_array($row['id'], $ids, true)));
    }

    public function options(string $report): array
    {
        $options = ['org_structure_id' => $this->tree->getTreeOptions($this->scope)];
        $connection = $this->employees->getConnection();
        $fields = HrReportFilters::fields($report);
        foreach (WorkHistoriesTable::REFERENCES as $field => [$table, $label]) {
            if (isset($fields[$field]) && $field !== 'employee_id' && $field !== 'org_structure_id') {
                $catalog = new Table(['table' => $table, 'alias' => $table, 'connection' => $connection]);
                $options[$field] = OptionService::getList($catalog, $label);
            }
        }

        if (str_ends_with($report, 'expiry')) {
            $type = self::type($report)->value;
            $options['contract_type_id'] = $this->tables->get('ContractTypes')->find('visible')
                ->where(['contract_type' => $type])->select(['id', 'name' => 'contract_type_name'])
                ->enableHydration(false)->toArray();
            $options['contract_status'] = [];
            if ($this->scope !== []) {
                $statuses = $this->tables->get('Contracts')->find('visible')
                    ->innerJoin(['E' => 'employees'], 'E.id = Contracts.employee_id AND E.is_deleted = 0')
                    ->innerJoin(['T' => 'contract_types'], 'T.id = Contracts.contract_type_id')
                    ->where(['T.contract_type' => $type, 'Contracts.status IS NOT' => null])
                    ->select(['status'])->distinct(['Contracts.status'])->enableHydration(false);
                if ($this->scope !== null) {
                    $statuses->where(['E.org_structure_id IN' => $this->scope]);
                }
                foreach ($statuses as $row) {
                    if ($row['status'] !== '') {
                        $options['contract_status'][] = ['id' => $row['status'], 'name' => $row['status']];
                    }
                }
            }
        }

        return $options;
    }

    /** Restrict the current employee roster before reading any historical records. */
    public function people(HrReportFilters $filters, string $report): array
    {
        $values = $filters->values;
        if (isset($values['org_structure_id'])) {
            $this->units = $this->tree->getSelfAndDescendantIds((int)$values['org_structure_id'], $this->scope);
        }
        if ($this->units === []) {
            return [];
        }
        $fields = ['id', 'code', 'employee_name', 'gender', 'dob', 'date_employment', 'date_end_probation', 'date_quit'];
        $query = $this->employees->find('visible')->select($fields)->enableHydration(false)->orderByAsc('Employees.id');
        if ($this->scope !== null) {
            $query->where(['Employees.org_structure_id IN' => $this->scope]);
        }
        if (isset($values['employee_id'])) {
            $query->where(['Employees.id' => (int)$values['employee_id']]);
        }
        if (in_array($report, ['probation', 'seniority', 'birthdays', 'workforce-structure', 'employee-movements'], true)) {
            $query->where(['Employees.date_employment <' => DutyFields::nextDay($filters->day) . ' 00:00:00']);
        }
        if ($report === 'resignations') {
            $query->select(['reason_resign_id', 'termination_type', 'other_reason_resign'])
                ->where([
                    'Employees.date_quit >=' => $values['from'] . ' 00:00:00',
                    'Employees.date_quit <' => DutyFields::nextDay($values['to']) . ' 00:00:00',
                ]);
        }
        if ($report === 'birthdays') {
            $query->where(['Employees.dob IS NOT' => null]);
        }
        if ($report === 'probation') {
            $query->where(['Employees.date_end_probation IS NOT' => null]);
        }
        $people = [];
        foreach ($query as $person) {
            foreach (['dob', 'date_employment', 'date_end_probation', 'date_quit'] as $field) {
                $person[$field] = self::day($person[$field]);
            }
            $people[$person['id']] = $person;
        }
        if ($people) {
            $this->loadHistories(array_keys($people), $filters, $report);
        }

        return $people;
    }

    private function loadHistories(array $ids, HrReportFilters $filters, string $report): void
    {
        $table = $this->tables->get('WorkHistories');
        $fields = WorkdayReportAssignments::ASSIGNMENT;
        if ($report === 'probation') {
            $fields[] = 'direct_supervisor_id';
        }
        $from = match ($report) {
            'probation', 'workforce-structure' => $filters->day,
            'employee-movements', 'resignations' => date('Y-m-d', strtotime($filters->values['from'] . ' -1 day')),
            default => '1000-01-01',
        };
        $query = $table->find('visible')
            ->find('intersecting', employeeId: $ids, from: $from, to: $filters->day)
            ->select(['id', 'employee_id', ...WorkHistoriesTable::DATES, ...$fields])
            ->orderBy(['WorkHistories.date_effective' => 'ASC', 'WorkHistories.id' => 'ASC'])
            ->enableHydration(false);
        if ($report === 'work-histories') {
            $query->select(['job_rotation_type', 'description']);
        }
        if ($report === 'resignations') {
            $query->select(['reason_resign_id', 'other_reason_resign']);
        }
        foreach ($fields as $field) {
            [$source, $label] = WorkHistoriesTable::REFERENCES[$field];
            $alias = 'ref_' . substr($field, 0, -3);
            $name = substr($field, 0, -3) . '_name';
            $condition = "$alias.id = WorkHistories.$field";
            if ($field === 'direct_supervisor_id') {
                $condition .= " AND $alias.is_deleted = 0";
                if ($this->scope !== null) {
                    $condition = [$condition, "$alias.org_structure_id IN" => $this->scope];
                }
            }
            $query->leftJoin([$alias => $source], $condition)->select([$name => "$alias.$label"]);
        }
        foreach ($query as $row) {
            foreach (WorkHistoriesTable::DATES as $field) {
                $row[$field] = self::day($row[$field]);
            }
            if ($row['date_effective'] !== null) {
                $this->histories[$row['employee_id']][] = $row;
            }
        }
    }

    public function reasons(): array
    {
        $rows = $this->employees->getConnection()->selectQuery()->from('reason_resigns')
            ->select(['id', 'reason_resign_name'])->execute()->fetchAll('assoc');

        return array_column($rows, 'reason_resign_name', 'id');
    }

    public static function type(string $report): ContractType
    {
        return $report === 'probation-contract-expiry' ? ContractType::Probation : ContractType::FixedTerm;
    }

    /** Select possible successors before applying the expiry and type filters. */
    public function contracts(array $people, string $day, string $report): array
    {
        if (!$people) {
            return [];
        }
        $query = $this->tables->get('Contracts')->find('visible')
            ->innerJoin(['T' => 'contract_types'], 'T.id = Contracts.contract_type_id')
            ->select([
                'id', 'employee_id', 'contract_no', 'contract_type_id', 'date_signed', 'date_start', 'date_end', 'status',
                'type' => 'T.contract_type', 'contract_type_name' => 'T.contract_type_name',
                'warning' => 'T.day_expire_warning', 'duration_month' => 'T.duration_month',
            ])
            ->where(['Contracts.employee_id IN' => array_keys($people), 'OR' => ['T.is_deleted' => 0, 'T.is_deleted IS' => null]])
            ->orderBy(['Contracts.date_start' => 'ASC', 'Contracts.id' => 'ASC'])
            ->enableHydration(false);
        $contracts = [];
        foreach ($query as $row) {
            foreach (['date_signed', 'date_start', 'date_end'] as $key) {
                $row[$key] = self::day($row[$key]);
            }
            $person = $people[$row['employee_id']];
            $start = $row['date_start'];
            if (!$start || ($row['date_signed'] && $row['date_signed'] > $day)
                || ($row['date_end'] && $row['date_end'] < $start)
            ) {
                continue;
            }
            $at = min($start, $day, $person['date_quit'] ?? $day);
            $assignment = $this->at($row['employee_id'], $at, $person['date_quit'] === $at);
            if (!$this->allowed($assignment)) {
                continue;
            }
            $row['assignment'] = $assignment;
            $contracts[$row['employee_id']][$row['id']] = $row;
        }
        if ($report === 'contract-expiry' && $contracts) {
            $this->appendices($contracts, $day);
        }

        return $contracts;
    }

    private function appendices(array &$contracts, string $day): void
    {
        $query = $this->tables->get('AppendixContracts')->find('visible')
            ->innerJoin(['T' => 'app_contract_types'], 'T.id = AppendixContracts.appendix_contract_type_id')
            ->select(['employee_id', 'contract_id', 'date_end', 'type' => 'T.app_contract_type'])
            ->where([
                'AppendixContracts.employee_id IN' => array_keys($contracts),
                'AppendixContracts.date_effect <' => DutyFields::nextDay($day) . ' 00:00:00',
                'OR' => ['T.is_deleted' => 0, 'T.is_deleted IS' => null],
            ])->enableHydration(false);
        foreach ($query as $row) {
            $id = $row['employee_id'];
            $contractId = $row['contract_id'];
            $end = self::day($row['date_end']);
            if (!isset($contracts[$id][$contractId]) || ($end && $end < $day)) {
                continue;
            }
            $type = AppContractType::tryFrom((string)$row['type']);
            $label = $type?->label() ?? 'Chưa phân loại';
            $contracts[$id][$contractId]['appendices'][$label] = $label;
        }
    }

    public static function day(mixed $value): ?string
    {
        $day = substr(DutyFields::day($value), 0, 10);

        return $day === '' || !checkdate((int)substr($day, 5, 2), (int)substr($day, 8), (int)$day) ? null : $day;
    }

    public function histories(int $id): array
    {
        return $this->histories[$id] ?? [];
    }

    /** Expiry is inclusive. A resignation is attributed to the last working assignment. */
    public function at(int $id, string $day, bool $resignation = false): array
    {
        $matches = [];
        foreach ($this->histories($id) as $history) {
            if ($history['date_effective'] > $day) {
                break;
            }
            if (($history['date_expiry'] === null || $history['date_expiry'] >= $day)
                && ($history['date_quit'] === null || $history['date_quit'] > $day
                    || ($resignation && $history['date_quit'] === $day))
            ) {
                $matches[] = $history;
            }
        }
        if (!$matches && $resignation) {
            return $this->at($id, date('Y-m-d', strtotime($day . ' -1 day')));
        }
        if (count($matches) === 1) {
            return $matches[0];
        }
        $this->issues[$id] = true;

        return [];
    }

    public function allowed(array $assignment): bool
    {
        return $this->scope === null || in_array((int)($assignment['org_structure_id'] ?? 0), $this->scope, true);
    }

    public function matches(array $assignment, array $values): bool
    {
        if ($this->units !== null && !in_array((int)($assignment['org_structure_id'] ?? 0), $this->units, true)) {
            return false;
        }
        foreach (HrReportFilters::REFERENCES as $key => $label) {
            if (isset($values[$key]) && (int)($assignment[$key] ?? 0) !== (int)$values[$key]) {
                return false;
            }
        }

        return true;
    }

    public function warnings(): array
    {
        return $this->issues ? ['Có lịch sử công tác thiếu hoặc chồng hiệu lực. Cần kiểm tra các mốc chưa xác định.'] : [];
    }
}
