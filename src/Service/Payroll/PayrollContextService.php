<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\Payroll\Provider\AllowanceProvider;
use App\Service\Payroll\Provider\AttendanceProvider;
use App\Service\Payroll\Provider\EmployeeProvider;
use App\Service\Payroll\Provider\InsuranceProvider;
use App\Service\Payroll\Provider\PayrollPolicyProvider;
use App\Service\Payroll\Provider\ProductPayrollProvider;
use App\Service\Payroll\Provider\SalaryProvider;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;
use Generator;
use InvalidArgumentException;

/** Read-only monthly input report. No formula evaluation or salary persistence takes place here. */
final class PayrollContextService
{
    public const BATCH = 50;
    public const STATUSES = [
        'available' => 'Đủ dữ liệu',
        'missing' => 'Thiếu dữ liệu',
        'unsupported' => 'Chưa hỗ trợ',
        'conflict' => 'Cần đối soát',
    ];
    private readonly EmployeeProvider $employees;
    private readonly SalaryProvider $salary;
    private readonly AllowanceProvider $allowances;
    private readonly AttendanceProvider $attendance;
    private readonly InsuranceProvider $insurance;
    private readonly ?PayrollPolicyProvider $policies;
    private readonly PayrollContextValidator $validator;
    private readonly PayrollFormulaService $formulas;
    private array $requirements = [];
    private array $configuration;

    /** Bind the authorized actor before opening any source query. */
    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actorId,
        private readonly bool $all = false,
        bool $monthly = false,
        private readonly bool $bonus = false,
        private readonly array $bonusKpi = [],
    ) {
        $this->employees = new EmployeeProvider($tables, $actorId, $all);
        $this->salary = new SalaryProvider($tables);
        $this->allowances = new AllowanceProvider($tables);
        $this->insurance = new InsuranceProvider();
        $db = $tables->get('Employees')->getConnection();
        $this->attendance = new AttendanceProvider($db);
        $this->policies = $monthly ? new PayrollPolicyProvider($db) : null;
        $registry = new PayrollFormulaRegistry($db);
        $this->formulas = new PayrollFormulaService($registry);
        $this->validator = new PayrollContextValidator($registry);
        $this->configuration = $tables->get('PayrollFormulas')->configuration();
        if ($monthly || $bonus) {
            $this->configuration = array_filter(
                $this->configuration,
                static fn(array $row): bool => (bool)$row['is_bonus'] === $bonus,
            );
        }
    }

    /** Normalize a month or a valid ISO day to its inclusive calendar period. */
    public static function period(string $month): array
    {
        if (preg_match('/\A[1-9]\d{3}-\d\d\z/', $month)) {
            $month .= '-01';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $month);
        if (!$date || $date->format('Y-m-d') !== $month) {
            throw new ApiProblemException('Tháng lương không hợp lệ.', 422);
        }

        return [$date->format('Y-m-01'), $date->format('Y-m-t')];
    }

    /** Supply only scoped reference labels. */
    public function options(): array
    {
        return $this->employees->options();
    }

    /** Use the same period and permission predicate as the report, without selecting any pay values. */
    public function lookup(string $month, string $keyword): array
    {
        [$from, $to] = self::period($month);
        $rows = $this->employees->people(['keyword' => $keyword], $from, $to)
            ->select(['id' => 'e.id', 'code' => 'e.code', 'name' => 'e.employee_name'], true)
            ->limit(50)->execute()->fetchAll('assoc');

        return $rows;
    }

    /** Retrieve a single context under the same scope as the list. */
    public function detail(string $month, int $employeeId): array
    {
        [$from, $to] = self::period($month);
        $person = $this->employees->people(['employee_ids' => [$employeeId]], $from, $to)
            ->execute()->fetch('assoc');
        if (!$person) {
            throw new ApiProblemException('Không tìm thấy nhân viên trong phạm vi kỳ lương.', 404);
        }

        return $this->batch([$person], $from, $to)[0];
    }

    /** Resolve a bounded, authorized page of calculation candidates, including those without attendance. */
    public function calculationPage(array $filters, int $page): array
    {
        [$from, $to] = self::period($filters['payroll_month']);
        $query = $this->employees->people($filters, $from, $to);
        $total = (clone $query)->select(['total' => $query->func()->count('*')], true)
            ->orderBy([], true)->execute()->fetch('assoc')['total'];
        $people = $query->limit(self::BATCH)->offset(($page - 1) * self::BATCH)->execute()->fetchAll('assoc');

        return ['total' => (int)$total, 'contexts' => $this->batch($people, $from, $to)];
    }

    /** Include every applicable configuration field in the preview version. */
    public function monthlyConfiguration(int $group): array
    {
        $rows = $this->formulas->forGroup($this->configuration, $group);
        usort($rows, static fn(array $a, array $b): int => $a['id'] <=> $b['id']);

        return $rows;
    }

    /** Use the exact same configuration and input dictionary as the context check. */
    public function calculateElements(array $context): array
    {
        $group = (int)$context['payroll_group_id'];
        $inputs = array_column($this->requirements[$group]['inputs'], 'name');
        $values = array_intersect_key($context['variables'], array_fill_keys($inputs, true));

        $plans = $this->requirements[$group]['plans'];
        if (isset($context['policy_data'])) {
            return (new PayrollDeductionService())->calculate($this->formulas, $plans, $values, $context);
        }

        return $this->formulas->execute($plans, $values);
    }

    /** Identify the affected formula even if an input is unavailable before evaluation. */
    public function missingInputs(array $context): array
    {
        $errors = [];
        $group = $context['payroll_group_id'];
        foreach ($this->requirements[$group]['steps'] ?? [] as $step) {
            foreach (array_intersect($step['variables'], $context['missing_variables']) as $name) {
                $errors[] = $step['code'] . " ($name): " . $context['variable_sources'][$name]['note'];
            }
        }

        return $errors;
    }

    /** Page people before loading salaries unless a derived status must be evaluated first. */
    public function page(array $filters, int $page): array
    {
        [$from, $to] = self::period($filters['payroll_month']);
        $status = $filters['status'] ?? '';
        $rows = [];
        if ($status === '') {
            $query = $this->employees->people($filters, $from, $to);
            $total = (clone $query)->select(['total' => $query->func()->count('*')], true)
                ->orderBy([], true)->execute()->fetch('assoc')['total'];
            $page = min($page, max(1, (int)ceil($total / self::BATCH)));
            $people = $query->limit(self::BATCH)->offset(($page - 1) * self::BATCH)->execute()->fetchAll('assoc');
            foreach ($this->batch($people, $from, $to) as $context) {
                $rows[] = $this->summary($context);
            }
        } else {
            $total = 0;
            $last = [];
            foreach ($this->summaries($filters) as $row) {
                if ($total % self::BATCH === 0) {
                    $last = [];
                }
                $last[] = $row;
                if (intdiv($total, self::BATCH) + 1 === $page) {
                    $rows[] = $row;
                }
                $total++;
            }
            if (!$rows && $last) {
                $rows = $last;
                $page = (int)ceil($total / self::BATCH);
            }
        }

        return ['data' => $rows, 'total' => (int)$total, 'page' => $page, 'page_size' => self::BATCH];
    }

    /** Stream summaries for status filtering and export with bounded data per batch. */
    public function summaries(array $filters): Generator
    {
        [$from, $to] = self::period($filters['payroll_month']);
        $query = $this->employees->people($filters, $from, $to);
        $status = $filters['status'] ?? '';
        for ($offset = 0;; $offset += self::BATCH) {
            $people = (clone $query)->limit(self::BATCH)->offset($offset)->execute()->fetchAll('assoc');
            foreach ($this->batch($people, $from, $to) as $context) {
                if ($status === '' || $context['status'] === $status) {
                    yield $this->summary($context);
                }
            }
            if (count($people) < self::BATCH) {
                break;
            }
        }
    }

    /** Only materialize the details for a bounded set of already authorized people. */
    private function batch(array $people, string $from, string $to): array
    {
        if (!$people) {
            return [];
        }
        $ids = array_column($people, 'id');
        $histories = $this->employees->assignments($ids, $from, $to);
        $policies = $this->policies?->load($ids, $histories, $from, $to) ?? [];
        $salary = $this->salary->load($ids, $from, $to);
        $allowances = $this->allowances->load($ids, $from, $to);
        $attendance = $this->attendance->load($ids, $from, $to);
        $products = new ProductPayrollProvider($this->tables, $this->actorId, $this->all, $ids, $from, $to);
        $contexts = [];
        foreach ($people as $person) {
            $id = (int)$person['id'];
            $context = [
                'employee_id' => $id, 'employee_code' => $person['code'], 'employee_name' => $person['name'],
                'payroll_month' => $from, 'date_from' => $from, 'date_to' => $to,
                'variables' => [], 'warnings' => [], 'errors' => [], 'missing' => [],
                'currency_ids' => [], 'conflicts' => [], 'invalid_allowances' => [],
            ];
            $this->employees->populate($context, $person, $histories[$id] ?? []);
            $this->salary->populate($context, $salary[$id]);
            $this->insurance->populate($context, $salary[$id]['periods']);
            $this->attendance->populate($context, $attendance);
            $this->allowances->populate($context, $allowances);
            $this->policies?->populate($context, $policies);
            $this->validate($context, $products);
            $contexts[] = $context;
        }

        return $contexts;
    }

    /** Inspect once per group. A broken formula affects only the corresponding group. */
    private function validate(array &$context, ProductPayrollProvider $products): void
    {
        $required = [];
        $context['formula_codes'] = [];
        $context['formula_groups'] = [];
        foreach (array_unique(array_column($context['work_histories'], 'payroll_group_id')) as $group) {
            if ($group === null) {
                $context['missing'][] = 'Thiếu nhóm lương trong lịch sử công tác.';
                continue;
            }
            if (!isset($this->requirements[$group])) {
                try {
                    $this->requirements[$group] = $this->formulas->prepare($this->configuration, (int)$group);
                } catch (InvalidArgumentException $e) {
                    $this->requirements[$group] = ['error' => $e->getMessage()];
                }
            }
            $set = $this->requirements[$group];
            if (isset($set['error'])) {
                $context['errors'][] = "Nhóm #$group: " . $set['error'];
            } elseif (!$set['steps']) {
                $context['missing'][] = "Nhóm lương #$group chưa có công thức áp dụng.";
            } else {
                $required = [...$required, ...$set['inputs']];
                $context['formula_groups'][$group] = array_column($set['steps'], 'code');
                if ((int)$group === (int)$context['payroll_group_id']) {
                    $context['formula_codes'] = $context['formula_groups'][$group];
                }
            }
        }
        $products->populate($context, $required, $this->bonusKpi[$context['employee_id']] ?? null);
        $this->validator->validate($context, $required);
    }

    /** Keep the list and Excel projection separate from sensitive detail. */
    private function summary(array $context): array
    {
        $row = array_intersect_key($context, array_flip([
            'employee_id', 'employee_code', 'employee_name', 'org_structure_name', 'payroll_group_name',
            'payroll_table_name', 'status', 'can_calculate',
        ]));
        foreach (['BasicSalaryNew', 'StdWorkDay', 'RealWorkDay', 'PaidWorkDay', 'SalaryInsurance'] as $key) {
            $row[$key] = $context['variables'][$key] ?? null;
        }
        $row['status_label'] = self::STATUSES[$row['status']];

        return $row;
    }
}
