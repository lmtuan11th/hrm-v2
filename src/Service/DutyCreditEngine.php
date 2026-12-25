<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * Tính chênh lệch công trực và ra trực từ dữ liệu AttendanceEngine đã tính.
 * Thuần PHP, KHÔNG truy vấn/lưu database. Chỉ sử dụng nguồn đã duyệt.
 * Không sửa AttendanceItems/Workdays/RealWorkDay/OT/Leave.
 * Không phỏng đoán nửa ngày, công gốc hoặc quy tắc chưa được thiết lập.
 */
final class DutyCreditEngine
{
    private const EPSILON = 0.00001;

    /**
     * @param array<string,mixed> $input
     * @return array{adjustment_days:float,snapshots:array,checks:array}
     */
    public function calculate(array $input): array
    {
        $employeeId = (int)$input['employee_id'];
        $period = $input['period'];
        $start = $this->day($period['attendance_from']);
        $end = $this->day($period['attendance_to']);
        $items = $input['items'];
        $workdays = $input['workdays'];
        $restRows = $input['duty_rests'] ?? [];
        $duties = $this->index($input['employee_duties'] ?? []);
        $types = $this->index($input['duty_types'] ?? []);
        $policies = $this->index($input['duty_policies'] ?? []);
        $rules = $input['duty_credit_rules'] ?? [];
        $method = (string)($input['grade']['method_count_type'] ?? '');
        $seenDates = [];
        $snapshots = [];
        $checks = [];

        foreach ($restRows as $rest) {
            if ((int)($rest['employee_id'] ?? 0) !== $employeeId
                || ($rest['status'] ?? '') !== 'Approved'
                || (int)($rest['is_deleted'] ?? 0) === 1) {
                continue;
            }

            $date = $this->day($rest['rest_date']);
            if ($date < $start || $date > $end) {
                continue;
            }

            if (isset($seenDates[$date])) {
                throw new RuntimeException("Ngày {$date} có nhiều đăng ký ra trực đã duyệt.");
            }
            $seenDates[$date] = true;

            $duty = $duties[(int)($rest['employee_duty_id'] ?? 0)] ?? null;
            if ($duty === null || ($duty['status'] ?? '') !== 'Approved'
                || (int)($duty['is_deleted'] ?? 0) === 1
                || (int)$duty['employee_id'] !== $employeeId) {
                throw new RuntimeException("RT {$date}: lịch trực nguồn không tồn tại hoặc chưa duyệt.");
            }

            $expectedRestDate = (new DateTimeImmutable($this->day($duty['duty_date'])))
                ->modify('+1 day')->format('Y-m-d');
            if ($expectedRestDate !== $date) {
                throw new RuntimeException("RT {$date}: phải là ngày kế tiếp lịch trực đêm.");
            }

            $type = $types[(int)$duty['duty_type_id']] ?? null;
            if ($type === null || ((int)$type['period_mask'] & 4) === 0) {
                throw new RuntimeException("RT {$date}: loại trực nguồn không có phần trực đêm.");
            }

            $policyId = (int)$duty['duty_policy_id'];
            $policy = $policies[$policyId] ?? null;
            if ($policy === null || (int)($policy['is_deleted'] ?? 0) === 1
                || $this->day($policy['date_effective']) > $this->day($duty['duty_date'])) {
                throw new RuntimeException("RT {$date}: chính sách trực nguồn không hợp lệ.");
            }

            if (($input['grade']['tracking_method_type'] ?? '') === 'NoInOut') {
                throw new RuntimeException(
                    "RT {$date}: phương thức NoInOut không có log xác thực; cần xác nhận công thủ công."
                );
            }

            $dailyItems = $this->onDay($items, $date, 'attendance_date');
            $dailyWorkdays = $this->onDay($workdays, $date, 'work_date');
            if ($dailyItems === [] || $dailyWorkdays === []) {
                throw new RuntimeException("RT {$date}: thiếu chi tiết Workday/AttendanceItem của ngày ra trực.");
            }

            $this->assertNoConflict($input, $date, $dailyItems, $dailyWorkdays);
            $workedMask = $this->workedMask($dailyItems, $policy, $date);
            $restType = (int)$rest['rest_type'];
            $this->assertRestConsistency($restType, $workedMask, $date);
            $rule = $this->findRule($rules, $policyId, $restType, $workedMask, $date);

            $base = $this->baseDayCredit($input, $method, $dailyItems, $date);
            $target = round((float)$rule['target_paid_days'], 2);
            $delta = round($target - $base, 2);

            $snapshots[] = [
                'duty_rest_id' => (int)$rest['id'],
                'verification_snapshot' => json_encode([
                    'day_type' => $dailyWorkdays[0]['workday_type'] ?? null,
                    'policy_name' => $policy['policy_name'] ?? null,
                    'rest_type' => $restType,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'duty_credit_rule_id' => $rule['id'] ?? null,
                'employee_id' => $employeeId,
                'work_date' => $date,
                'duty_policy_id' => $policyId,
                'worked_mask' => $workedMask,
                'base_paid_days' => round($base, 2),
                'target_paid_days' => $target,
                'adjustment_paid_days' => $delta,
            ];
            $checks[] = "{$date}: công gốc " . round($base, 2)
                . ", công mục tiêu {$target}, điều chỉnh {$delta}";
        }

        // RT giữ nguyên công thức. Trực cùng ngày chỉ bù phần còn thiếu sau RT.
        $afterRest = array_column($snapshots, 'target_paid_days', 'work_date');
        foreach ($input['duty_days'] ?? [] as $date => $day) {
            if ($date < $start || $date > $end || empty($day['turns'])) {
                continue;
            }
            $source = $this->directSource(
                $day['turns'], $employeeId, $date, $workdays, $rules, $input['track_unpriced'] ?? false,
            );
            if (!$source) {
                $checks[] = "{$date}: chưa đủ xác nhận, nguồn thống nhất hoặc quy tắc công trực phù hợp.";
                continue;
            }
            $dailyItems = $this->onDay($items, $date, 'attendance_date');
            $conflict = $this->overlappingBenefit($input, $date);
            // A confirmed turn can coexist with leave. Keep the leave benefit untouched.
            $leaveOnly = $conflict !== null && !$this->overlappingBenefit(['leaves' => []] + $input, $date);
            if (!$dailyItems || ($conflict && !$leaveOnly)) {
                $checks[] = "{$date}: không bù công trực. " . ($conflict ?? 'Thiếu chi tiết công.');
                continue;
            }
            $base = $afterRest[$date] ?? round($this->baseDayCredit($input, $method, $dailyItems, $date), 2);
            if (!isset($source['duty_credit_rule_id'])) {
                $checks[] = "{$date}: chưa có quy tắc phù hợp, chỉ ghi nhận lượt trực và giữ nguyên công.";
            }
            $target = $source['target_paid_days'] ?? $base;
            $delta = $leaveOnly ? 0.0 : max(0.0, round($target - $base, 2));
            if ($leaveOnly) {
                $checks[] = "{$date}: chỉ ghi nhận lượt trực. {$conflict}";
            }
            $snapshots[] = $source + [
                'duty_rest_id' => null,
                'worked_mask' => null,
                'tracking_only' => $leaveOnly || !isset($source['duty_credit_rule_id']),
                'base_paid_days' => $base,
                'target_paid_days' => $target,
                'adjustment_paid_days' => $delta,
            ];
            if (isset($source['duty_credit_rule_id'])) {
                $checks[] = "{$date}: trực, công trước bù {$base}, mục tiêu {$target}, điều chỉnh {$delta}";
            }
        }

        return [
            'adjustment_days' => round(array_sum(array_column($snapshots, 'adjustment_paid_days')), 2),
            'snapshots' => $snapshots,
            'checks' => $checks,
        ];
    }

    /** Ghép các lượt đã xác nhận, chọn đúng một mục tiêu theo ngày bắt đầu trực. */
    public function directSource(
        array $turns,
        int $employeeId,
        string $date,
        array $workdays,
        array $rules,
        bool $trackUnpriced = false,
    ): ?array {
        $mask = 0;
        $ids = [];
        $confirmed = [];
        $policy = null;
        foreach ($turns as $turn) {
            if (
                $turn['status'] !== 'Approved' || !empty($turn['warning']) || empty($turn['credit_active'])
                || !$turn['verified_mask'] || $turn['verified_mask'] !== $turn['period_mask']
            ) {
                continue;
            }
            $policy ??= $turn['duty_policy_id'];
            if (
                $turn['employee_id'] !== $employeeId || $turn['duty_date'] !== $date
                || $turn['duty_policy_id'] !== $policy || ($mask & $turn['verified_mask'])
            ) {
                return null;
            }
            $mask |= $turn['verified_mask'];
            $ids[] = $turn['id'];
            $confirmed[] = array_intersect_key($turn, array_flip([
                'id', 'duty_type_id', 'duty_type_code', 'duty_type_name', 'policy_name',
                'requires_attendance_log', 'evidence', 'verified_mask', 'windows', 'night_shift_id', 'hours',
                'has_recorded_pair',
            ]));
        }
        if (!$ids) {
            return null;
        }
        sort($ids, SORT_NUMERIC);
        $daily = $this->onDay($workdays, $date, 'work_date');
        $type = $daily[0]['workday_type'] ?? null;
        if (!isset(DutyFields::LABELS['day_type'][$type])) {
            return null;
        }
        foreach ($daily as $row) {
            if (($row['status'] ?? '') === 'Manual' || ($row['workday_type'] ?? null) !== $type) {
                return null;
            }
        }
        $versions = [];
        foreach ($rules as $rule) {
            if (
                ($rule['day_type'] ?? null) !== $type || (int)$rule['duty_policy_id'] !== $policy
                || (int)$rule['duty_mask'] !== $mask || !empty($rule['is_deleted']) || empty($rule['date_effective'])
            ) {
                continue;
            }
            $start = $this->day($rule['date_effective']);
            if ($start <= $date) {
                if (isset($versions[$start])) {
                    throw new RuntimeException("Trực {$date}: trùng phiên bản quy tắc.");
                }
                $versions[$start] = $rule;
            }
        }
        if (!$versions && !$trackUnpriced) {
            return null;
        }
        $rule = $versions ? $versions[max(array_keys($versions))] : null;
        $target = $rule['target_paid_days'] ?? null;
        if ($rule && (!is_numeric($target) || $target < 0 || $target > 3)) {
            throw new RuntimeException("Trực {$date}: công mục tiêu ngoài giới hạn 0–3.");
        }

        return [
            'employee_id' => $employeeId,
            'work_date' => $date,
            'employee_duty_id' => $ids[0],
            'source_duty_ids' => implode(',', $ids),
            'verification_snapshot' => json_encode([
                'day_type' => $type,
                'turns' => $confirmed,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'verified_mask' => $mask,
            'duty_policy_id' => $policy,
            'duty_credit_rule_id' => $rule ? (int)$rule['id'] : null,
            ...($rule ? ['target_paid_days' => round((float)$target, 2)] : []),
        ];
    }

    private function baseDayCredit(array $input, string $method, array $items, string $date): float
    {
        if ($method === 'Addition') {
            // Use the calculated base for paid leave, including automatic paid holidays.
            if (isset($input['paid_base_by_date'][$date])) {
                return $input['paid_base_by_date'][$date];
            }
            $credit = 0.0;
            foreach ($items as $item) {
                $shift = $input['shifts'][(int)($item['shift_id'] ?? 0)] ?? null;
                // Đồng bộ đúng mặc định paidHours trong AttendanceLegacyEngine.
                $shiftHours = $shift === null ? 8.0 : (float)($shift['work_hours'] ?? 0);
                $paidHours = $shift === null ? 8.0 : (
                    $shift['paid_hours'] === null ? $shiftHours : (float)$shift['paid_hours']
                );
                if ($paidHours <= 0) {
                    throw new RuntimeException("RT {$date}: số giờ hưởng công của ca không hợp lệ.");
                }
                $credit += (float)($item['work_paid_hours'] ?? 0) / $paidHours;
            }
            return $credit;
        }

        if ($method !== 'Subtraction') {
            throw new RuntimeException("RT {$date}: chưa hỗ trợ phương thức công {$method}.");
        }

        $grade = $input['grade'];
        $formula = trim((string)($grade['std_work_day'] ?? ''));
        $standard = $this->standardDayContribution(
            $formula,
            $input['period'],
            $input['holidays'] ?? [],
            $date
        );

        $unpaid = 0.0;
        foreach ($items as $item) {
            $shift = $input['shifts'][(int)($item['shift_id'] ?? 0)] ?? null;
            $shiftHours = $shift === null ? 8.0 : (float)($shift['work_hours'] ?? 0);
            if ($shiftHours <= 0) {
                throw new RuntimeException("RT {$date}: ca có số giờ làm không hợp lệ.");
            }
            $unpaid += (float)($item['un_paid_leave_hours'] ?? 0) / $shiftHours;
        }
        return $standard - $unpaid;
    }

    /**
     * Chỉ hỗ trợ StdWorkDay tuyến tính đồng nhất: vd CountDay-CountSat-CountSun-CountHoliday.
     * Công cố định (vd CountDay-4), công phi tuyến: không thể phân bổ từng ngày an toàn.
     */
    private function standardDayContribution(string $expression, array $period, array $holidays, string $date): float
    {
        $keys = ['CountDay', 'CountHoliday', 'CountSat', 'CountSun'];
        $zero = array_fill_keys($keys, 0);
        $formula = new AttendanceLegacyFormula();
        $origin = $formula->evaluate($expression, $zero);
        if (abs($origin) > self::EPSILON) {
            throw new RuntimeException('Subtraction: StdWorkDay có hằng số, chưa thể tách công từng ngày.');
        }

        $coefficients = [];
        foreach ($keys as $key) {
            $basis = $zero;
            $basis[$key] = 1;
            $coefficients[$key] = $formula->evaluate($expression, $basis);
        }

        $from = new DateTimeImmutable($this->day($period['attendance_from']));
        $to = new DateTimeImmutable($this->day($period['attendance_to']));
        $actual = $zero;
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $actual['CountDay']++;
            $actual['CountSat'] += (int)($day->format('N') === '6');
            $actual['CountSun'] += (int)($day->format('N') === '7');
        }

        $holidayOnDate = 0;
        foreach ($holidays as $holiday) {
            $hValue = $holiday['holiday_date'] ?? null;
            if ($hValue === null) {
                continue;
            }
            $h = $this->datetime($hValue);
            if ($h >= $this->datetime($period['attendance_from'])
                && $h <= $this->datetime($period['attendance_to'])) {
                $actual['CountHoliday']++;
                if ($h->format('Y-m-d') === $date) {
                    $holidayOnDate++;
                }
            }
        }

        $linearResult = 0.0;
        foreach ($keys as $key) {
            $linearResult += $coefficients[$key] * $actual[$key];
        }
        if (abs($formula->evaluate($expression, $actual) - $linearResult) > self::EPSILON) {
            throw new RuntimeException('Subtraction: biểu thức StdWorkDay phi tuyến, không hỗ trợ bù công tự động.');
        }

        $d = new DateTimeImmutable($date);
        return $coefficients['CountDay']
            + ($d->format('N') === '6' ? $coefficients['CountSat'] : 0)
            + ($d->format('N') === '7' ? $coefficients['CountSun'] : 0)
            + $coefficients['CountHoliday'] * $holidayOnDate;
    }

    private function workedMask(array $items, array $policy, string $date): int
    {
        $intervals = [];
        foreach ($items as $item) {
            $in = $item['first_time_in'] ?? null;
            $out = $item['last_time_out'] ?? null;
            $hours = (float)($item['work_hours'] ?? 0);
            if (($in === null) !== ($out === null)) {
                throw new RuntimeException("RT {$date}: thiếu một trong hai giờ IN/OUT; cần xác nhận thủ công.");
            }
            if ($in !== null && $out !== null) {
                if ($hours <= 0) {
                    throw new RuntimeException("RT {$date}: có IN/OUT nhưng giờ làm thực tế không rõ.");
                }
                $from = $this->datetime($in)->getTimestamp();
                $to = $this->datetime($out)->getTimestamp();
                if ($from >= $to) {
                    throw new RuntimeException("RT {$date}: giờ IN/OUT không hợp lệ.");
                }
                $intervals[] = [$from, $to];
            } elseif ($hours > self::EPSILON) {
                throw new RuntimeException("RT {$date}: có giờ làm nhưng thiếu dữ liệu IN/OUT.");
            }
        }
        if ($intervals === []) {
            return 0;
        }

        $mask = 0;
        $expectedHours = 0.0;
        foreach (['morning' => 1, 'afternoon' => 2] as $part => $bit) {
            $start = $this->policyTime($policy[$part . '_start'] ?? null);
            $end = $this->policyTime($policy[$part . '_end'] ?? null);
            if ($start === null || $end === null) {
                throw new RuntimeException("RT {$date}: chưa cấu hình giờ trực {$part} để phân loại công.");
            }
            $windowFrom = $this->datetime("{$date} {$start}")->getTimestamp();
            $windowTo = $this->datetime("{$date} {$end}")->getTimestamp();
            if ($windowFrom >= $windowTo) {
                throw new RuntimeException("RT {$date}: khung {$part} phải nằm trong cùng ngày.");
            }
            // Có một phần buổi mà chưa phủ đủ khung => không tự coi là nghỉ buổi đó.
            $covered = false;
            $partial = false;
            foreach ($intervals as [$from, $to]) {
                if ($from <= $windowFrom && $to >= $windowTo) {
                    $covered = true;
                    break;
                }
                $overlap = max(0, min($to, $windowTo) - max($from, $windowFrom));
                if ($overlap > 0) {
                    $partial = true;
                }
            }
            if ($covered) {
                $mask |= $bit;
                $expectedHours += ($windowTo - $windowFrom) / 3600;
            } elseif ($partial) {
                throw new RuntimeException(
                    "RT {$date}: có làm một phần buổi {$part}; chưa đủ dữ liệu xác nhận công."
                );
            }
        }

        if ($mask === 0) {
            throw new RuntimeException("RT {$date}: có đi làm nhưng không phủ đủ khung sáng/chiều; cần đối soát.");
        }
        $actualHours = array_sum(array_map(
            static fn(array $r): float => (float)($r['work_hours'] ?? 0),
            $items
        ));
        if ($actualHours + 0.01 < $expectedHours) {
            throw new RuntimeException(
                "RT {$date}: giờ làm thực tế {$actualHours} thấp hơn tổng khung đã xác nhận {$expectedHours}; cần đối soát."
            );
        }
        return $mask;
    }

    private function assertRestConsistency(int $restType, int $workedMask, string $date): void
    {
        if ($restType < 0 || $restType > 3) {
            throw new RuntimeException("RT {$date}: loại ra trực không hợp lệ.");
        }
        if ($restType === 3 && $workedMask !== 0) {
            throw new RuntimeException("RT {$date}: đăng ký nghỉ cả ngày nhưng có đi làm.");
        }
        if ($restType === 1 && ($workedMask & 1) !== 0) {
            throw new RuntimeException("RT {$date}: RT sáng nhưng có dữ liệu làm buổi sáng.");
        }
        if ($restType === 2 && ($workedMask & 2) !== 0) {
            throw new RuntimeException("RT {$date}: RT chiều nhưng có dữ liệu làm buổi chiều.");
        }
        if ($restType === 0 && $workedMask === 0) {
            throw new RuntimeException("RT {$date}: khai báo đi làm nhưng không có giờ làm.");
        }
    }

    private function assertNoConflict(array $input, string $date, array $items, array $workdays): void
    {
        foreach ($workdays as $workday) {
            if (($workday['status'] ?? '') === 'Manual') {
                throw new RuntimeException("RT {$date}: Workday Manual, chưa có quy tắc ưu tiên.");
            }
            if (($workday['workday_type'] ?? '') === 'Holiday') {
                throw new RuntimeException("RT {$date}: trùng ngày lễ, cần xử lý chính sách riêng.");
            }
        }
        foreach ($items as $item) {
            if ((int)($item['is_holiday'] ?? 0) === 1
                || (float)($item['holiday_hours'] ?? 0) > 0
                || (float)($item['weekend_hours'] ?? 0) > 0
                || (float)($item['weekend_night_hours'] ?? 0) > 0
                || (float)($item['holiday_night_hours'] ?? 0) > 0) {
                throw new RuntimeException("RT {$date}: có công ngày nghỉ/lễ, cần đối soát tránh cộng trùng.");
            }
        }
        foreach ($input['holidays'] ?? [] as $holiday) {
            if ($this->day($holiday['holiday_date']) === $date) {
                throw new RuntimeException("RT {$date}: trùng ngày lễ.");
            }
        }
        $conflict = $this->overlappingBenefit($input, $date);
        if ($conflict) {
            throw new RuntimeException("RT {$date}: {$conflict}");
        }
    }

    /** Avoid settling overlapping benefits automatically. */
    private function overlappingBenefit(array $input, string $date): ?string
    {
        foreach ([['leaves', 'date_start', 'date_end'],
                  ['maternities', 'date_start', 'date_end'],
                  ['business_trips', 'date_start_actual', 'date_end_actual']] as [$key, $start, $end]) {
            foreach ($input[$key] ?? [] as $row) {
                if (!empty($row[$start]) && !empty($row[$end])
                    && $this->day($row[$start]) <= $date && $this->day($row[$end]) >= $date) {
                    return "trùng {$key}, cần đối soát trước khi bù công.";
                }
            }
        }
        foreach ($input['overtimes'] ?? [] as $ot) {
            if (!empty($ot['work_date']) && $this->day($ot['work_date']) === $date
                && (float)($ot['approved_hours'] ?? 0) > 0) {
                return 'có tăng ca đã duyệt, cần đối soát tránh cộng trùng.';
            }
        }

        return null;
    }

    private function findRule(array $rows, int $policyId, int $restType, int $workedMask, string $date): array
    {
        $matches = [];
        foreach ($rows as $row) {
            if (
                !isset($row['day_type']) && (int)$row['duty_policy_id'] === $policyId
                && (int)$row['rest_type'] === $restType
                && (int)$row['worked_mask'] === $workedMask
                && (int)($row['is_deleted'] ?? 0) !== 1
            ) {
                $matches[] = $row;
            }
        }
        if (count($matches) !== 1) {
            throw new RuntimeException("RT {$date}: thiếu hoặc trùng quy tắc công trực (policy={$policyId}, rest={$restType}, worked={$workedMask}).");
        }
        $target = (float)$matches[0]['target_paid_days'];
        if (!is_finite($target) || $target < 0 || $target > 3) {
            throw new RuntimeException("RT {$date}: công mục tiêu ngoài giới hạn 0–3.");
        }
        return $matches[0];
    }

    private function onDay(array $rows, string $date, string $field): array
    {
        return array_values(array_filter($rows, fn(array $r): bool =>
            !empty($r[$field]) && $this->day($r[$field]) === $date
        ));
    }

    private function index(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[(int)$row['id']] = $row;
        }
        return $out;
    }

    private function policyTime(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }
        $raw = (string)$value;
        if (preg_match('/(?:^|\s)(\d{2}:\d{2}(?::\d{2})?)$/', $raw, $found)) {
            return strlen($found[1]) === 5 ? $found[1] . ':00' : $found[1];
        }
        throw new RuntimeException('Giờ chính sách trực không hợp lệ: ' . $raw);
    }

    private function datetime(mixed $value): DateTimeImmutable
    {
        return $value instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($value)
            : new DateTimeImmutable((string)$value);
    }

    private function day(mixed $value): string
    {
        return $this->datetime($value)->format('Y-m-d');
    }
}
