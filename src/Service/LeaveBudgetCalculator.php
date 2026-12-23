<?php
declare(strict_types=1);

namespace App\Service;

use App\Enum\LeaveDurationType;
use Closure;
use DateTimeImmutable;
use RuntimeException;

/**
 * Pure calculation port of D06_LeaveBudgetService.AnalyseLeaveBudget.
 * Does not write attendance or leave requests; allocates configured prior-year carry first.
 * Input dates must be normalized by the analysis service.
 */
final class LeaveBudgetCalculator
{
    public const LEAVE_TYPE = 'AnnualLeave';

    /** Share the existing roster implementation and allow a verified numeric formula adapter. */
    public function __construct(
        private readonly AttendanceLegacyRoster $roster = new AttendanceLegacyRoster(),
        private readonly ?Closure $formula = null,
    ) {
    }

    /**
     * @param array $context employee, grade, histories, positions, job_titles,
     * rosters, org_rosters, shifts, leaves, holiday_dates, header
     * Catalog arrays indexed by id; holiday_dates indexed by ISO date.
     */
    public function calculate(int $year, array $context): array
    {
        if ($year < 1900 || $year > 9998) {
            throw new RuntimeException('Năm phân tích không hợp lệ.');
        }
        $employee = $context['employee'];
        $grade = $context['grade'];
        $histories = $context['histories'];
        $header = $context['header'] ?? [];
        $from = new DateTimeImmutable(sprintf('%04d-01-01', $year));
        $until = $from->modify('+1 year'); // exclusive
        $hire = $this->date($employee['date_employment'] ?? null);
        if ($hire === null) {
            throw new RuntimeException('Thiếu ngày vào làm việc.');
        }
        $quit = $this->date($employee['date_quit'] ?? null);
        $probationEnd = $this->date($employee['date_end_probation'] ?? null);
        $start = max($from, $hire);
        $end = min($until, $quit ?? $until); // date_quit treated as first non-working date
        if ($start >= $end) {
            throw new RuntimeException('Nhân viên không có thời gian làm việc trong năm.');
        }

        $segments = $this->allowanceSegments($start, $end, $context);
        $base = $this->annualBase($segments, $end);
        $dailyUsage = $this->leaveUsage($start, $end, $context);
        $carry = (float)($header['addin_last_year'] ?? 0);
        $expiry = $this->date($header['expire_last_year'] ?? null);
        if (!is_finite($carry) || $carry < 0 || $carry >= 100000000) {
            throw new RuntimeException('Phép chuyển năm trước không hợp lệ.');
        }
        if ($carry > 0 && $expiry === null) {
            throw new RuntimeException('Có phép chuyển năm trước nhưng chưa cấu hình ngày hết hạn.');
        }
        $carry = round($carry, 4);
        $expiryKey = $expiry?->format('Y-m-d');
        $months = [];
        $usedCarry = 0.0;
        ksort($dailyUsage);
        foreach ($dailyUsage as $date => $amount) {
            $monthKey = substr($date, 0, 7) . '-01';
            $amount = round($amount, 4);
            $fromCarry = $expiryKey !== null && $date <= $expiryKey
                ? min($amount, max(0, $carry - $usedCarry)) : 0;
            $usedCarry = round($usedCarry + $fromCarry, 4);
            $months[$monthKey]['used'] = round(($months[$monthKey]['used'] ?? 0) + $amount, 4);
            $months[$monthKey]['carry'] = round(($months[$monthKey]['carry'] ?? 0) + $fromCarry, 4);
        }
        $evaluate = $this->formula ?? (new LeaveBudgetFormula())->evaluate(...);
        $expression = (string)($grade['annual_leave_formula'] ?? '');
        // Carry is allocated separately. Prevent legacy expressions from adding it twice.
        if (preg_match('/\bAddinLastYear\b/i', $expression)) {
            throw new RuntimeException('Công thức phép năm chỉ được cấp phép năm hiện tại, không cộng AddinLastYear.');
        }
        $details = [];
        $used = 0.0;
        $cumulativeCarry = 0.0;
        $last = $until->modify('-1 day')->modify('first day of this month');
        for ($month = $from; $month < $until; $month = $next) {
            $next = $month->modify('+1 month');
            $monthEnd = $next->modify('-1 day');
            $monthKey = $month->format('Y-m-d');
            // The legacy formula receives both dates and numeric flags.
            // Date-valued functions require an explicitly compatible formula adapter.
            $history = $this->history($histories, $monthEnd);
            $seniority = $hire <= $monthEnd ? $hire->diff($monthEnd) : null;
            $variables = [
                'Year' => $year,
                'CurrentMonth' => $month,
                'MonthNumber' => (int)$month->format('n'), // explicit PHP extension
                'DateStart' => $start,
                'DateEnd' => min($last, $quit ?? $last),
                'DateQuit' => $quit,
                'DateHire' => $hire,
                'DateEndProbation' => $probationEnd,
                'IsQuit' => $quit !== null && $quit <= $monthEnd,
                'IsProbation' => $probationEnd !== null && $probationEnd >= $month,
                'IsHire' => $hire >= $month && $hire < $next,
                'DaySeniority' => $seniority?->d ?? 0,
                'MonthSeniority' => ($seniority?->y ?? 0) * 12 + ($seniority?->m ?? 0),
                'Position' => $context['positions'][(int)($history['position_id'] ?? 0)]['code'] ?? '',
                'JobTitle' => $context['job_titles'][(int)($history['job_title_id'] ?? 0)]['code'] ?? '',
                'FirstMonth' => $start->modify('first day of this month'),
                'LastMonth' => $end->modify('-1 day')->modify('first day of this month'),
                'Budget' => $base,
                'AccruedBudget' => $this->annualBase($segments, $next),
            ];
            $budget = (float)$evaluate($expression, $variables);
            if (!is_finite($budget) || $budget < 0 || $budget >= 100000000) {
                throw new RuntimeException('Kết quả công thức phép năm không hợp lệ.');
            }
            $budget = round($budget, 4);
            $monthUsed = $months[$monthKey]['used'] ?? 0.0;
            $used = round($used + $monthUsed, 4);
            $cumulativeCarry = round($cumulativeCarry + ($months[$monthKey]['carry'] ?? 0), 4);
            // expiry date is usable inclusively; at close of that date, unused carry expires.
            $carryRemain = $expiryKey !== null && $next->format('Y-m-d') <= $expiryKey
                ? round(max(0, $carry - $cumulativeCarry), 4) : 0.0;
            $effectiveCarry = round($cumulativeCarry + $carryRemain, 4);
            $expiredCarry = round(max(0, $carry - $effectiveCarry), 4);
            $detail = [
                'month' => $monthKey,
                'budget' => $budget,
                'used' => $used,
                'used_in_month' => $monthUsed,
                'add_in' => $effectiveCarry,
                'used_last_year' => $cumulativeCarry,
                'remain_last_year' => $carryRemain,
                'expired_last_year' => $expiredCarry,
                'remain' => round($budget + $effectiveCarry - $used, 4),
            ];
            foreach ($detail as $field => $value) {
                if ($field !== 'month' && abs($value) >= 100000000) {
                    throw new RuntimeException('Kết quả phép vượt phạm vi lưu DECIMAL(12,4).');
                }
            }
            $details[] = $detail;
        }

        return [
            'base_annual_entitlement' => $base,
            'month_start' => $from->format('Y-m-d'),
            'month_end' => $last->format('Y-m-d'),
            'details' => $details,
        ];
    }

    /** Resolve consecutive allowance levels once for the full employment interval. */
    private function allowanceSegments(DateTimeImmutable $from, DateTimeImmutable $until, array $context): array
    {
        // Group consecutive dates with the same effective allowance. This avoids
        // counting a JobTitle/Position transition twice or losing an explicit zero.
        $segments = [];
        $segmentStart = $from;
        $previous = null;
        for ($day = $from; $day < $until; $day = $day->modify('+1 day')) {
            $history = $this->history($context['histories'], $day);
            $rate = $context['employee']['annual_leave_days'] ?? null;
            foreach (['job_title_id' => 'job_titles', 'position_id' => 'positions'] as $key => $catalog) {
                if ($rate !== null) {
                    break;
                }
                $id = (int)($history[$key] ?? 0);
                if ($id && !isset($context[$catalog][$id])) {
                    throw new RuntimeException('Thiếu danh mục lịch sử để xác định hạn mức phép.');
                }
                $rate = $context[$catalog][$id]['annual_leave_days'] ?? null;
            }
            $rate ??= $context['grade']['annual_leave_on_year'] ?? null;
            if ($rate === null || !is_numeric($rate) || (float)$rate < 0 || !is_finite((float)$rate)) {
                throw new RuntimeException('Chưa cấu hình số ngày phép năm.');
            }
            // Missing history with no explicit employee override is uncertain:
            // position/job title could override the grade.
            if ($history === null && ($context['employee']['annual_leave_days'] ?? null) === null) {
                throw new RuntimeException('Thiếu lịch sử làm việc để xác định hạn mức phép.');
            }
            $rate = (float)$rate;
            if ($previous !== null && abs($previous - $rate) > 1e-9) {
                $segments[] = [$segmentStart, $day, $previous];
                $segmentStart = $day;
            }
            $previous = $rate;
        }
        if ($previous !== null) {
            $segments[] = [$segmentStart, $until, $previous];
        }

        return $segments;
    }

    /** Prorate each segment through the exclusive cutoff, using the annual rounding rules. */
    private function annualBase(array $segments, DateTimeImmutable $until): float
    {
        $total = 0.0;
        foreach ($segments as [$start, $end, $rate]) {
            if ($start >= $until) {
                break;
            }
            $total += $this->segmentBudget($start, min($end, $until), $rate);
        }

        return round($total, 4);
    }

    /** Legacy calendar-month proration, rounded separately per allowance segment. */
    private function segmentBudget(DateTimeImmutable $from, DateTimeImmutable $until, float $rate): float
    {
        $months = 0.0;
        for ($month = $from->modify('first day of this month'); $month < $until; $month = $next) {
            $next = $month->modify('+1 month');
            $days = max($month, $from)->diff(min($next, $until))->days;
            $months += $days / (int)$month->format('t');
        }
        // Approximation of legacy external DataHelper.RoundUp(x, 2).
        $months = ceil($months * 100 - 1e-9) / 100;
        $value = $rate / 12 * $months;
        $floor = floor($value);
        // Legacy special case: exactly n + 0.5 becomes n + 1.
        if (abs($value - $floor - 0.5) < 1e-9) {
            return $floor + 1;
        }

        return ceil($value * 2 - 1e-9) / 2;
    }

    /** Resolve effective history without silently picking one of two overlapping records. */
    private function history(array $rows, DateTimeImmutable $day): ?array
    {
        $key = $day->format('Y-m-d');
        $matches = array_values(array_filter($rows, static function (array $row) use ($key): bool {
            return !empty($row['date_effective']) && substr($row['date_effective'], 0, 10) <= $key
                && (empty($row['date_expiry']) || substr($row['date_expiry'], 0, 10) >= $key)
                && (empty($row['date_quit']) || substr($row['date_quit'], 0, 10) > $key);
        }));
        if (count($matches) > 1) {
            throw new RuntimeException('Lịch sử công tác chồng lấn ngày ' . $key);
        }

        return $matches[0] ?? null;
    }

    /** Determine one scheduled shift, or a known scheduled day off. */
    private function schedule(DateTimeImmutable $day, array $context): ?array
    {
        $key = $day->format('Y-m-d');
        $history = $this->history($context['histories'], $day);
        if ($history) {
            $history['date_effective'] = $key . ' 00:00:00';
        }
        $rosters = array_values(array_filter($context['rosters'], static function (array $row) use ($key): bool {
            return !empty($row['date_start']) && $row['date_start'] <= "$key 00:00:00"
                && (empty($row['date_end']) || $row['date_end'] >= "$key 00:00:00");
        }));
        if (count($rosters) > 1) {
            throw new RuntimeException('Lịch cá nhân chồng lấn ngày ' . $key);
        }
        if ($rosters && !in_array($rosters[0]['roster_type'], ['Daily', 'Switch', 'Off'], true)) {
            throw new RuntimeException('Loại lịch cá nhân chưa xác định ngày ' . $key);
        }
        $matchesUnit = static function (array $row) use ($history, $key): bool {
            return (int)$row['org_structure_id'] === (int)($history['org_structure_id'] ?? 0)
                && !empty($row['date_effective']) && $row['date_effective'] <= "$key 00:00:00";
        };
        $orgs = array_values(array_filter($context['org_rosters'], $matchesUnit));
        usort($orgs, static fn($a, $b) => strcmp($b['date_effective'], $a['date_effective']));
        if (isset($orgs[1]) && $orgs[0]['date_effective'] === $orgs[1]['date_effective'] && !$rosters) {
            throw new RuntimeException('Lịch đơn vị chồng lấn ngày ' . $key);
        }
        $ids = $this->roster->getShifts($key, $rosters, $history ? [$history] : [], $orgs);
        if (!$ids) {
            if (!$rosters && !$orgs) {
                throw new RuntimeException('Thiếu lịch làm việc ngày ' . $key);
            }

            return null;
        }
        if (count($ids) !== 1 || !isset($context['shifts'][$ids[0]])) {
            throw new RuntimeException('Chưa xác định được ca ngày ' . $key);
        }

        return $context['shifts'][$ids[0]];
    }

    /** Calendar-day leave and elapsed-time leave share a single daily usage ledger. */
    private function leaveUsage(DateTimeImmutable $from, DateTimeImmutable $until, array $context): array
    {
        $days = $intervals = [];
        foreach ($context['leaves'] as $leave) {
            $start = $this->date($leave['date_start'] ?? null);
            $end = $this->date($leave['date_end'] ?? null);
            if ($start === null || $end === null || $leave['date_end'] < $leave['date_start']) {
                throw new RuntimeException('Khoảng thời gian đơn nghỉ không hợp lệ.');
            }
            $duration = LeaveDurationType::tryFrom((string)($leave['duration_type'] ?? ''));
            if ($duration === null) {
                throw new RuntimeException('Loại thời lượng nghỉ chưa được hỗ trợ.');
            }
            // An early-morning request may belong to the previous day's overnight shift.
            $first = max($from, $duration === LeaveDurationType::MiddleShift ? $start->modify('-1 day') : $start);
            $last = min($until, $end->modify('+1 day'));
            for ($day = $first; $day < $last; $day = $day->modify('+1 day')) {
                $key = $day->format('Y-m-d');
                if (isset($context['holiday_dates'][$key])) {
                    continue;
                }
                $shift = $this->schedule($day, $context);
                if ($shift === null) {
                    continue;
                }
                $times = $this->roster->getShiftTimes($key, $shift);
                $left = new DateTimeImmutable($times['shift_start']);
                $right = new DateTimeImmutable($times['shift_end']);
                $amount = 1.0;
                if ($duration === LeaveDurationType::FirstHalfShift) {
                    $right = new DateTimeImmutable($times['break_start']);
                    $amount = 0.5;
                } elseif ($duration === LeaveDurationType::LastHalfShift) {
                    $left = new DateTimeImmutable($times['break_end']);
                    $amount = 0.5;
                } elseif ($duration === LeaveDurationType::MiddleShift) {
                    $left = max($left, new DateTimeImmutable($leave['date_start']));
                    $right = min($right, new DateTimeImmutable($leave['date_end']));
                    if ($right <= $left) {
                        continue;
                    }
                    $paid = (float)($shift['paid_hours'] ?? $shift['work_hours'] ?? 0);
                    if ($paid <= 0 || !is_finite($paid)) {
                        throw new RuntimeException('Ca có số giờ hưởng công không hợp lệ.');
                    }
                    // Legacy annual leave uses elapsed time including overlap with the break.
                    $amount = ($right->getTimestamp() - $left->getTimestamp()) / 3600 / $paid;
                }
                if ($right <= $left) {
                    throw new RuntimeException('Khung giờ nghỉ không hợp lệ ngày ' . $key);
                }
                foreach ($intervals as [$existingStart, $existingEnd]) {
                    if ($left < $existingEnd && $right > $existingStart) {
                        throw new RuntimeException('Đơn nghỉ chồng lấn ngày ' . $key);
                    }
                }
                $intervals[] = [$left, $right];
                $days[$key] = ($days[$key] ?? 0) + $amount;
                if ($days[$key] > 1 + 1e-8) {
                    throw new RuntimeException('Ngày ' . $key . ' có tổng phép vượt 1 ngày; cần đối soát.');
                }
            }
        }

        return $days;
    }

    /** Normalize source dates at the calendar-day boundary. */
    private function date(mixed $value): ?DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }
        $key = substr((string)$value, 0, 10);
        if (!DutyFields::validDate($key)) {
            throw new RuntimeException('Ngày nguồn phép năm không hợp lệ.');
        }

        return new DateTimeImmutable($key);
    }
}
