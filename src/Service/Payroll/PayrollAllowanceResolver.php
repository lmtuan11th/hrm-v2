<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use Cake\ORM\Locator\LocatorInterface;
use Cake\ORM\TableRegistry;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use UnexpectedValueException;

/** Read effective allowances for an employee already authorized by the caller. */
final class PayrollAllowanceResolver
{
    private readonly LocatorInterface $tables;

    /** Use the caller's table locator and connection where supplied. */
    public function __construct(?LocatorInterface $tables = null)
    {
        $this->tables = $tables ?? TableRegistry::getTableLocator();
    }

    /** Include the last day of an assignment and open-ended intervals. */
    public function resolveUsualAllowances(int $employeeId, string|DateTimeInterface $date): array
    {
        return $this->resolveUsualAllowancePeriods($employeeId, $date, $date);
    }

    /** Return each regular allowance with both original and clipped dates. */
    public function resolveUsualAllowancePeriods(
        int $employeeId,
        string|DateTimeInterface $dateFrom,
        string|DateTimeInterface $dateTo,
    ): array {
        return $this->resolve($employeeId, $dateFrom, $dateTo, true);
    }

    /** Preserve every independent event, including overlapping events of the same type. */
    public function resolveUnusualAllowances(
        int $employeeId,
        string|DateTimeInterface $dateFrom,
        string|DateTimeInterface $dateTo,
    ): array {
        return $this->resolve($employeeId, $dateFrom, $dateTo, false);
    }

    /** Resolve a period without aggregating amounts or executing catalog formulas. */
    private function resolve(
        int $employeeId,
        string|DateTimeInterface $dateFrom,
        string|DateTimeInterface $dateTo,
        bool $usual,
    ): array {
        $from = $this->day($dateFrom);
        $to = $this->day($dateTo);
        if ($employeeId <= 0 || $from > $to) {
            throw new InvalidArgumentException('Nhân viên hoặc khoảng ngày phụ cấp không hợp lệ.');
        }
        $table = $this->tables->get($usual ? 'EmployeeUsualAllowances' : 'EmployeeUnusualAllowances');
        $type = $usual ? 'usual_allowance' : 'unusual_allowance';
        $field = $type . '_id';
        $alias = $table->getAlias();
        $catalog = $usual ? 'usual_allowances' : 'unusual_allowances';
        // Retain rows with broken references so they can be reported instead of silently excluded.
        $query = $table->find()->disableHydration()
            ->select(array_map($table->aliasField(...), ['id', ...array_keys($table::WRITE_FIELDS)]))
            ->leftJoin(
                ['AllowanceType' => $catalog],
                "AllowanceType.id = $alias.$field AND AllowanceType.is_deleted = 0",
            )
            ->leftJoin(['Currency' => 'currencies'], "Currency.id = $alias.amount_currency_id")
            ->select([
                'allowance_code' => 'AllowanceType.code',
                'allowance_name' => 'AllowanceType.' . $type . '_name',
                'currency_code' => 'Currency.code',
                'currency_deleted' => 'Currency.is_deleted',
            ])
            ->where(["$alias.employee_id" => $employeeId, "$alias.is_deleted" => 0])
            ->where(['OR' => ["$alias.date_start <=" => $to . ' 23:59:59', "$alias.date_start IS" => null]])
            ->where(['OR' => ["$alias.date_end >=" => $from . ' 00:00:00', "$alias.date_end IS" => null]])
            ->orderBy(["$alias.date_start" => 'ASC', "$alias.id" => 'ASC']);

        $result = [];
        foreach ($query as $row) {
            $start = $row['date_start']?->format('Y-m-d');
            $end = $row['date_end']?->format('Y-m-d');
            $code = trim((string)$row['allowance_code']);
            if ($code === '' || trim((string)$row['allowance_name']) === '') {
                throw new UnexpectedValueException("Thiếu danh mục hoặc mã phụ cấp hợp lệ ở bản ghi #{$row['id']}.");
            }
            if ($row['currency_deleted'] || trim((string)$row['currency_code']) === '') {
                throw new UnexpectedValueException("Tiền tệ không hợp lệ ở bản ghi phụ cấp #{$row['id']}.");
            }
            if ($start === null || (!$usual && $end === null) || ($end !== null && $start > $end)) {
                throw new UnexpectedValueException("Khoảng ngày không hợp lệ ở bản ghi phụ cấp #{$row['id']}.");
            }
            if (!preg_match('/\A\d{1,16}(?:\.\d{1,4})?\z/', (string)$row['amount'])) {
                throw new UnexpectedValueException("Số tiền không hợp lệ ở bản ghi phụ cấp #{$row['id']}.");
            }
            unset($row['currency_deleted']);
            $row['date_start'] = $start;
            $row['date_end'] = $end;
            $row['amount'] = (string)$row['amount'];
            $row['from'] = max($from, $start);
            $row['to'] = min($to, $end ?? $to);
            $row['element'] = ($usual ? 'UsualAllowance_' : 'UnusualAllowance_') . $code;
            $result[] = $row;
        }

        return $result;
    }

    /** Reject invalid dates instead of accepting automatic calendar rollover. */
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
