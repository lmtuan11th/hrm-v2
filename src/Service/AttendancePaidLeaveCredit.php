<?php
declare(strict_types=1);

namespace App\Service;

/** Accumulate paid leave independently of the original attendance hours and formula result. */
final class AttendancePaidLeaveCredit
{
    private array $intervals = [];
    private array $firstMiddleStart = [];

    /** Collect the covered fraction of a shift after the engine has resolved automatic leave. */
    public function add(
        string $date,
        array $leave,
        float $hours,
        float $shiftHours,
        float $companyRate,
        ?array $times,
        ?string $firstTimeIn,
    ): void {
        // The catalog supports both fractional rates (1.00) and legacy percentages (100.00).
        $rate = $companyRate > 1 ? min(1.0, $companyRate / 100) : $companyRate;
        $start = 0.0;
        $length = $hours / $shiftHours;
        if ($leave['duration_type'] === 'LastHalfShift') {
            $start = 0.5;
        } elseif ($leave['duration_type'] === 'MiddleShift') {
            $from = AttendanceLegacyEngine::date($leave['date_start'])->getTimestamp();
            // With no shift times or punch, use one origin for all middle intervals on the date.
            $this->firstMiddleStart[$date] ??= $from;
            $origin = isset($times['shift_start']) || $firstTimeIn !== null
                ? AttendanceLegacyEngine::date($times['shift_start'] ?? $firstTimeIn)->getTimestamp()
                : $this->firstMiddleStart[$date];
            $offset = $from - $origin;
            if (isset($times['break_start'], $times['break_end'])) {
                $breakStart = AttendanceLegacyEngine::date($times['break_start'])->getTimestamp();
                $breakEnd = AttendanceLegacyEngine::date($times['break_end'])->getTimestamp();
                $offset -= max(0, min($from, $breakEnd) - max($origin, $breakStart));
            }
            $start = $offset / ($shiftHours * 3600);
        }
        $end = min(1.0, $start + $length);
        $start = max(0.0, $start);
        if ($end > $start) {
            $this->intervals[$date][] = [$start, $end, $rate];
        }
    }

    /** Each covered portion earns at most one rate, including duplicate rows for multiple shifts. */
    public function daysByDate(): array
    {
        $days = [];
        foreach ($this->intervals as $date => $intervals) {
            $points = [];
            foreach ($intervals as [$start, $end]) {
                $points[] = $start;
                $points[] = $end;
            }
            sort($points, SORT_NUMERIC);
            $days[$date] = 0.0;
            for ($i = 1, $count = count($points); $i < $count; $i++) {
                if ($points[$i] === $points[$i - 1]) {
                    continue;
                }
                $rate = 0.0;
                foreach ($intervals as [$start, $end, $value]) {
                    if ($start <= $points[$i - 1] && $end >= $points[$i]) {
                        $rate = max($rate, $value);
                    }
                }
                $days[$date] += ($points[$i] - $points[$i - 1]) * $rate;
            }
        }

        return $days;
    }
}
