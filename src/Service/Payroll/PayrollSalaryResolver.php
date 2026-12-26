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
        $from = $this->day($fromDate);
        $to = $this->day($toDate);
        if ($from > $to) {
            throw new InvalidArgumentException('Ngày đầu kỳ phải trước hoặc bằng ngày cuối kỳ.');
        }
        $current = [];
        $changes = [];
        foreach (self::SOURCES as $key => $alias) {
            $current[$key] = $this->resolve($alias, $employeeId, $from);
            $rows = $this->query($alias, $employeeId)
                ->where(['date_effective >' => $from . ' 23:59:59', 'date_effective <=' => $to . ' 23:59:59'])
                ->orderBy(['date_effective' => 'ASC', 'id' => 'ASC']);
            foreach ($rows as $row) {
                $changes[$row['date_effective']->format('Y-m-d')][$key] = $row;
            }
        }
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
    private function query(string $alias, int $employeeId): SelectQuery
    {
        if ($employeeId <= 0) {
            throw new InvalidArgumentException('ID nhân viên không hợp lệ.');
        }
        $table = $this->tables->get($alias);

        return $table->find()->select(['id', ...array_keys($table::WRITE_FIELDS)])
            ->where(['employee_id' => $employeeId, 'is_deleted' => 0])->disableHydration();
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
