<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * Port phần nghiệp vụ NẰM TRỰC TIẾP trong D06_AttendanceService.CalculateAttendance C#.
 * Tất cả dữ liệu đầu vào đều là array PHẲNG (không truy vấn DB tại đây).
 *
 * CÁC PHỤ THUỘC NGOÀI CẦN PHẢI ĐƯỢC GIẢI QUYẾT TRƯỚC KHI CHẠY:
 * - GetAvailableGrades: caller truyền đúng att grade theo kỳ.
 * - D06_WorkdayService.AnalyseLateEarly: caller truyền phút đã phân tích.
 * - D06_RosterService.GetShiftTimes: caller truyền resolved_shift_times cho ca cần dùng.
 * - Công thức công chuẩn, giờ đêm và công ngày dùng bộ phân tích số an toàn.
 * - NoInOut mà chưa có Workday: BÁO LỖI (chưa có GetShifts).
 *
 * Không tự suy đoán các phụ thuộc trên. Không ghi database trong class này.
 */
final class AttendanceLegacyEngine
{
    /**
     * @param array<string,mixed> $input
     *  employee: [id, date_employment, date_quit], grade_type: att_grade_types record,
     *  shifts: map shift_id => shift row, workdays: array of workday rows,
     *  leaves/overtimes/maternities/business_trips/holidays/leave_types,
     *  period: ['attendance_from','attendance_to','leave_from','leave_to','overtime_from','overtime_to'],
     *  work_history_id: nullable int.
     * @return array{header:array<string,mixed>,items:array<int,array<string,mixed>>,paid_base_by_date:array}
     */
    public function calculateEmployee(array $input): array
    {
        $employee = $input['employee'];
        $grade = $input['grade_type'];
        $period = $input['period'];
        $workdays = $input['workdays'] ?? [];

        if ($workdays === []) {
            $reason = ($grade['tracking_method_type'] ?? null) === 'NoInOut'
                ? 'Cần port GetShifts/GetShiftTimes/AnalyseLateEarly để tạo Workday cho NoInOut.'
                : 'Nhân viên không có Workday; C# không tạo bảng công.';
            throw new RuntimeException($reason);
        }

        $month = self::date($input['attendance_month'])->format('Y-m-01 00:00:00');
        $method = (string)($grade['method_count_type'] ?? '');

        if (!in_array($method, ['Addition', 'Subtraction'], true)) {
            throw new RuntimeException('MethodCountType chưa biết: ' . $method);
        }

        $dailyFormula = AttendanceDailyFormula::enabled($grade)
            ? new AttendanceDailyFormula($grade[AttendanceFormulaRegistry::DAILY], $workdays, $input['duty_days'] ?? [])
            : null;
        $holidayDates = [];
        foreach ($input['holidays'] ?? [] as $holiday) {
            $hDate = self::date($holiday['holiday_date']);
            if ($hDate->format('H:i:s') === '00:00:00') {
                $holidayDates[$hDate->format('Y-m-d')] = true;
            }
        }

        $leaveTypes = $input['leave_types'] ?? [];
        $shifts = $input['shifts'] ?? [];
        $leaves = $input['leaves'] ?? [];
        $overtimes = $input['overtimes'] ?? [];
        $maternities = $input['maternities'] ?? [];
        $trips = $input['business_trips'] ?? [];
        $header = [
            'employee_id' => (int)$employee['id'],
            'attendance_month' => $month,
            'work_history_id' => $input['work_history_id'] ?? null,
        ];
        $items = [];
        $paidWorkDayRemain = null;
        $stdWorkDay = null;

        usort($workdays, static function (array $a, array $b): int {
            $first = self::date($a['work_date'])->getTimestamp() <=> self::date($b['work_date'])->getTimestamp();
            return $first !== 0 ? $first : ((int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0));
        });

        $allocatedOvertimes = [];
        $paidLeaveCredit = new AttendancePaidLeaveCredit();
        $workingDays = [];
        foreach ($workdays as $workday) {
            $date = self::date($workday['work_date'])->format('Y-m-d');
            $type = (string)($workday['workday_type'] ?? '');
            $shiftId = (int)($workday['shift_id'] ?? 0);
            $shift = $shifts[$shiftId] ?? null;
            $shiftHours = $shift === null ? 8.0 : self::number($shift['work_hours'] ?? null);
            $paidHours = $shift === null ? 8.0 : ($shift['paid_hours'] === null
                ? $shiftHours : self::number($shift['paid_hours']));

            if ($shiftHours <= 0 || $paidHours <= 0) {
                throw new RuntimeException('Số giờ ca <= 0 tại ' . $date);
            }

            $item = [
                'attendance_date' => self::date($workday['work_date'])->format('Y-m-d H:i:s'),
                'workday_type' => $type,
                'first_time_in' => self::formatOrNull($workday['in_time'] ?? null),
                'last_time_out' => self::formatOrNull($workday['out_time'] ?? null),
                'shift_id' => $shiftId > 0 ? $shiftId : null,
                'early_min' => $workday['early_min'] ?? null,
                'early_min_round' => $workday['early_min_round'] ?? null,
                'late_min' => $workday['late_min'] ?? null,
                'late_min_round' => $workday['late_min_round'] ?? null,
                'pregnancy_hours' => $workday['pregnancy_hours'] ?? null,
                'holiday_night_hours' => $workday['holiday_night_hours'] ?? null,
                'weekend_night_hours' => $workday['weekend_night_hours'] ?? null,
                'holiday_hours' => $workday['holiday_hours'] ?? null,
                'weekend_hours' => $workday['weekend_hours'] ?? null,
                'is_holiday' => $type === 'Holiday' ? 1 : null,
            ];

            // Nguồn C# dùng GetShiftTimes() trả các DateTime đã gắn với ngày làm việc.
            // Caller phải truyền kết quả chính xác nếu cần tính break/night.
            $resolved = $workday['resolved_shift_times'] ?? null;
            if ($shift !== null && $resolved !== null) {
                if (($resolved['break_start'] ?? null) !== ($resolved['break_end'] ?? null)) {
                    $item['break_time_start'] = self::formatOrNull($resolved['break_start']);
                    $item['break_time_end'] = self::formatOrNull($resolved['break_end']);
                }
                $nightStart = $resolved['night_start'] ?? null;
                $nightEnd = $resolved['night_end'] ?? null;
                if ($nightStart !== null && $nightEnd !== null && $nightStart !== $nightEnd) {
                    $this->calculateNightHours($item, $resolved, $workday, $workdays, $holidayDates, $grade);
                }
            } elseif ($shift !== null) {
                // Không được tự tính ca qua đêm hoặc giờ nghỉ dựa trên DATETIME chưa resolve.
                if (($shift['night_shift_start'] ?? null) !== null || ($shift['night_shift_end'] ?? null) !== null) {
                    throw new RuntimeException('Thiếu GetShiftTimes cho ca có giờ đêm: ' . $shiftId);
                }
                if (
                    $this->hasMiddleLeave($leaves, $date)
                    && ($shift['break_time_start'] ?? null) !== null
                    && ($shift['break_time_end'] ?? null) !== null
                ) {
                    throw new RuntimeException('Thiếu GetShiftTimes để trừ giờ nghỉ giữa ca tại ' . $date);
                }
            }

            $item['late_early_count'] = (self::number($item['late_min_round']) > 0 ? 1 : 0)
                + (self::number($item['early_min_round']) > 0 ? 1 : 0);

            $dailyLeaves = array_values(array_filter($leaves, static fn(array $r): bool =>
            self::dateOnly($r['date_start']) <= $date && self::dateOnly($r['date_end']) >= $date));
            usort($dailyLeaves, static fn(array $a, array $b): int =>
            strcmp(self::formatOrNull($a['date_start']) ?? '', self::formatOrNull($b['date_start']) ?? ''));

            $hasMaternity = $this->hasRange($maternities, $date, 'date_start', 'date_end', 'date_end_real');
            $hasTrip = $this->hasRange($trips, $date, 'date_start_actual', 'date_end_actual');
            $hasFull = $this->hasFullLeave($dailyLeaves);
            $removeHoliday = array_values(array_filter($dailyLeaves, static function (array $r) use ($leaveTypes): bool {
                $l = $leaveTypes[(int)($r['leave_type_id'] ?? 0)] ?? null;
                return $l !== null && (int)($l['remove_holiday'] ?? 0) === 1;
            }));
            $hasRemoveHoliday = $this->hasFullLeave($removeHoliday);

            // Auto LeaveDay: GIỮ thứ tự ghi đè như C# (missing => trip => holiday => maternity).
            $autoLeaveId = null;
            if (($item['first_time_in'] === null || $item['last_time_out'] === null)
                && $type === 'Workday' && !$hasMaternity && !$hasFull && !$hasTrip
            ) {
                $autoLeaveId = $grade['miss_in_out_leave_id'] ?? null;
            }
            if (
                $hasTrip && $type !== 'Holiday' && !$hasMaternity && !$hasFull
                && !empty($grade['business_leave_id'])
            ) {
                $autoLeaveId = $grade['business_leave_id'];
                $dailyLeaves = [];
            }
            if (
                $type === 'Holiday' && !$hasMaternity && !$hasRemoveHoliday
                && !empty($grade['holiday_leave_id'])
            ) {
                $autoLeaveId = $grade['holiday_leave_id'];
                $dailyLeaves = [];
            }
            if ($hasMaternity && !$hasFull && !empty($grade['pregnant_leave_id'])) {
                $autoLeaveId = $grade['pregnant_leave_id'];
                $dailyLeaves = [];
            }
            if (!empty($autoLeaveId)) {
                $duration = 'Full';
                if (!$this->hasDuration($dailyLeaves, 'Full')) {
                    if (
                        !$this->hasDuration($dailyLeaves, 'FirstHalfShift')
                        && $this->hasDuration($dailyLeaves, 'LastHalfShift')
                    ) {
                        $duration = 'FirstHalfShift';
                    } elseif (
                        $this->hasDuration($dailyLeaves, 'FirstHalfShift')
                        && !$this->hasDuration($dailyLeaves, 'LastHalfShift')
                    ) {
                        $duration = 'LastHalfShift';
                    }
                }
                $dailyLeaves[] = [
                    'date_start' => $date . ' 00:00:00',
                    'date_end' => $date . ' 00:00:00',
                    'duration_type' => $duration,
                    'leave_type_id' => (int)$autoLeaveId,
                ];
            }

            if ($type === 'Workday' || $type === 'Holiday') {
                foreach ($dailyLeaves as $leave) {
                    $leaveHours = match ((string)($leave['duration_type'] ?? '')) {
                        'Full' => $shiftHours,
                        'FirstHalfShift', 'LastHalfShift' => $shiftHours / 2,
                        'MiddleShift' => $this->middleLeaveHours($leave, $item),
                        default => 0.0,
                    };
                    if ($leaveHours <= 0) {
                        continue;
                    }
                    $this->addBucket(
                        $item,
                        'leave_type_id',
                        'leave_hours',
                        3,
                        (int)($leave['leave_type_id'] ?? 0),
                        $leaveHours
                    );
                    $this->addBucket(
                        $header,
                        'leave_type_id',
                        'leave_hours',
                        6,
                        (int)($leave['leave_type_id'] ?? 0),
                        $leaveHours
                    );
                    $leaveType = $leaveTypes[(int)($leave['leave_type_id'] ?? 0)] ?? null;
                    $companyRate = self::number($leaveType['company_rate'] ?? null);
                    $name = $companyRate > 0 ? 'paid_leave_hours' : 'un_paid_leave_hours';
                    if ($method === 'Addition' && $companyRate > 0) {
                        $paidLeaveCredit->add(
                            $date,
                            $leave,
                            $leaveHours,
                            $shiftHours,
                            $companyRate,
                            $resolved,
                            $item['first_time_in'],
                        );
                    }
                    $item[$name] = self::number($item[$name] ?? null) + $leaveHours;
                }
            }

            // C# chỉ lấy OT có WorkDate == Workday.WorkDate và đơn đã Approved.
            foreach ($overtimes as $index => $ot) {
                // Một đơn chỉ phân bổ cho dòng ngày công khớp đầu tiên, kể cả khi có nhiều ca cùng mốc.
                if (isset($allocatedOvertimes[$index])) {
                    continue;
                }
                if (self::formatOrNull($ot['work_date'] ?? null) !== self::formatOrNull($workday['work_date'])) {
                    continue;
                }
                $approved = self::number($ot['approved_hours'] ?? null);
                if ($approved <= 0) {
                    continue;
                }
                $allocatedOvertimes[$index] = true;
                $running = 0.0;
                for ($i = 1; $i <= 4; $i++) {
                    $requested = self::number($ot['register_hours' . $i] ?? null);
                    $hours = min($requested, max(0, $approved - $running));
                    $running += $hours;
                    if ($hours > 0) {
                        $id = (int)($ot['overtime_type_id' . $i] ?? 0);
                        $this->addBucket($item, 'overtime_type_id', 'overtime_hours', 4, $id, $hours);
                        $this->addBucket($header, 'overtime_type_id', 'overtime_hours', 8, $id, $hours);
                    }
                }
            }

            $lateHours = self::number($item['late_min_round']) / 60;
            $earlyHours = self::number($item['early_min_round']) / 60;
            $paidLeaveHours = self::number($item['paid_leave_hours'] ?? null);
            $unpaidLeaveHours = self::number($item['un_paid_leave_hours'] ?? null);
            $weekendHours = self::number($item['weekend_hours']);
            $weekendNightHours = self::number($item['weekend_night_hours']);
            $holidayHours = self::number($item['holiday_hours']);
            $holidayNightHours = self::number($item['holiday_night_hours']);

            if ($type === 'Workday') {
                if ($item['first_time_in'] !== null && $item['last_time_out'] !== null) {
                    $item['work_hours'] = $shiftHours - $lateHours - $earlyHours
                        - $unpaidLeaveHours - $paidLeaveHours
                        - $weekendHours - $weekendNightHours - $holidayHours - $holidayNightHours;
                }
                // GIỮ nguyên C#: WorkPaidHours luôn tính ở Workday, kể cả thiếu IN/OUT.
                $item['work_paid_hours'] = $paidHours - $lateHours - $earlyHours
                    - $unpaidLeaveHours - $paidLeaveHours
                    - $weekendHours - $weekendNightHours - $holidayHours - $holidayNightHours;
            } elseif ($type === 'Holiday') {
                $item['work_hours'] = self::number($item['night_shift_hours'] ?? null);
                $item['work_paid_hours'] = self::number($item['night_shift_hours'] ?? null);
            }

            foreach (['work_hours', 'work_paid_hours', 'night_shift_hours'] as $field) {
                if (isset($item[$field])) {
                    $item[$field] = max(0, self::number($item[$field]));
                }
            }

            foreach (
                [
                    'night_shift_hours',
                    'un_paid_leave_hours',
                    'paid_leave_hours',
                    'holiday_night_hours',
                    'weekend_night_hours',
                    'holiday_hours',
                    'weekend_hours'
                ] as $field
            ) {
                $header[$field] = self::number($header[$field] ?? null) + self::number($item[$field] ?? null);
            }
            $header['late_hours'] = self::number($header['late_hours'] ?? null) + $lateHours;
            $header['early_hours'] = self::number($header['early_hours'] ?? null) + $earlyHours;
            $header['late_early_count'] = (int)($header['late_early_count'] ?? 0) + $item['late_early_count'];
            $worked = self::number($item['work_hours'] ?? null) + $weekendHours + $weekendNightHours
                + $holidayHours + $holidayNightHours;
            $header['real_work_day'] = self::number($header['real_work_day'] ?? null) + ($worked > 0 ? 1 : 0);

            // Tính StdWorkDay một lần khi có dòng công, đúng nơi C# gọi RedCalcEngine.
            if ($stdWorkDay === null && trim((string)($grade['std_work_day'] ?? '')) !== '') {
                $stdWorkDay = $this->calculateStandardDays(
                    (string)$grade['std_work_day'],
                    $period['attendance_from'],
                    $period['attendance_to'],
                    $holidayDates,
                    $input['holidays'] ?? []
                );
                $header['std_work_day'] = $stdWorkDay;
                $paidWorkDayRemain = $stdWorkDay;
            }

            if ($method === 'Addition') {
                $dailyFormula?->apply(
                    $item,
                    $date,
                    $shift,
                    $shiftHours,
                    $paidHours,
                    $dailyLeaves !== [] || $hasTrip || $hasMaternity || isset($holidayDates[$date]),
                );
                $credit = $item[AttendanceFormulaRegistry::RESULT]
                    ?? self::number($item['work_paid_hours'] ?? null) / $paidHours;
                // On unequal shifts, the leave fraction must reduce the working portion on the same basis.
                if ($type === 'Workday' && $paidLeaveHours > 0 && $paidHours !== $shiftHours) {
                    $otherHours = $lateHours + $earlyHours + $unpaidLeaveHours
                        + $weekendHours + $weekendNightHours + $holidayHours + $holidayNightHours;
                    $credit = max(0.0, 1 - $paidLeaveHours / $shiftHours - $otherHours / $paidHours);
                }
                $workingDays[$date] = ($workingDays[$date] ?? 0.0) + $credit;
                $header['paid_work_day'] = self::number($header['paid_work_day'] ?? null) + $credit;
            } else {
                // C# GetDouble() trên nullable => 0; không thay bằng phương pháp khác.
                $paidWorkDayRemain = ($paidWorkDayRemain ?? 0)
                    - $unpaidLeaveHours / $shiftHours;
                $header['paid_work_day'] = $paidWorkDayRemain;
            }

            $items[] = $item;
        }

        // Only dates with paid leave need a new base for Duty. Never persist this intermediate map.
        $paidBase = [];
        foreach ($paidLeaveCredit->daysByDate() as $date => $leaveDays) {
            $header['paid_work_day'] += $leaveDays;
            $paidBase[$date] = $workingDays[$date] + $leaveDays;
        }

        return [
            'header' => $header,
            'items' => $items,
            'paid_base_by_date' => $paidBase,
        ];
    }

    /** Port SetOvertimeType/LeaveType theo thứ tự slot của C#. */
    private function addBucket(
        array &$target,
        string $idPrefix,
        string $hoursPrefix,
        int $slots,
        int $typeId,
        float $hours
    ): void {
        if ($hours <= 0) {
            return;
        }
        if ($typeId <= 0) {
            throw new RuntimeException('Số giờ > 0 nhưng ID loại công/nghỉ trống.');
        }
        for ($i = 1; $i <= $slots; $i++) {
            $key = $idPrefix . $i;
            if (empty($target[$key]) || (int)$target[$key] === $typeId) {
                $target[$key] = $typeId;
                $name = $hoursPrefix . $i;
                $target[$name] = self::number($target[$name] ?? null) + $hours;
                return;
            }
        }
        // C# silently bỏ nhóm thứ N+1; báo lỗi để tránh mất giờ không nhận biết.
        throw new RuntimeException("Vượt giới hạn {$slots} nhóm {$idPrefix} trong bảng công.");
    }

    private function hasRange(
        array $rows,
        string $date,
        string $start,
        string $end,
        ?string $alternativeEnd = null
    ): bool {
        foreach ($rows as $row) {
            if (empty($row[$start]) || self::dateOnly($row[$start]) > $date) {
                continue;
            }
            if ($alternativeEnd !== null) {
                // Logic C#: (DateEndReal >= day || DateEnd >= day), không chọn ưu tiên.
                if ((!empty($row[$alternativeEnd]) && self::dateOnly($row[$alternativeEnd]) >= $date)
                    || (!empty($row[$end]) && self::dateOnly($row[$end]) >= $date)
                ) {
                    return true;
                }
            } elseif (!empty($row[$end]) && self::dateOnly($row[$end]) >= $date) {
                return true;
            }
        }
        return false;
    }

    private function hasFullLeave(array $leaves): bool
    {
        return $this->hasDuration($leaves, 'Full')
            || ($this->hasDuration($leaves, 'FirstHalfShift')
                && $this->hasDuration($leaves, 'LastHalfShift'));
    }

    private function hasDuration(array $leaves, string $duration): bool
    {
        foreach ($leaves as $leave) {
            if (($leave['duration_type'] ?? '') === $duration) {
                return true;
            }
        }
        return false;
    }

    private function hasMiddleLeave(array $leaves, string $date): bool
    {
        foreach ($leaves as $leave) {
            if (($leave['duration_type'] ?? '') === 'MiddleShift'
                && self::dateOnly($leave['date_start']) <= $date
                && self::dateOnly($leave['date_end']) >= $date
            ) {
                return true;
            }
        }
        return false;
    }

    private function middleLeaveHours(array $leave, array $item): float
    {
        $start = self::date($leave['date_start']);
        $end = self::date($leave['date_end']);
        $hours = ($end->getTimestamp() - $start->getTimestamp()) / 3600;
        if (!empty($item['break_time_start']) && !empty($item['break_time_end'])) {
            $hours -= $this->overlapSeconds(
                $start,
                $end,
                self::date($item['break_time_start']),
                self::date($item['break_time_end'])
            ) / 3600;
        }
        return $hours;
    }

    private function calculateNightHours(
        array &$item,
        array $resolved,
        array $workday,
        array $workdays,
        array $holidayDates,
        array $grade
    ): void {
        if (empty($item['first_time_in']) || empty($item['last_time_out'])) {
            return;
        }
        $in = self::date($item['first_time_in']);
        $out = self::date($item['last_time_out']);
        $shiftStart = self::date($resolved['shift_start']);
        $shiftEnd = self::date($resolved['shift_end']);
        $breakStart = self::date($resolved['break_start'] ?? $resolved['shift_start']);
        $breakEnd = self::date($resolved['break_end'] ?? $resolved['shift_start']);
        $nightStart = self::date($resolved['night_start']);
        $nightEnd = self::date($resolved['night_end']);
        $nightSeconds = 0.0;
        $intervals = [[$shiftStart, $breakStart], [$breakEnd, $shiftEnd]];
        $roundFormula = trim((string)($grade['night_shift_formular'] ?? ''));
        $formula = new AttendanceLegacyFormula();
        if (($workday['workday_type'] ?? '') === 'Workday') {
            foreach ($intervals as [$start, $end]) {
                $overlapFrom = max($start->getTimestamp(), $nightStart->getTimestamp());
                $overlapTo = min($end->getTimestamp(), $nightEnd->getTimestamp());
                $seconds = $overlapFrom < $overlapTo
                    ? max(0, min($out->getTimestamp(), $overlapTo) - max($in->getTimestamp(), $overlapFrom)) : 0;
                $minutes = $seconds / 60;
                if ($roundFormula !== '') {
                    $minutes = $formula->evaluate($roundFormula, ['NightShiftMin' => $minutes]);
                }
                $nightSeconds += $minutes * 60;
            }
        } else {
            // D06_AttendanceService.cs Weekend/Holiday: duyệt ngày của khoảng nằm trong shift.
            $workFrom = max($in->getTimestamp(), $shiftStart->getTimestamp());
            $workTo = min($out->getTimestamp(), $shiftEnd->getTimestamp());
            for (
                $date = (new DateTimeImmutable('@' . $workFrom))->setTimezone($shiftStart->getTimezone())->setTime(0, 0);
                $date->getTimestamp() <= $workTo;
                $date = $date->modify('+1 day')
            ) {
                $ymd = $date->format('Y-m-d');
                if (isset($holidayDates[$ymd])) {
                    continue;
                }
                $current = null;
                foreach ($workdays as $wd) {
                    if (self::dateOnly($wd['work_date']) === $ymd) {
                        $current = $wd;
                        break;
                    }
                }
                if (($current['workday_type'] ?? null) !== 'Workday') {
                    continue;
                }
                $dayStart = $date->getTimestamp();
                $dayEnd = $date->modify('+1 day')->getTimestamp();
                $a = max($workFrom, $dayStart);
                $b = min($workTo, $dayEnd);
                if ($a >= $b) {
                    continue;
                }
                foreach ($intervals as [$shiftA, $shiftB]) {
                    $segA = max($shiftA->getTimestamp(), $nightStart->getTimestamp());
                    $segB = min($shiftB->getTimestamp(), $nightEnd->getTimestamp());
                    if ($segA < $segB) {
                        $nightSeconds += max(0, min($b, $segB) - max($a, $segA));
                    }
                }
            }
            if ($roundFormula !== '') {
                $nightSeconds = $formula->evaluate(
                    $roundFormula,
                    ['NightShiftMin' => $nightSeconds / 60]
                ) * 60;
            }
        }
        $item['night_shift_hours'] = $nightSeconds / 3600
            - self::number($item['weekend_night_hours'] ?? null)
            - self::number($item['holiday_night_hours'] ?? null);
    }

    private function overlapSeconds(
        DateTimeImmutable $a,
        DateTimeImmutable $b,
        DateTimeImmutable $c,
        DateTimeImmutable $d
    ): int {
        return max(0, min($b->getTimestamp(), $d->getTimestamp())
            - max($a->getTimestamp(), $c->getTimestamp()));
    }

    private function calculateStandardDays(
        string $formula,
        string $from,
        string $to,
        array $holidayDates,
        array $holidayRows
    ): float {
        $start = self::date($from);
        $end = self::date($to);
        $countDay = (int)$start->diff($end)->format('%a') + 1;
        $sun = 0;
        $sat = 0;
        $holiday = 0;
        foreach ($holidayRows as $row) {
            $dt = self::date($row['holiday_date']);
            if ($dt >= $start && $dt <= $end) {
                $holiday++;
            }
        }
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            $sun += (int)($date->format('N') === '7');
            $sat += (int)($date->format('N') === '6');
        }

        return (new AttendanceLegacyFormula())->evaluate($formula, [
            'CountDay' => $countDay,
            'CountHoliday' => $holiday,
            'CountSat' => $sat,
            'CountSun' => $sun,
        ]);
    }

    public static function date(string|DateTimeInterface $input): DateTimeImmutable
    {
        return $input instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($input)
            : new DateTimeImmutable($input);
    }

    public static function dateOnly(string|DateTimeInterface $input): string
    {
        return self::date($input)->format('Y-m-d');
    }

    public static function formatOrNull(string|DateTimeInterface|null $input): ?string
    {
        return $input === null || $input === '' ? null : self::date($input)->format('Y-m-d H:i:s');
    }

    private static function number(mixed $value): float
    {
        return $value === null ? 0.0 : (float)$value;
    }
}
