<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Service\Payroll\PayrollSalaryResolver;
use Cake\ORM\Locator\LocatorInterface;

/** Keep basic-salary boundaries independent of changes in grade or insurance. */
final class SalaryProvider
{
    private readonly PayrollSalaryResolver $resolver;
    private array $grades;

    /** Use the same effective-date resolver as Phase 01. */
    public function __construct(LocatorInterface $tables)
    {
        $this->resolver = new PayrollSalaryResolver($tables);
        $grades = $tables->get('SalGradeTypes')->find('visible')
            ->select(['id', 'code', 'sal_grade_type_name'])->disableHydration()->all()->toList();
        $this->grades = array_column($grades, null, 'id');
    }

    /** Load all rows for the batch and resolve grade names only once. */
    public function load(array $ids, string $from, string $to): array
    {
        $rows = $this->resolver->resolveBatch($ids, $from, $to);

        foreach ($rows as &$row) {
            foreach ($row['periods'] as &$period) {
                $grade = $period['sal_grade']['sal_grade_type_id'] ?? null;
                $period['grade'] = $this->grades[$grade] ?? null;
            }
            unset($period);
        }
        unset($row);

        return $rows;
    }

    /** Use the last salary at period end and its immediate predecessor, even before the period. */
    public function populate(array &$context, array $history): void
    {
        $periods = $history['periods'];
        $latest = $periods[array_key_last($periods)];
        $context['salary_periods'] = [];
        $context['grade_periods'] = [];
        foreach ($periods as $period) {
            $basic = $period['basic_salary'];
            $grade = $period['sal_grade'];
            $this->append($context['grade_periods'], $period, $grade, [
                'name' => $period['grade']['sal_grade_type_name'] ?? null,
            ]);
            $this->append($context['salary_periods'], $period, $basic, [
                'amount' => $basic['basic_salary'] ?? null,
                'currency_id' => $basic['salary_currency_id'] ?? null,
                'personal_rate' => $basic['personal_rate'] ?? null,
            ]);
        }
        $index = 0;
        foreach ($context['salary_periods'] as &$period) {
            $period['index'] = $period['id'] === null ? null : ++$index;
            if ($period['amount'] !== null) {
                $context['variables']['BasicSalary_' . $index] = $period['amount'];
                $context['currency_ids']['BasicSalary_' . $index] = $period['currency_id'];
            }
        }
        unset($period);
        foreach (['New' => $latest['basic_salary'], 'Old' => $history['previous_basic']] as $suffix => $row) {
            if ($row === null) {
                continue;
            }
            $context['variables']['BasicSalary' . $suffix] = $row['basic_salary'];
            $context['variables']['PersonalRate' . $suffix] = $row['personal_rate'];
            for ($i = 1; $i <= 9; $i++) {
                $name = 'AllowanceValue' . $i . ($suffix === 'Old' ? 'Old' : '');
                $context['variables'][$name] = $row['allowance_value' . $i];
                $context['currency_ids'][$name] = $row['allowance_currency_id' . $i];
            }
            $context['currency_ids']['BasicSalary' . $suffix] = $row['salary_currency_id'];
        }
        if (!$latest['grade']) {
            $context['warnings'][] = 'Thiếu phương thức lương hợp lệ cuối kỳ.';
        }
        if ($latest['basic_salary'] === null) {
            $context['warnings'][] = 'Chưa có mức lương cơ bản hiệu lực đến cuối kỳ.';
        }
    }

    /** Collapse consecutive intervals belonging to the same source record. */
    private function append(array &$periods, array $period, ?array $source, array $values): void
    {
        $last = array_key_last($periods);
        $id = $source['id'] ?? null;
        if ($last !== null && $periods[$last]['id'] === $id) {
            $periods[$last]['to'] = $period['to'];

            return;
        }
        $periods[] = ['id' => $id, 'from' => $period['from'], 'to' => $period['to']] + $values;
    }
}
