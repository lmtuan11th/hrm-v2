<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

final class AttendanceDailyFormula
{
    private array $rowsPerDate = [];
    private AttendanceFormulaRegistry $registry;

    /** Validate once per employee and count shifts by calendar date. */
    public function __construct(
        private readonly string $expression,
        array $workdays,
        private readonly array $dutyDays,
    ) {
        $this->registry = new AttendanceFormulaRegistry();
        $this->registry->validate(AttendanceFormulaRegistry::DAILY, $expression);
        foreach ($workdays as $row) {
            $date = AttendanceLegacyEngine::date($row['work_date'])->format('Y-m-d');
            $this->rowsPerDate[$date] = ($this->rowsPerDate[$date] ?? 0) + 1;
        }
    }

    /** Only recorded shifts under Addition can use daily credit. */
    public static function enabled(array $grade): bool
    {
        return ($grade['method_count_type'] ?? null) === 'Addition'
            && ($grade['tracking_method_type'] ?? null) === 'InOut'
            && trim((string)($grade[AttendanceFormulaRegistry::DAILY] ?? '')) !== '';
    }

    /** Only an unambiguous single shift may contribute a formula result for this date. */
    public function apply(
        array &$item,
        string $date,
        ?array $shift,
        float $shiftHours,
        float $paidHours,
        bool $exception,
    ): void {
        if (
            $exception || $this->rowsPerDate[$date] !== 1 || isset($this->dutyDays[$date])
            || $shift === null || $item['workday_type'] !== 'Workday'
            || $item['first_time_in'] === null || $item['last_time_out'] === null
            || (float)($item['pregnancy_hours'] ?? 0) !== 0.0
            || (float)($item['weekend_hours'] ?? 0) !== 0.0
            || (float)($item['weekend_night_hours'] ?? 0) !== 0.0
            || (float)($item['holiday_hours'] ?? 0) !== 0.0
            || (float)($item['holiday_night_hours'] ?? 0) !== 0.0
        ) {
            return;
        }

        // AnalyseLateEarly stores NULL for a zero deviation on a fully recorded shift.
        $late = $item['late_min_round'] ?? ($item['late_min'] === null ? 0 : null);
        $early = $item['early_min_round'] ?? ($item['early_min'] === null ? 0 : null);
        $values = [
            'LateMinRaw' => $item['late_min'] ?? 0,
            'EarlyMinRaw' => $item['early_min'] ?? 0,
            'LateMin' => $late,
            'EarlyMin' => $early,
            'LateEarlyMin' => $late !== null && $early !== null ? $late + $early : null,
            'ShiftHours' => $shiftHours,
            'ShiftPaidHours' => $paidHours,
            'WorkHours' => $item['work_hours'],
            'WorkPaidHours' => $item['work_paid_hours'],
            'PaidLeaveHours' => $item['paid_leave_hours'] ?? 0,
            'UnpaidLeaveHours' => $item['un_paid_leave_hours'] ?? 0,
            'BasePaidDays' => $item['work_paid_hours'] / $paidHours,
            'HasTimeIn' => (int)($item['first_time_in'] !== null),
            'HasTimeOut' => (int)($item['last_time_out'] !== null),
            'HasFullInOut' => (int)isset($item['first_time_in'], $item['last_time_out']),
            'IsWorkday' => (int)($item['workday_type'] === 'Workday'),
            'IsWeekend' => (int)($item['workday_type'] === 'Weekend'),
            'IsHoliday' => (int)($item['workday_type'] === 'Holiday'),
        ];
        try {
            $item[AttendanceFormulaRegistry::RESULT] = $this->registry->evaluate(
                AttendanceFormulaRegistry::DAILY,
                $this->expression,
                $values,
            );
        } catch (RuntimeException $error) {
            throw new RuntimeException("Công thức công hưởng lương ngày $date: " . $error->getMessage(), 0, $error);
        }
    }
}
