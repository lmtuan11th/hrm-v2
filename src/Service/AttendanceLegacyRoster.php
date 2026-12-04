<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * D06_RosterService.GetShifts/GetShiftTimes.
 * GetWeekOfYear() trong source C# là extension ngoài; mặc định ISO 8601.
 * Nếu extension .NET dùng CalendarWeekRule khác, cần truyền $weekNumberResolver.
 */
final class AttendanceLegacyRoster
{
    private const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    public function __construct(private readonly ?\Closure $weekNumberResolver = null) {}

    public function getShifts(string $day, array $rosters, array $workHistories, array $orgRosters): array
    {
        $date = new DateTimeImmutable($day);
        $weekday = self::DAYS[(int)$date->format('w')];
        $daily = array_values(array_filter(
            $rosters,
            static fn(array $r): bool =>
            !empty($r['date_start']) && self::dateTime($r['date_start']) <= $day . ' 00:00:00'
                && (empty($r['date_end']) || self::dateTime($r['date_end']) >= $day . ' 00:00:00')
        ));

        // C#: Nếu có bất kỳ Roster Off thì không lấy Shift và cũng không fallback OrgRoster.
        if ($daily !== []) {
            foreach ($daily as $r) {
                if (($r['roster_type'] ?? '') === 'Off') {
                    return [];
                }
            }
            foreach (['Switch', 'Daily'] as $type) {
                foreach ($daily as $r) {
                    if (($r['roster_type'] ?? '') === $type && !empty($r[$weekday . '_shift_id'])) {
                        return [(int)$r[$weekday . '_shift_id']];
                    }
                }
            }
            return [];
        }

        $workHistory = $this->latestOnOrBefore($workHistories, 'date_effective', $day);
        if (!$workHistory || empty($workHistory['org_structure_id'])) {
            return [];
        }
        $orgId = (int)$workHistory['org_structure_id'];
        $orgCandidates = array_values(array_filter(
            $orgRosters,
            static fn(array $r): bool =>
            (int)($r['org_structure_id'] ?? 0) === $orgId
        ));
        $orgRoster = $this->latestOnOrBefore($orgCandidates, 'date_effective', $day);
        if ($orgRoster === null) {
            return [];
        }
        $week = $this->weekNumberResolver !== null
            ? ($this->weekNumberResolver)($date)
            : (int)$date->format('W');
        $slot = (int)$week % 2 !== 0 ? 1 : 2;
        $id = (int)($orgRoster[$weekday . '_shift_id' . $slot] ?? 0);
        return $id > 0 ? [$id] : [];
    }

    /** @return array{shift_start:string,shift_end:string,break_start:string,break_end:string,night_start:string,night_end:string} */
    public function getShiftTimes(string $day, array $shift): array
    {
        if (empty($shift['time_start']) || empty($shift['time_end'])) {
            throw new RuntimeException('Ca thiếu time_start/time_end.');
        }
        $start = $this->applyTime($day, $shift['time_start']);
        $end = $this->applyTime($day, $shift['time_end']);
        if ($end <= $start) {
            $end = $end->modify('+1 day');
        }
        $breakStart = $start;
        $breakEnd = $start;
        if (!empty($shift['break_time_start']) && !empty($shift['break_time_end'])) {
            $breakStart = $this->applyTime($day, $shift['break_time_start']);
            $breakEnd = $this->applyTime($day, $shift['break_time_end']);
            if ($breakStart < $start) {
                $breakStart = $breakStart->modify('+1 day');
            }
            if ($breakEnd < $breakStart) {
                $breakEnd = $breakEnd->modify('+1 day');
            }
        } else {
            // C#: Không có giờ nghỉ => đặt 2 mốc trùng giữa độ dài ca.
            $seconds = intdiv($end->getTimestamp() - $start->getTimestamp(), 2);
            $breakStart = $breakEnd = $start->modify('+' . $seconds . ' seconds');
        }
        $nightStart = $nightEnd = $start;
        if (!empty($shift['night_shift_start']) && !empty($shift['night_shift_end'])) {
            $nightStart = $this->applyTime($day, $shift['night_shift_start']);
            $nightEnd = $this->applyTime($day, $shift['night_shift_end']);
            if ($nightStart < $start) {
                $nightStart = $nightStart->modify('+1 day');
            }
            if ($nightEnd < $nightStart) {
                $nightEnd = $nightEnd->modify('+1 day');
            }
        }
        return array_map(static fn(DateTimeImmutable $dt): string => $dt->format('Y-m-d H:i:s'), [
            'shift_start' => $start,
            'shift_end' => $end,
            'break_start' => $breakStart,
            'break_end' => $breakEnd,
            'night_start' => $nightStart,
            'night_end' => $nightEnd,
        ]);
    }

    private function applyTime(string $day, mixed $time): DateTimeImmutable
    {
        $dt = $time instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($time)
            : new DateTimeImmutable((string)$time);
        return new DateTimeImmutable($day . ' ' . $dt->format('H:i:s'));
    }

    private function latestOnOrBefore(array $rows, string $column, string $day): ?array
    {
        $rows = array_values(array_filter(
            $rows,
            static fn(array $r): bool =>
            !empty($r[$column]) && self::dateTime($r[$column]) <= $day . ' 00:00:00'
        ));
        usort(
            $rows,
            static fn(array $a, array $b): int =>
            strcmp((string)$b[$column], (string)$a[$column])
        );
        return $rows[0] ?? null;
    }

    private static function dateTime(mixed $value): string
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : (strlen((string)$value) <= 10 ? (string)$value . ' 00:00:00' : (string)$value);
    }
}
