<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use RuntimeException;

/** Port GetPeriodDate(periodFrom, periodTo, month) của C#. */
final class AttendanceLegacyPeriod
{
    public function build(string $month, array $grade): array
    {
        $m = DateTimeImmutable::createFromFormat('!Y-m', $month);
        if (!$m || $m->format('Y-m') !== $month) {
            throw new RuntimeException('Tháng phải có dạng YYYY-MM.');
        }
        [$attFrom, $attTo] = $this->range($m, $grade['w_from'] ?? null, $grade['w_end'] ?? null);
        [$leaveFrom, $leaveTo] = ((int)($grade['l_from'] ?? 0) > 0 && (int)($grade['l_end'] ?? 0) > 0)
            ? $this->range($m, $grade['l_from'], $grade['l_end']) : [$attFrom, $attTo];
        [$otFrom, $otTo] = ((int)($grade['ot_from'] ?? 0) > 0 && (int)($grade['ot_end'] ?? 0) > 0)
            ? $this->range($m, $grade['ot_from'], $grade['ot_end']) : [$attFrom, $attTo];

        return [
            'attendance_from' => $attFrom,
            'attendance_to' => $attTo,
            'leave_from' => $leaveFrom,
            'leave_to' => $leaveTo,
            'overtime_from' => $otFrom,
            'overtime_to' => $otTo,
        ];
    }

    private function range(DateTimeImmutable $month, mixed $periodFrom, mixed $periodTo): array
    {
        $start = $month;
        $end = $month->modify('+1 month')->modify('-1 second');
        if ((int)$periodFrom <= 0 || (int)$periodTo <= 0) {
            return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        }
        // C# AddDays(from - 1), rồi AddMonths(-1) nếu from >= to.
        $start = $month->modify('+' . ((int)$periodFrom - 1) . ' days');
        $end = $month->modify('+' . (int)$periodTo . ' days')->modify('-1 second');
        if ((int)$periodFrom >= (int)$periodTo) {
            // DateTime.AddMonths(-1) trong .NET CLAMP vào ngày cuối tháng nếu thiếu ngày.
            $prev = $start->modify('first day of previous month');
            $day = min((int)$start->format('j'), (int)$prev->format('t'));
            $start = $prev->setDate((int)$prev->format('Y'), (int)$prev->format('m'), $day);
        }
        if ($end->format('Y-m') !== $month->format('Y-m')) {
            $end = $month->modify('+1 month')->modify('-1 second');
        }
        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
    }
}
