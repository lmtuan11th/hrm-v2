<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * Port nghiệp vụ AnalyseWorkday/AnalyseLateEarly/AnalyseOvertime trong D06_WorkdayService.
 * Xử lý tuần tự để tránh thứ tự ghi bất định của Parallel.ForEach C#.
 * Các phép Round chỉ xử lý biểu thức số học an toàn; không đoán hàm RedExpress chưa có mã.
 */
final class AttendanceLegacyWorkday
{
    public function __construct(
        private readonly AttendanceLegacyRoster $roster = new AttendanceLegacyRoster(),
        private readonly AttendanceLegacyFormula $formula = new AttendanceLegacyFormula()
    ) {}

    /** Port trường hợp NoInOut của CalculateAttendance: chỉ gọi nếu KHÔNG có Workday trong kỳ. */
    public function synthesizeNoInOut(
        array $employee,
        array $period,
        array $grade,
        array $rosters,
        array $histories,
        array $orgRosters,
        array $shifts,
        array $leaves,
        array $maternities,
        array $trips,
        array $holidays,
        array $leaveTypes
    ): array {
        $result = [];
        $day = substr($period['attendance_from'], 0, 10);
        $end = substr($period['attendance_to'], 0, 10);
        for (; $day <= $end; $day = (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d')) {
            if ($this->notEmployed($employee, $day)) {
                continue;
            }
            $dailyLeaves = $this->onDate($leaves, $day, 'date_start', 'date_end');
            $hasMaternity = $this->hasMaternity($maternities, $day);
            $hasTrip = $this->onDate($trips, $day, 'date_start_actual', 'date_end_actual') !== [];
            $hasFull = $this->hasFullLeave($dailyLeaves);
            $hasRemove = $this->hasFullLeave(array_values(array_filter(
                $dailyLeaves,
                static fn(array $l): bool => (int)($leaveTypes[(int)($l['leave_type_id'] ?? 0)]['remove_holiday'] ?? 0) === 1
            )));
            $isHoliday = isset($holidays[$day]);
            $ids = $this->roster->getShifts($day, $rosters, $histories, $orgRosters);
            if ($ids === []) {
                $workday = $this->baseWorkday($employee, $day, null, $isHoliday ? 'Holiday' : 'Weekend');
                if ($isHoliday && !$hasMaternity && !$hasRemove) {
                    $workday['leave_type_id'] = $grade['holiday_leave_id'] ?? null;
                }
                $result[] = $workday;
                continue;
            }
            foreach ($ids as $id) {
                if (!isset($shifts[$id])) {
                    throw new RuntimeException("Thiếu ca {$id} trong ngày {$day}.");
                }
                $shift = $shifts[$id];
                $times = $this->roster->getShiftTimes($day, $shift);
                $workday = $this->baseWorkday($employee, $day, $id, $isHoliday ? 'Holiday' : 'Workday');
                $workday['resolved_shift_times'] = $times;
                if (!$hasFull && !$hasMaternity && !$hasTrip && !$isHoliday) {
                    $workday['in_time'] = $times['shift_start'];
                    $workday['out_time'] = $times['shift_end'];
                    $workday['in_time_root'] = $times['shift_start'];
                    $workday['out_time_root'] = $times['shift_end'];
                    $workday['work_hours'] = $this->hours($times['shift_start'], $times['shift_end'])
                        - $this->overlap($times['shift_start'], $times['shift_end'], $times['break_start'], $times['break_end']) / 3600;
                } else {
                    if ($hasTrip && !$isHoliday && !$hasMaternity && !$hasFull) {
                        $workday['leave_type_id'] = $grade['business_leave_id'] ?? null;
                    }
                    if ($isHoliday && !$hasMaternity && !$hasRemove) {
                        $workday['leave_type_id'] = $grade['holiday_leave_id'] ?? null;
                    }
                    if ($hasMaternity && !$hasFull) {
                        $workday['leave_type_id'] = $grade['pregnant_leave_id'] ?? null;
                    }
                }
                // NoInOut không có phút đi trễ/về sớm vì giờ đã gán theo ca.
                $result[] = $workday;
            }
        }
        return $result;
    }

    /** Phân tích ngày làm việc từ các log trong cửa sổ ca, theo C# AnalyseWorkday. */
    public function analyseScheduledDay(
        array $employee,
        string $day,
        array $shift,
        array $logs,
        array $grade,
        array $leaves,
        array $pregnancies,
        array $maternities,
        array $trips,
        bool $isHoliday,
        array $rosters,
        array $histories,
        array $orgRosters,
        array $holidayDates
    ): array {
        $times = $this->roster->getShiftTimes($day, $shift);
        $id = (int)$shift['id'];
        $w = $this->baseWorkday($employee, $day, $id, $isHoliday ? 'Holiday' : 'Workday');
        $w['resolved_shift_times'] = $times;
        $dailyLeaves = $this->onDate($leaves, $day, 'date_start', 'date_end');
        $hasFull = $this->hasFullLeave($dailyLeaves);
        $hasMaternity = $this->hasMaternity($maternities, $day);
        $hasTrip = $this->onDate($trips, $day, 'date_start_actual', 'date_end_actual') !== [];
        $hasRemove = $this->hasFullLeave(array_values(array_filter(
            $dailyLeaves,
            static fn(array $l): bool => !empty($l['remove_holiday'])
        )));
        if (($grade['tracking_method_type'] ?? null) === 'NoInOut') {
            if (!$hasFull && !$hasMaternity && !$hasTrip && !$isHoliday) {
                $w['in_time'] = $times['shift_start'];
                $w['out_time'] = $times['shift_end'];
            }
        } else {
            $low = (new DateTimeImmutable($times['shift_start']))
                ->modify('-' . (int)round((float)($shift['before_hours'] ?? 0) * 3600) . ' seconds')->format('Y-m-d H:i:s');
            $high = (new DateTimeImmutable($times['shift_end']))
                ->modify('+' . (int)round((float)($shift['after_hours'] ?? 0) * 3600) . ' seconds')->format('Y-m-d H:i:s');
            [$w['in_time'], $w['out_time']] = $this->getFirstLast($logs, $low, $high, $times);
            $this->analyseLateEarly($w, $shift, $grade, $dailyLeaves, $pregnancies, $times);
        }
        $w['in_time_root'] = $w['in_time'];
        $w['out_time_root'] = $w['out_time'];

        // Phần WDeposit: C# cho phép lấp mốc thiếu trong cuối kỳ công.
        if (($w['in_time'] === null || $w['out_time'] === null) && !empty($grade['w_deposit']) && !empty($grade['w_end'])) {
            $month = substr($day, 0, 7);
            $period = (new AttendanceLegacyPeriod())->build($month, $grade);
            $deposited = (new AttendanceLegacyPeriod())->build($month, [
                'w_from' => $grade['w_deposit'],
                'w_end' => $grade['w_end'],
            ]);
            if (
                $deposited['attendance_from'] >= $period['attendance_from']
                && $deposited['attendance_to'] <= $period['attendance_to']
                && $day >= substr($deposited['attendance_from'], 0, 10)
                && $day <= substr($deposited['attendance_to'], 0, 10)
                && !$hasFull && !$hasMaternity && !$hasTrip && !$isHoliday
            ) {
                $pregnancy = $this->onDate($pregnancies, $day, 'date_start', 'date_end')[0] ?? null;
                $allowedLate = $allowedEarly = 0;
                if ($pregnancy !== null) {
                    $choice = $pregnancy['early_type'] ?? null;
                    if ($choice === 'ShiftLateEarly' || !empty($shift['pregnancy_priority'])) {
                        $choice = $shift['pregnancy_type'] ?? null;
                    }
                    $allowedLate = $choice === 'Late' ? 1 : 0;
                    $allowedEarly = $choice === 'Early' ? 1 : 0;
                    $w['pregnancy_hours'] = $allowedLate + $allowedEarly;
                }
                $w['in_time'] ??= (new DateTimeImmutable($times['shift_start']))->modify('+' . $allowedLate . ' hours')->format('Y-m-d H:i:s');
                $w['out_time'] ??= (new DateTimeImmutable($times['shift_end']))->modify('-' . $allowedEarly . ' hours')->format('Y-m-d H:i:s');
            }
        }

        if ($hasTrip && !$isHoliday && !$hasMaternity && !$hasFull) {
            $w['leave_type_id'] = $grade['business_leave_id'] ?? null;
        }
        if ($isHoliday && !$hasMaternity && !$hasRemove) {
            $w['leave_type_id'] = $grade['holiday_leave_id'] ?? null;
        }
        if ($hasMaternity && !$hasFull) {
            $w['leave_type_id'] = $grade['pregnant_leave_id'] ?? null;
        }

        /**
         * Ghi nhận loại nghỉ phép cả ngày.
         *
         * Không phụ thuộc vào dữ liệu IN/OUT.
         * Không ghi đè loại nghỉ đặc biệt đã được xác định.
         */
        if ($hasFull && ($w['workday_type'] ?? '') === 'Workday' && empty($w['leave_type_id'])) {
            $leaveTypeIds = [];

            foreach ($dailyLeaves as $leave) {
                if (!in_array($leave['duration_type'] ?? '', ['Full', 'FirstHalfShift', 'LastHalfShift'], true)) {
                    continue;
                }
                $leaveTypeId = (int)($leave['leave_type_id'] ?? 0);
                if ($leaveTypeId > 0) {
                    $leaveTypeIds[] = $leaveTypeId;
                }
            }
            $leaveTypeIds = array_values(array_unique($leaveTypeIds));
            // Chỉ gán khi xác định được một loại nghỉ duy nhất.
            if (count($leaveTypeIds) === 1) {
                $w['leave_type_id'] = $leaveTypeIds[0];
            }
        }
        
        $w['data_type'] = $this->dataType($w, $hasFull || $hasMaternity || $hasTrip || $isHoliday);
        $this->analyseOvertime($w, $times, $rosters, $histories, $orgRosters, $holidayDates);
        if ($w['in_time'] !== null && $w['out_time'] !== null) {
            $w['work_hours'] = $this->hours($w['in_time'], $w['out_time'])
                - $this->overlap($w['in_time'], $w['out_time'], $times['break_start'], $times['break_end']) / 3600;
        }
        return $w;
    }

    /** AnalyseLateEarly() cho dòng công đã có đủ In/Out. */
    public function analyseLateEarly(
        array &$w,
        array $shift,
        array $grade,
        array $dailyLeaves,
        array $pregnancies,
        array $times
    ): void {
        if (
            empty($w['in_time']) || empty($w['out_time']) || ($w['workday_type'] ?? '') !== 'Workday'
            || !in_array(($grade['tracking_method_type'] ?? null), [null, '', 'InOut'], true)
        ) {
            return;
        }
        $start = $times['shift_start'];
        $end = $times['shift_end'];
        $breakStart = $times['break_start'];
        $breakEnd = $times['break_end'];
        $lateStart = $start;
        $earlyEnd = $end;
        $earlyFirst = $breakStart;
        $hasFull = $this->hasFullLeave($dailyLeaves);
        if ($this->hasDuration($dailyLeaves, 'Full')) {
            $lateStart = $end;
            $earlyEnd = $start;
        } else {
            if ($this->hasDuration($dailyLeaves, 'FirstHalfShift')) {
                $lateStart = $breakEnd > $start && $breakEnd < $end
                    ? $breakEnd : (new DateTimeImmutable($start))->modify('+' . (int)round((float)($shift['work_hours'] ?? 8) * 1800) . ' seconds')->format('Y-m-d H:i:s');
            }
            if ($this->hasDuration($dailyLeaves, 'LastHalfShift')) {
                $earlyEnd = $breakStart > $start && $breakStart < $end
                    ? $breakStart : (new DateTimeImmutable($start))->modify('+' . (int)round((float)($shift['work_hours'] ?? 8) * 1800) . ' seconds')->format('Y-m-d H:i:s');
            }
        }
        $date = substr($w['work_date'], 0, 10);
        $pregnancy = $this->onDate($pregnancies, $date, 'date_start', 'date_end')[0] ?? null;
        if (!$hasFull && $pregnancy !== null) {
            $p = $pregnancy['early_type'] ?? null;
            if ($p === 'ShiftLateEarly' || !empty($shift['pregnancy_priority'])) {
                $p = $shift['pregnancy_type'] ?? null;
            }
            if ($p === 'Late') {
                $lateStart = (new DateTimeImmutable($lateStart))->modify('+1 hour')->format('Y-m-d H:i:s');
            } elseif ($p === 'Early') {
                $earlyFirst = (new DateTimeImmutable($earlyFirst))->modify('-1 hour')->format('Y-m-d H:i:s');
                $earlyEnd = (new DateTimeImmutable($earlyEnd))->modify('-1 hour')->format('Y-m-d H:i:s');
            }
            $w['pregnancy_hours'] = 1;
        }
        $in = min($w['in_time'], $earlyEnd);
        $out = max($w['out_time'], $lateStart);
        $late = $this->hours($lateStart, $in) * 60
            - $this->overlap(max($breakStart, $lateStart), $in, $breakStart, $breakEnd) / 60;
        $earlyFirstMin = $this->hours($out, $earlyFirst) * 60;
        $early = $this->hours($out, $earlyEnd) * 60
            - $this->overlap($out, min($earlyEnd, $breakEnd), $breakStart, $breakEnd) / 60;
        foreach ($dailyLeaves as $leave) {
            if (($leave['duration_type'] ?? null) !== 'MiddleShift' || empty($leave['date_start']) || empty($leave['date_end'])) {
                continue;
            }
            $leaveStart = (string)$leave['date_start'];
            $leaveEnd = (string)$leave['date_end'];
            if ($leaveStart < $start) {
                $leaveStart = (new DateTimeImmutable($leaveStart))->modify('+1 day')->format('Y-m-d H:i:s');
            }
            if ($leaveEnd < $leaveStart) {
                $leaveEnd = (new DateTimeImmutable($leaveEnd))->modify('+1 day')->format('Y-m-d H:i:s');
            }
            $late -= $this->overlap($lateStart, $in, $leaveStart, $leaveEnd) / 60;
            $earlyFirstMin -= $this->overlap($out, $earlyFirst, $leaveStart, $leaveEnd) / 60;
            $early -= $this->overlap($out, $earlyEnd, $leaveStart, $leaveEnd) / 60;
        }
        $w['late_min'] = $late > 0 ? $late : null;
        $w['early_min'] = $early > 0 ? $early : null;
        $w['late_min_round'] = $this->roundMinutes($w['late_min'], 'LateMin', (string)($grade['late_min_formular'] ?? ''));
        $w['early_min_round'] = $this->roundMinutes($w['early_min'], 'EarlyMin', (string)($grade['early_min_formular'] ?? ''));
        $firstRounded = max(0, $earlyFirstMin);
        if (!empty($grade['early_min_formular'])) {
            $firstRounded = $this->roundMinutes($firstRounded, 'EarlyMin', (string)$grade['early_min_formular']);
        }
        if (
            !empty($shift['first_half_as_full']) && (float)$w['late_min_round'] <= 0 && $firstRounded <= 0
            && !$this->hasDuration($dailyLeaves, 'Full') && !$this->hasDuration($dailyLeaves, 'FirstHalfShift')
        ) {
            // Full công nếu nửa ca đầu không nghỉ MiddleShift.
            $hasMiddleFirst = false;
            foreach ($dailyLeaves as $leave) {
                if (($leave['duration_type'] ?? '') === 'MiddleShift'
                    && !empty($leave['date_start']) && !empty($leave['date_end'])
                    && $this->overlap($leave['date_start'], $leave['date_end'], $start, $breakStart) > 0
                ) {
                    $hasMiddleFirst = true;
                }
            }
            if (!$hasMiddleFirst) {
                $w['late_min_round'] = 0;
                $w['early_min_round'] = 0;
            }
        }
    }

    /** Port AnalyseOvertime: phân loại giờ làm chạm ngày nghỉ/lễ từ In/Out đã làm tròn. */
    public function analyseOvertime(
        array &$w,
        array $times,
        array $rosters,
        array $histories,
        array $orgRosters,
        array $holidayDates
    ): void {
        if (($w['workday_type'] ?? '') !== 'Workday' || empty($w['in_time']) || empty($w['out_time'])) {
            return;
        }
        $in = $w['in_time'];
        $out = $w['out_time'];
        if (!empty($w['late_min']) && (float)$w['late_min'] !== (float)($w['late_min_round'] ?? 0)) {
            $in = (new DateTimeImmutable($in))
                ->modify('-' . (int)round(((float)$w['late_min'] - (float)($w['late_min_round'] ?? 0)) * 60) . ' seconds')
                ->format('Y-m-d H:i:s');
        }
        if (!empty($w['early_min']) && (float)$w['early_min'] !== (float)($w['early_min_round'] ?? 0)) {
            $out = (new DateTimeImmutable($out))
                ->modify('+' . (int)round(((float)$w['early_min'] - (float)($w['early_min_round'] ?? 0)) * 60) . ' seconds')
                ->format('Y-m-d H:i:s');
        }
        foreach (['holiday_hours', 'holiday_night_hours', 'weekend_hours', 'weekend_night_hours'] as $key) {
            $w[$key] = 0;
        }
        foreach ([[$times['shift_start'], $times['break_start']], [$times['break_end'], $times['shift_end']]] as [$s, $e]) {
            $a = max($s, $in);
            $b = min($e, $out);
            if ($a >= $b) {
                continue;
            }
            for (
                $day = substr($a, 0, 10);
                $day <= substr($b, 0, 10);
                $day = (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d')
            ) {
                $start = max($a, $day . ' 00:00:00');
                $end = min($b, (new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d 00:00:00'));
                $hours = $this->hours($start, $end);
                $nightHours = $this->overlap($start, $end, $times['night_start'], $times['night_end']) / 3600;
                $hours -= $nightHours;
                if (isset($holidayDates[$day])) {
                    $w['holiday_hours'] += $hours;
                    $w['holiday_night_hours'] += $nightHours;
                } elseif (
                    $day !== substr((string)$w['work_date'], 0, 10)
                    && $this->roster->getShifts($day, $rosters, $histories, $orgRosters) === []
                ) {
                    $w['weekend_hours'] += $hours;
                    $w['weekend_night_hours'] += $nightHours;
                }
            }
        }
    }

    public function roundMinutes(?float $minutes, string $variable, string $formula): ?float
    {
        if ($minutes === null) {
            return null;
        }
        if (trim($formula) === '') {
            return $minutes;
        }
        // RedExpress.Round() có thể hỗ trợ biểu thức mở rộng; không eval() PHP.
        return $this->formula->evaluate($formula, [$variable => $minutes]);
    }

    public function getFirstLast(array $logs, string $minTime, string $maxTime, array $times): array
    {
        $candidates = array_values(array_filter(
            $logs,
            static fn(array $r): bool =>
            !empty($r['time_log']) && (string)$r['time_log'] >= $minTime && (string)$r['time_log'] <= $maxTime
        ));
        usort($candidates, static fn(array $a, array $b): int => strcmp((string)$a['time_log'], (string)$b['time_log']));
        if ($candidates === []) {
            return [null, null];
        }
        if (count($candidates) === 1) {
            $one = $candidates[0];
            $mid = (new DateTimeImmutable($times['shift_start']))->modify('+'
                . intdiv(strtotime($times['shift_end']) - strtotime($times['shift_start']), 2)
                . ' seconds')->format('Y-m-d H:i:s');
            return ((string)$one['time_log'] >= $mid || ($one['log_type'] ?? '') === 'Out')
                ? [null, (string)$one['time_log']]
                : [(string)$one['time_log'], null];
        }
        return [(string)$candidates[0]['time_log'], (string)$candidates[count($candidates) - 1]['time_log']];
    }

    private function dataType(array $w, bool $exception): ?string
    {
        if ($exception) {
            return $w['in_time'] !== null && $w['out_time'] !== null ? 'Extraordinary' : 'Valid';
        }
        if ($w['in_time'] === null && $w['out_time'] === null) {
            return ($w['workday_type'] ?? '') === 'Workday' ? 'MissInOut' : null;
        }
        if ($w['in_time'] === null) {
            return 'MissIn';
        }
        if ($w['out_time'] === null) {
            return 'MissOut';
        }
        return 'Valid';
    }

    public function baseWorkday(array $employee, string $day, ?int $shiftId, string $type): array
    {
        return [
            'employee_id' => (int)$employee['id'],
            'work_date' => $day . ' 00:00:00',
            'shift_id' => $shiftId,
            'status' => 'Machine',
            'workday_type' => $type,
            'in_time' => null,
            'out_time' => null,
            'late_min' => null,
            'late_min_round' => null,
            'early_min' => null,
            'early_min_round' => null,
            'pregnancy_hours' => null,
            'weekend_hours' => null,
            'weekend_night_hours' => null,
            'holiday_hours' => null,
            'holiday_night_hours' => null,
            'work_hours' => null,
            'leave_type_id' => null,
            'is_deleted' => 0,
        ];
    }

    public function notEmployed(array $employee, string $day): bool
    {
        return (!empty($employee['date_quit']) && substr((string)$employee['date_quit'], 0, 10) <= $day)
            || (!empty($employee['date_employment']) && substr((string)$employee['date_employment'], 0, 10) > $day);
    }

    public function onDate(array $rows, string $day, string $start, string $end): array
    {
        return array_values(array_filter(
            $rows,
            static fn(array $r): bool =>
            !empty($r[$start]) && substr((string)$r[$start], 0, 10) <= $day
                && !empty($r[$end]) && substr((string)$r[$end], 0, 10) >= $day
        ));
    }

    private function hasMaternity(array $rows, string $day): bool
    {
        foreach ($rows as $r) {
            if (empty($r['date_start']) || substr((string)$r['date_start'], 0, 10) > $day) {
                continue;
            }
            if ((!empty($r['date_end_real']) && substr((string)$r['date_end_real'], 0, 10) >= $day)
                || (!empty($r['date_end']) && substr((string)$r['date_end'], 0, 10) >= $day)
            ) {
                return true;
            }
        }
        return false;
    }

    private function hasFullLeave(array $rows): bool
    {
        return $this->hasDuration($rows, 'Full') || ($this->hasDuration($rows, 'FirstHalfShift')
            && $this->hasDuration($rows, 'LastHalfShift'));
    }

    private function hasDuration(array $rows, string $type): bool
    {
        foreach ($rows as $r) {
            if (($r['duration_type'] ?? '') === $type) {
                return true;
            }
        }
        return false;
    }

    public function overlap(string $a, string $b, string $c, string $d): int
    {
        return max(0, min(strtotime($b), strtotime($d)) - max(strtotime($a), strtotime($c)));
    }

    private function hours(string $a, string $b): float
    {
        return (strtotime($b) - strtotime($a)) / 3600;
    }
}
