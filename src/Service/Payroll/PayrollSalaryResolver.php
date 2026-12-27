<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use Cake\ORM\Locator\LocatorInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Read-only effective-date lookup for an employee already authorized by the caller.
 * The returned records retain exact decimal strings and nullable values.
 */
final class PayrollSalaryResolver
{
    private const SOURCES = [
        'sal_grade' => 'SalGrades',
        'basic_salary' => 'BasicSalaries',
        'insurance_salary' => 'InsuranceSalaries',
    ];

    private readonly LocatorInterface $tables;

    /** Allow the caller's table locator and transaction to be reused. */
    public function __construct(?LocatorInterface $tables = null)
    {
        $this->tables = $tables ?? TableRegistry::getTableLocator();
    }

    /** Resolve the latest method effective by the end of the given calendar day. */
    public function resolveSalGrade(int $employeeId, string|DateTimeInterface $date): ?array
    {
        return $this->resolve('SalGrades', $employeeId, $this->day($date));
    }

    /** Resolve the basic salary record, including its original allowance positions. */
    public function resolveBasicSalary(int $employeeId, string|DateTimeInterface $date): ?array
    {
        return $this->resolve('BasicSalaries', $employeeId, $this->day($date));
    }

    /** Resolve the insurance salary without interpreting the rate. */
    public function resolveInsuranceSalary(int $employeeId, string|DateTimeInterface $date): ?array
    {
        return $this->resolve('InsuranceSalaries', $employeeId, $this->day($date));
    }

    /**
     * Return inclusive date intervals split on changes in any of the three histories.
     * A missing configuration is null, including the days before the first assignment.
     */
    public function resolveSalaryPeriods(
        int $employeeId,
        string|DateTimeInterface $fromDate,
        string|DateTimeInterface $toDate,
    ): array {
        return $this->resolveBatch([$employeeId], $fromDate, $toDate)[$employeeId]['periods'];
    }

    /** Load the three histories in one query each, retaining the predecessor of the latest salary. */
    public function resolveBatch(
        array $employeeIds,
        string|DateTimeInterface $fromDate,
        string|DateTimeInterface $toDate,
    ): array {
        $from = $this->day($fromDate);
        $to = $this->day($toDate);
        if ($from > $to || !$employeeIds || min($employeeIds) <= 0) {
            throw new InvalidArgumentException('Nhân viên hoặc khoảng ngày lương không hợp lệ.');
        }
        $initial = array_fill_keys(array_keys(self::SOURCES), null);
        $current = array_fill_keys($employeeIds, $initial);
        $changes = $basic = [];
        foreach (self::SOURCES as $key => $alias) {
            $table = $this->tables->get($alias);
            $query = $this->query($alias, $employeeIds)->where(['date_effective <=' => $to . ' 23:59:59']);
            // Keep the last pre-period row and, for base salary, its predecessor.
            $prior = $table->getConnection()->selectQuery()->from(['prior' => $table->getTable()])
                ->select(['prior.date_effective'])
                ->where(['prior.is_deleted' => 0, 'prior.date_effective <' => $from])
                ->where(['prior.employee_id = ' . $alias . '.employee_id'])
                ->orderBy(['prior.date_effective' => 'DESC', 'prior.id' => 'DESC'])->limit(1);
            $conditions = [['date_effective >=' => $from], ['date_effective' => $prior]];
            if ($key === 'basic_salary') {
                $conditions[] = ['date_effective' => (clone $prior)->offset(1)];
            }
            $query->where(['OR' => $conditions])
                ->orderBy(['employee_id' => 'ASC', 'date_effective' => 'ASC', 'id' => 'ASC']);
            foreach ($query as $row) {
                $id = $row['employee_id'];
                $day = $row['date_effective']->format('Y-m-d');
                if ($key === 'basic_salary') {
                    $basic[$id][$day] = $row;
                }
                if ($day <= $from) {
                    $current[$id][$key] = $row;
                } else {
                    $changes[$id][$day][$key] = $row;
                }
            }
        }
        $result = [];
        foreach ($current as $id => $initialValues) {
            $history = array_values($basic[$id] ?? []);
            $result[$id] = [
                'periods' => $this->periods($from, $to, $initialValues, $changes[$id] ?? []),
                'previous_basic' => $history[count($history) - 2] ?? null,
            ];
        }

        return $result;
    }

    /** Combine simultaneous changes into one inclusive period boundary. */
    private function periods(string $from, string $to, array $current, array $changes): array
    {
        ksort($changes);
        $periods = [];
        $start = $from;
        foreach ($changes as $day => $updates) {
            $end = (new DateTimeImmutable($day))->modify('-1 day')->format('Y-m-d');
            $periods[] = ['from' => $start, 'to' => $end] + $current;
            $current = $updates + $current;
            $start = $day;
        }
        $periods[] = ['from' => $start, 'to' => $to] + $current;

        return $periods;
    }

    /** The ID breaks ties for legacy rows at the same timestamp. */
    private function resolve(string $alias, int $employeeId, string $day): ?array
    {
        return $this->query($alias, $employeeId)->where(['date_effective <=' => $day . ' 23:59:59'])
            ->orderBy(['date_effective' => 'DESC', 'id' => 'DESC'])->first();
    }

    /** Restrict every lookup to rows for the requested employee and the storage allowlist. */
    private function query(string $alias, int|array $employeeId): SelectQuery
    {
        if (min((array)$employeeId) <= 0) {
            throw new InvalidArgumentException('ID nhân viên không hợp lệ.');
        }
        $table = $this->tables->get($alias);

        return $table->find()->select(['id', ...array_keys($table::WRITE_FIELDS)])
            ->where(['employee_id IN' => (array)$employeeId, 'is_deleted' => 0])->disableHydration();
    }

    /** Reject invalid dates instead of silently normalizing them to another month. */
    private function day(string|DateTimeInterface $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Ngày phải có dạng YYYY-MM-DD.');
        }

        return $value;
    }
}
