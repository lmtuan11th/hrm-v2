<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Service\AttendanceSymbolService;
use App\Service\DutyEvidenceService as Duty;

/** Saved items determine reference values. Approved requests can supplement the display only. */
final class AttendanceSymbolResolver
{
    private const EPSILON = 0.00001;

    // Keys represent saved leave kinds. Values identify first/second half combinations.
    private const PAIRS = [
        'Annual' => ['WorkLeave', 'LeaveWork'],
        'Compensatory' => ['WorkComp', 'CompWork'],
        'Trip' => ['WorkTrip', 'TripWork'],
        'Study' => ['WorkStudy', 'StudyWork'],
        'Special' => ['WorkSpecial', 'SpecialWork'],
        'Unpaid' => ['WorkUnpaid', 'UnpaidWork'],
        'Holiday' => ['WorkThenHoliday', 'HolidayThenWork'],
    ];

    /** The caller preloads this catalog for the entire period. */
    public function __construct(private readonly AttendanceSymbolService $symbols)
    {
    }

    /** A catalog entry alone cannot introduce a new resolver rule. */
    public static function supports(string $rule): bool
    {
        return in_array($rule, [
            'Work', 'HalfWork', 'MorningWork', 'AfternoonWork', 'HalfLeave', 'HolidayWork',
            'Rest', 'WorkRest', 'RestWork', 'Annual', 'Compensatory', 'Trip', 'Study', 'Special', 'Holiday',
            'WorkDuty', 'RestDuty', 'RestHoliday', 'DayNightDuty', 'NightDuty',
            'MorningDuty', 'AfternoonDuty', 'DayDuty',
            ...array_merge(...array_values(self::PAIRS)),
        ], true);
    }

    /** Keep the official result on conflicts and expose the requests for reconciliation. */
    public function resolve(
        string $date,
        array $items,
        array $snapshots = [],
        array $requests = [],
        array $workdays = [],
        ?string $schedule = null,
    ): array {
        $snapshots = $this->restSnapshots($snapshots);
        $cell = $this->standard($date, $items, $snapshots);
        $item = $items[0] ?? [];
        $saved = $this->buckets($item);
        if (!$requests && !array_column($saved, 'code')) {
            return $cell;
        }
        $day = $workdays[0] ?? [];
        $type = $item['workday_type'] ?? $day['workday_type'] ?? $schedule;
        $holiday = $type === 'Holiday' || !empty($item['is_holiday']);
        $override = $this->full(array_filter($requests, static fn($r) => (int)($r['remove_holiday'] ?? 0) === 1));
        $codes = implode(' · ', array_unique(array_column($requests, 'code')));
        $source = $snapshots ? 'duty_daily_adjustments' : ($items ? 'attendance_items' : 'workdays');
        $conflict = $cell + [
            'source' => $source,
            'requests' => $requests,
            'warnings' => ["Đơn nghỉ $codes không khớp dữ liệu ngày công. Cần đối soát."],
        ];
        if ($snapshots || count($items) > 1) {
            return $requests ? $conflict : $cell;
        }
        $autoHoliday = count($saved) === 1 && ($saved[0]['kind'] ?? '') === 'Holiday';
        if ($type === 'Weekend' || ($holiday && !$override && (!$saved || $autoHoliday))) {
            if (!$items) {
                $cell = $holiday
                    ? $this->unknown('Ngày lễ theo lịch, chưa tính công.', 'uncalculated')
                    : $this->unknown('Nghỉ theo lịch, không có ca.', 'off', 'OFF');
            }

            return $cell + ['source' => $items ? $source : 'calendar', 'requests' => $requests];
        }
        if ($saved) {
            $valid = array_filter($saved, static fn($r) => trim((string)($r['code'] ?? '')) !== '');
            if (count($valid) !== count($saved)) {
                return $requests ? $conflict : $cell;
            }

            return $this->leave($date, $item, $saved, $requests, $cell);
        }

        // Paid hours can equal the whole shift even when no punches or actual hours exist.
        $full = $this->full($requests);
        if (!$item && $day && !$full) {
            $item = [
                'first_time_in' => $day['in_time'] ?? null,
                'last_time_out' => $day['out_time'] ?? null,
                'work_hours' => $day['work_hours'] ?? null,
                'shift_hours' => $day['shift_hours'] ?? null,
            ];
        }
        $requestIds = array_map('intval', array_column($requests, 'leave_type_id'));
        $durations = array_column($requests, 'duration_type');
        $workRule = $cell['rule_key'] ?? null;
        if (
            count($workdays) > 1 || ($type && !in_array($type, ['Workday', 'Holiday'], true))
            || (!empty($day['leave_type_id']) && !in_array((int)$day['leave_type_id'], $requestIds, true))
            || ($item && !empty($day['workday_type']) && $day['workday_type'] !== $type)
            || $this->specialHours($item) || $this->specialHours($day)
            || ($full && ($this->worked($item) || $this->worked($day)))
            || ($workRule === 'MorningWork' && in_array('FirstHalfShift', $durations, true))
            || ($workRule === 'AfternoonWork' && in_array('LastHalfShift', $durations, true))
            || (!$full && !empty($item['shift_hours']) && ($item['work_hours'] ?? 0) >= $item['shift_hours'])
        ) {
            return $conflict;
        }

        return $this->leave($date, $item, [], $requests, $cell);
    }

    /** Only rests provide a worked_mask for daytime classification. */
    private function restSnapshots(array $rows): array
    {
        return array_values(array_filter($rows, static fn($row) => !isset($row['employee_duty_id'])));
    }

    /** Overlay a confirmed turn only when it is compatible with the saved daytime result. */
    public function withDuty(
        string $date,
        array $cell,
        array $info,
        array $items,
        array $snapshots,
        bool $calculated,
    ): array {
        $turns = $info['turns'] ?? [];
        $rests = $info['rests'] ?? [];
        $item = $items[0] ?? [];
        $directRows = array_values(array_filter($snapshots, static fn($row) => isset($row['employee_duty_id'])));
        $direct = $directRows[0] ?? null;
        $snapshots = $this->restSnapshots($snapshots);
        $snapshot = $snapshots[0] ?? null;
        $warnings = $cell['warnings'] ?? [];
        foreach ($rests as $rest) {
            if (!$rest['linked']) {
                $warnings[] = 'Đơn ra trực không khớp lịch trực đêm đã duyệt.';
            } elseif (!$snapshot) {
                $warnings[] = 'Đơn ra trực đã duyệt chưa có kết quả điều chỉnh công.';
            } elseif (
                (int)$rest['id'] !== (int)$snapshot['duty_rest_id']
                || (int)$rest['duty_policy_id'] !== (int)$snapshot['duty_policy_id']
            ) {
                $warnings[] = 'Nguồn ra trực khác kết quả đã tính.';
            }
            if ((int)$rest['rest_type'] === 3 && $this->worked($item)) {
                $warnings[] = 'Đơn ra trực cả ngày nhưng có log hoặc giờ làm.';
            }
        }
        if (count($rests) > 1 || count($snapshots) > 1) {
            $warnings[] = 'Nhiều kết quả ra trực cùng ngày. Cần đối soát.';
        }
        $conflicts = $info['conflicts'] ?? [];
        foreach ($items as $detail) {
            for ($slot = 1; $slot <= 4; $slot++) {
                if (($detail['overtime_hours' . $slot] ?? 0) > 0) {
                    $conflicts[] = 'tăng ca';
                    break 2;
                }
            }
        }
        // Legacy creates a full missing-punch absence BEFORE the validated rest adjustment.
        // Suppress only that synthetic bucket in this projection. Preserve the original detail and totals.
        $buckets = $this->buckets($item);
        $leaveHours = (float)($item['paid_leave_hours'] ?? 0) + (float)($item['un_paid_leave_hours'] ?? 0);
        $holiday = ($item['workday_type'] ?? null) === 'Holiday' || !empty($item['is_holiday']);
        $fullHolidayWork = $holiday && ($item['shift_hours'] ?? 0) > 0
            && $this->same((float)($item['holiday_hours'] ?? 0), (float)$item['shift_hours']);
        $autoHoliday = ($fullHolidayWork || ($direct && $holiday))
            && count($buckets) === 1 && ($buckets[0]['kind'] ?? '') === 'Holiday'
            && $this->same((float)$buckets[0]['hours'], $leaveHours);
        $autoAbsence = !$warnings && !$conflicts && !$this->worked($item) && !$this->specialHours($item)
            && count($items) === 1 && count($rests) === 1 && (int)$rests[0]['rest_type'] === 3
            && $snapshot && (int)$snapshot['worked_mask'] === 0 && $item['workday_type'] === 'Workday'
            && empty($item['is_holiday']) && empty($cell['requests']) && count($buckets) === 1
            && (int)$buckets[0]['id'] === ($info['miss_in_out_leave_id'] ?? null)
            && $item['shift_hours'] > 0
            && $this->same((float)$buckets[0]['hours'], (float)$item['shift_hours'])
            && $this->same($leaveHours, (float)$item['shift_hours']);
        if ($autoAbsence) {
            $cell = $this->standard($date, [], $snapshots);
        } elseif (!empty($cell['requests']) || (!$autoHoliday && ($buckets || $leaveHours > 0))) {
            $conflicts[] = 'nghỉ';
        }
        if ($conflicts) {
            $warnings[] = 'Trực giao ' . implode(', ', array_unique($conflicts)) . '. Cần đối soát.';
        }
        if ($snapshot && $cell['resolution_status'] === 'resolved') {
            $cell['source'] = 'duty_daily_adjustments';
        }
        $info['direct_credit_saved'] = $direct !== null;
        $cell['duty'] = $info;
        if (isset($info['planned_ids']) && array_diff($info['planned_ids'], array_column($turns, 'id'))) {
            $warnings[] = 'Có lịch trực chưa có kết quả xác nhận đã lưu.';
        }
        if ($direct && !isset($direct['duty_credit_rule_id'])) {
            $warnings[] = 'Chỉ ghi nhận ca trực. Chưa có quy tắc công trực áp dụng.';
        }
        if ($direct && $turns) {
            $cell['warnings'] = array_values(array_unique($warnings));

            return $this->savedDuty($date, $cell, $turns, $item, $snapshot);
        }
        $mask = 0;
        foreach ($turns as $turn) {
            if (isset($turn['warning'])) {
                $warnings[] = $turn['warning'];
                continue;
            }
            if ($mask & $turn['verified_mask']) {
                $warnings[] = 'Các lượt trực trùng phần ca. Không cộng trùng.';
            }
            $mask |= $turn['verified_mask'];
        }
        $cell['warnings'] = array_values(array_unique($warnings));
        // Only an existing linked rest result can support this case.
        $holidayRest = $snapshot && count($rests) === 1 && (int)$rests[0]['rest_type'] === 0
            && $fullHolidayWork && $mask === Duty::DAY
            && (int)$snapshot['worked_mask'] === Duty::DAY
            && $this->same(
                (float)$snapshot['base_paid_days'] + (float)$snapshot['adjustment_paid_days'],
                (float)$snapshot['target_paid_days'],
            );
        if ($snapshot && $cell['resolution_status'] !== 'resolved' && !$holidayRest) {
            $cell['warnings'][] = $cell['reason'];
        }
        if (!$turns) {
            return $cell;
        }
        if (!$calculated || count($items) !== 1) {
            $cell['warnings'][] = 'Chưa có duy nhất một chi tiết công để ghép ký hiệu trực.';
        }
        if (!$mask || $cell['warnings']) {
            return $cell;
        }
        // A missing display code must not erase a verified turn from the employee summary.
        $cell['duty']['verified'] = true;
        $base = $cell['rule_key'] ?? null;
        $night = $mask === Duty::NIGHT;
        $window = $turns[0]['windows'][Duty::NIGHT] ?? null;
        $workedDay = $base === 'Work' && $window && $item['last_time_out'] <= $window['start'];
        $nightOnly = $night && ($cell['resolution_status'] === 'off'
            || ($window && $turns[0]['night_shift_id'] && (int)$turns[0]['night_shift_id'] === (int)$item['shift_id']
            && $item['first_time_in'] === $window['start']
            && $item['last_time_out'] >= $window['end']));
        $rule = match (true) {
            $night && $base === 'Rest' && !$this->worked($item) => 'RestDuty',
            $night && $workedDay => 'WorkDuty',
            $nightOnly && !$snapshot && !$holiday => 'NightDuty',
            $mask === (Duty::DAY | Duty::NIGHT) && !$snapshot
                && ($base === 'Work' || $fullHolidayWork
                    || ($item['weekend_hours'] ?? 0) > 0) => 'DayNightDuty',
            $holidayRest => 'RestHoliday',
            default => null,
        };
        $version = $rule ? $this->symbols->getByRuleKey($rule, $date) : null;
        if (!$version) {
            $cell['warnings'][] = $rule
                ? "Thiếu phiên bản ký hiệu trực có hiệu lực cho $rule."
                : 'Đã xác nhận trực nhưng chưa đủ căn cứ ghép ký hiệu với kết quả trong ngày.';

            return $cell;
        }

        return [
            'symbol' => $version['code'],
            'symbol_version_id' => $version['id'],
            'rule_key' => $rule,
            'resolution_status' => 'resolved',
            'source' => 'duty',
            'duty' => $cell['duty'],
            'warnings' => [],
        ];
    }

    /** Preserve the independent daytime reference and its weights. Duty codes are display-only. */
    private function savedDuty(string $date, array $cell, array $turns, array $item, ?array $rest): array
    {
        $cell['duty']['verified'] = true;
        $codes = $names = [];
        $nightOnly = false;
        foreach ($turns as $turn) {
            $code = trim((string)$turn['duty_type_code']);
            if ($turn['legacy']) {
                $cell['warnings'][] = 'Kết quả cũ thiếu mã và phương thức xác nhận. Tham khảo danh mục hiện tại.';
            }
            if ($code === '') {
                $code = '#' . $turn['id'];
                $cell['warnings'][] = 'Thiếu mã loại trực. Hiển thị ID lịch trực.';
            }
            $codes[$code] = $code;
            $names[$code] = $turn['duty_type_name'] ?: 'Trực theo lịch #' . $turn['id'];
            $window = $turn['windows'][Duty::NIGHT] ?? null;
            if ($window && !empty($item['first_time_in']) && !empty($item['last_time_out'])
                && $item['last_time_out'] > $window['start']
                && ($item['first_time_in'] >= $window['start'] || (!empty($turn['night_shift_id'])
                    && (int)($item['shift_id'] ?? 0) === (int)$turn['night_shift_id']))) {
                $nightOnly = true;
            }
            $duplicate = $this->symbols->getByCode($code, $date);
            if (($duplicate && !str_contains($duplicate['rule_key'], 'Duty'))
                || in_array($code, array_column($cell['leave_types'] ?? [], 'code'), true)) {
                $cell['warnings'][] = "Mã $code trùng ký hiệu khác. Xem nhóm Trực trong bảng ký hiệu.";
            }
        }
        $base = $cell['symbol'] ?? null;
        $rule = $cell['rule_key'] ?? '';
        if ($cell['resolution_status'] === 'off' || ($rule === 'Work' && ($nightOnly
            || $turns[0]['has_recorded_pair'] === false || empty($item['first_time_in'])
            || empty($item['last_time_out']) || empty($item['work_hours'])))) {
            $base = null;
        }
        if ($rest && !$base && ($item['workday_type'] ?? null) === 'Holiday'
            && (int)$rest['worked_mask'] === Duty::DAY && ($item['shift_hours'] ?? 0) > 0
            && $this->same((float)($item['holiday_hours'] ?? 0), (float)$item['shift_hours'])) {
            $base = $this->symbols->getByRuleKey('RestHoliday', $date)['code'] ?? null;
        }
        $parts = array_values($codes);
        $labels = array_values($names);
        if ($base !== null && $base !== '') {
            array_unshift($parts, $base);
            $label = $this->symbols->getByRuleKey($rule, $date)['label'] ?? $cell['reason'] ?? $base;
            array_unshift($labels, $label);
        }
        $cell['symbol'] = implode('/', $parts);
        $cell['display_label'] = implode(' và ', $labels);
        $cell['reference_status'] = $cell['resolution_status'];
        $cell['resolution_status'] = 'resolved';
        $cell['combined'] = count($parts) > 1;
        $cell['source'] = 'duty';
        $cell['warnings'] = array_values(array_unique($cell['warnings']));

        return $cell;
    }

    /** The engine accepts a full day or two complementary parts. */
    private function full(array $requests): bool
    {
        $parts = array_column($requests, 'duration_type');

        return in_array('Full', $parts, true)
            || (in_array('FirstHalfShift', $parts, true) && in_array('LastHalfShift', $parts, true));
    }

    /** Both workdays and items can contradict a request for a whole shift. */
    private function worked(array $row): bool
    {
        return !empty($row['first_time_in']) || !empty($row['last_time_out'])
            || !empty($row['in_time']) || !empty($row['out_time']) || ($row['work_hours'] ?? 0) > 0;
    }

    /** Protect existing weekend and holiday work. */
    private function specialHours(array $row): bool
    {
        foreach (['holiday_hours', 'holiday_night_hours', 'weekend_hours', 'weekend_night_hours'] as $field) {
            if (($row[$field] ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /** Never sum requests. A pair of complementary half shifts has a known order. */
    private function leave(string $date, array $item, array $saved, array $requests, array $standard): array
    {
        $types = array_column($saved, null, 'id');
        $requested = [];
        $parts = [];
        foreach ($requests as $request) {
            $id = $request['leave_type_id'];
            $requested[$id] = ['id' => $id, 'name' => $request['name'], 'code' => $request['code']];
            $parts[$request['duration_type']] = $id;
        }
        $warnings = [];
        $shift = (float)($item['shift_hours'] ?? 0);
        $hours = (float)array_sum(array_column($saved, 'hours'));
        $stored = (float)($item['paid_leave_hours'] ?? 0) + (float)($item['un_paid_leave_hours'] ?? 0);
        $matches = !array_diff_key($types, $requested) && !array_diff_key($requested, $types);
        if (!$saved) {
            $types = $requested;
            $warnings[] = 'Đơn nghỉ ' . implode(' · ', array_column($types, 'code'))
                . ' chưa được phản ánh vào kết quả tính công.';
        } elseif ($requests && !$matches) {
            $warnings[] = 'Loại nghỉ đã lưu khác đơn nghỉ ' . implode(' · ', array_column($requested, 'code')) . '.';
            $parts = [];
        }
        if ($saved && (!$this->same($hours, $stored) || $hours <= 0 || ($shift && $hours > $shift))) {
            $warnings[] = 'Giờ nghỉ đã lưu không khớp tổng giờ nghỉ hoặc giờ ca.';
        }
        $pair = count($requests) === 2 && isset($parts['FirstHalfShift'], $parts['LastHalfShift']);
        $middle = isset($parts['MiddleShift']);
        $partial = isset($parts['FirstHalfShift']) !== isset($parts['LastHalfShift']);
        $half = $saved && $shift ? $this->same($hours, $shift / 2) : $partial;
        $full = $saved && $shift ? $this->same($hours, $shift) : $this->full($requests);
        if ($matches && $shift && !$middle && ($half !== $partial || $full !== $this->full($requests))) {
            $warnings[] = 'Thời lượng đơn nghỉ khác giờ nghỉ đã lưu.';
            $parts = [];
            $pair = false;
        }
        $symbol = implode(' · ', array_unique(array_column($types, 'code')));
        $state = $saved ? 'leave' : 'leave_pending';
        if (
            $pair && count($types) === 2 && (!$saved || ($full && $shift
            && $this->same((float)$types[$parts['FirstHalfShift']]['hours'], $shift / 2)))
        ) {
            $symbol = $types[$parts['FirstHalfShift']]['code'] . '/' . $types[$parts['LastHalfShift']]['code'];
        } elseif (count($types) > 1 || count($saved) > 1 || (count($requests) > 1 && !$pair)) {
            $warnings[] = 'Nhiều khoản nghỉ, cần đối soát thứ tự và thời gian trùng.';
        } elseif (!$full && ($half || $middle || ($shift && $hours > 0 && $hours < $shift))) {
            [$symbol, $issue, $missing] = $this->partial($date, $symbol, $item, $half && !$middle, $parts);
            if ($issue) {
                $warnings[] = $issue;
            }
            if ($missing) {
                $state = 'missing_log';
            }
        } elseif ($this->worked($item) || $this->specialHours($item)) {
            $warnings[] = 'Có giờ làm hoặc log cùng ngày nghỉ. Cần đối soát.';
        }
        $info = [
            'symbol' => $symbol,
            'source' => $saved ? 'attendance_items' : 'leave_days',
            'leave_types' => array_values($types),
            'requests' => $requests,
            'warnings' => $warnings,
        ];
        if ($saved && !$warnings && $standard['resolution_status'] === 'resolved') {
            return $info + $standard;
        }

        return $info + ['resolution_status' => $state, 'reason' => implode(' · ', array_column($types, 'name'))];
    }

    /** Require valid punches and actual half-shift hours before adding a work component. */
    private function partial(string $date, string $code, array $item, bool $half, array $parts): array
    {
        $in = $item['first_time_in'] ?? null;
        $out = $item['last_time_out'] ?? null;
        if (!$in || !$out || $in >= $out) {
            return [$half ? $code . '/2' : $code, 'Thiếu log phần ca còn lại.', true];
        }
        $shift = (float)($item['shift_hours'] ?? 0);
        $work = $this->symbols->getByRuleKey('Work', $date)['code'] ?? null;
        if (!$half || !$work || !$shift || !$this->same((float)($item['work_hours'] ?? 0), $shift / 2)) {
            return [$code, 'Cần đối soát giờ làm và thời gian nghỉ trong ca.', false];
        }
        $rule = $this->pair($item, null)['rule_key'];
        $first = isset($parts['FirstHalfShift']);
        $last = isset($parts['LastHalfShift']);
        if (($rule === 'MorningWork' && !$first) || ($rule === 'HalfWork' && $last)) {
            return ["$work/$code", null, false];
        }
        if (($rule === 'AfternoonWork' && !$last) || ($rule === 'HalfWork' && $first)) {
            return ["$code/$work", null, false];
        }

        return [$code . '/2', 'Không xác định được thứ tự làm và nghỉ từ log và đơn nghỉ.', false];
    }

    /** Keep the version ID in each cell and the full metadata once in the report. */
    private function standard(string $date, array $items, array $snapshots): array
    {
        $cell = $this->classify($items, $snapshots);
        if (!isset($cell['rule_key'])) {
            return $cell;
        }
        $version = $this->symbols->getByRuleKey($cell['rule_key'], $date);
        if (!$version) {
            return $cell + $this->unknown('Thiếu phiên bản ký hiệu có hiệu lực cho ' . $cell['rule_key'] . '.');
        }

        if ($snapshots && !$this->same((float)$snapshots[0]['target_paid_days'], (float)$version['work_days'])) {
            return $this->unknown('Công mục tiêu đã lưu khác trọng số ký hiệu ra trực có hiệu lực.');
        }

        return $cell + [
            'symbol' => $version['code'],
            'symbol_version_id' => $version['id'],
            'resolution_status' => 'resolved',
        ];
    }

    /** Resolve one full date. Multiple shifts have no defined single-symbol conversion. */
    private function classify(array $items, array $snapshots): array
    {
        if (count($snapshots) > 1 || count($items) > 1) {
            return $this->unknown('Nhiều ca hoặc nhiều điều chỉnh cùng ngày. Cần đối soát từng dòng.');
        }
        if ($snapshots) {
            $snapshot = $snapshots[0];
            $target = (float)$snapshot['target_paid_days'];
            $delta = (float)$snapshot['adjustment_paid_days'];
            if (!$this->same((float)$snapshot['base_paid_days'] + $delta, $target)) {
                return $this->unknown('Công gốc và điều chỉnh không khớp công mục tiêu.');
            }
            $mask = (int)$snapshot['worked_mask'];
            foreach ($items as $item) {
                if (
                    $item['workday_type'] === 'Holiday' || !empty($item['is_holiday']) || $this->buckets($item)
                    || (float)($item['holiday_hours'] ?? 0) > 0 || (float)($item['holiday_night_hours'] ?? 0) > 0
                    || (float)($item['weekend_hours'] ?? 0) > 0 || (float)($item['weekend_night_hours'] ?? 0) > 0
                    || (float)($item['paid_leave_hours'] ?? 0) > 0 || (float)($item['un_paid_leave_hours'] ?? 0) > 0
                ) {
                    return $this->unknown('Ra trực giao ngày lễ hoặc nghỉ. Chưa đủ căn cứ ghép ký hiệu.');
                }
            }
            $rule = match ($mask) {
                0 => 'Rest',
                Duty::MORNING => 'WorkRest',
                Duty::AFTERNOON, Duty::DAY => 'RestWork',
                default => null,
            };

            return $rule ? $this->resolved($rule) : $this->unknown('Chưa có ký hiệu cho mặt nạ và công trực đã lưu.');
        }
        if (!$items) {
            return $this->unknown('Thiếu chi tiết ngày công.', 'missing');
        }
        $item = $items[0];
        $type = $item['workday_type'];
        $hours = (float)($item['shift_hours'] ?? 0);
        $work = (float)($item['work_hours'] ?? 0);
        $in = $item['first_time_in'] ?? null;
        $out = $item['last_time_out'] ?? null;
        $buckets = $this->buckets($item);
        $logged = $in || $out;
        if ($logged && (!$in || !$out || $in >= $out)) {
            return $this->unknown('Thiếu hoặc sai cặp giờ vào, ra.', 'missing_log');
        }
        if (count($buckets) > 1) {
            return $this->unknown('Nhiều loại nghỉ, không có thứ tự phần ca trong bảng công.');
        }
        $leave = $buckets[0] ?? null;
        $kind = $leave['kind'] ?? null;
        if (($leave['code'] ?? '') === 'Nn') {
            return $this->unknown('Nn chưa có diễn giải được xác nhận.', 'unresolved', 'Nn');
        }
        $holidayHours = (float)($item['holiday_hours'] ?? 0) + (float)($item['holiday_night_hours'] ?? 0);
        $weekendHours = (float)($item['weekend_hours'] ?? 0) + (float)($item['weekend_night_hours'] ?? 0);
        if ($weekendHours > 0) {
            return $this->unknown('Có giờ làm ngày nghỉ. Chưa có ký hiệu tương ứng.');
        }
        $leaveHours = (float)($leave['hours'] ?? 0);
        $storedLeave = (float)($item['paid_leave_hours'] ?? 0) + (float)($item['un_paid_leave_hours'] ?? 0);
        if (!$this->same($leaveHours, $storedLeave)) {
            return $this->unknown('Giờ nghỉ không khớp các ô loại nghỉ.');
        }
        if (
            $type === 'Weekend' && !$logged && !$leave && !$work && !$holidayHours
            && empty($item['shift_id']) && empty($item['is_holiday'])
        ) {
            return $this->unknown('Nghỉ theo lịch, không có ca.', 'off', 'OFF');
        }
        if (
            $type === 'Holiday' && $kind === 'Holiday' && !$logged && !$work && !$holidayHours && $leaveHours > 0
            && (!$item['shift_id'] || $this->same($hours, $leaveHours))
        ) {
            return $this->resolved('Holiday');
        }
        if ($hours <= 0) {
            return $this->unknown('Thiếu giờ chuẩn ca đáng tin cậy.');
        }
        if ($type === 'Holiday' || !empty($item['is_holiday'])) {
            if ($type !== 'Holiday' || !$logged || ($leave && $kind !== 'Holiday')) {
                return $this->unknown('Chưa đủ căn cứ phân biệt nghỉ lễ và làm lễ.');
            }
            if (!$leave && $this->same($holidayHours, $hours)) {
                return $this->resolved('HolidayWork');
            }
            if ($kind === 'Holiday' && $this->same($holidayHours, $hours / 2) && $this->same($leaveHours, $hours / 2)) {
                return $this->pair($item, 'Holiday');
            }

            return $this->unknown('Có log ngày lễ nhưng chưa xác định phần công làm lễ.');
        }
        if ($type !== 'Workday' || $holidayHours) {
            return $this->unknown('Giờ giao ngày nghỉ hoặc loại ngày chưa có ký hiệu tương ứng.');
        }
        if ($leave) {
            if (!isset(self::PAIRS[$kind]) || $kind === 'Holiday') {
                return $this->unknown('Chưa xác nhận ký hiệu của loại nghỉ đã lưu.');
            }
            if ($this->same($leaveHours, $hours) && !$work && !$logged) {
                return $kind === 'Unpaid' ? $this->unknown('Nghỉ không lương cả ca chưa có ký hiệu.')
                    : $this->resolved($kind);
            }
            if ($this->same($leaveHours, $hours / 2)) {
                if (!$logged && !$work && $kind === 'Annual') {
                    return $this->resolved('HalfLeave');
                }
                if ($logged && $this->same($work, $hours / 2)) {
                    return $this->pair($item, $kind);
                }
            }

            return $this->unknown('Giờ làm và giờ nghỉ không đủ xác định phần ca.');
        }
        if (!$logged) {
            return $this->unknown('Thiếu log vào, ra.', 'missing_log');
        }
        if ($this->same($work, $hours)) {
            return $this->resolved('Work');
        }
        if ($this->same($work, $hours / 2)) {
            return $this->pair($item, null);
        }

        return $this->unknown('Giờ làm không khớp một ca hoặc nửa ca.');
    }

    /** Use recorded break boundaries, including overnight timestamps, never a noon cutoff. */
    private function pair(array $item, ?string $leave): array
    {
        $start = $item['break_time_start'] ?? null;
        $end = $item['break_time_end'] ?? null;
        if ($start && $end && $start < $end) {
            if ($item['last_time_out'] <= $start) {
                return $this->resolved($leave ? self::PAIRS[$leave][0] : 'MorningWork');
            }
            if ($item['first_time_in'] >= $end) {
                return $this->resolved($leave ? self::PAIRS[$leave][1] : 'AfternoonWork');
            }
        }

        return $leave ? $this->unknown('Không xác định được thứ tự hai phần ca.') : $this->resolved('HalfWork');
    }

    /** Slots contain totals by leave ID, not a sequence of half shifts. */
    public function buckets(array $item): array
    {
        $entries = [];
        for ($slot = 1; $slot <= 3; $slot++) {
            $id = $item['leave_type_id' . $slot] ?? null;
            $hours = $item['leave_hours' . $slot] ?? null;
            if ($id || (float)$hours > 0) {
                $entries[] = ['id' => $id, 'hours' => $hours] + ($item['leaves'][$id] ?? []);
            }
        }

        return $entries;
    }

    /** Compact cells keep the full legend in one place in the response. */
    private function resolved(string $rule): array
    {
        return ['rule_key' => $rule];
    }

    /** Unresolved cells have no numerical reference values. */
    private function unknown(string $reason, string $state = 'unresolved', ?string $code = null): array
    {
        return ['symbol' => $code, 'resolution_status' => $state, 'reason' => $reason];
    }

    /** Source columns have at most two decimal digits. */
    private function same(float $a, float $b): bool
    {
        return abs($a - $b) < self::EPSILON;
    }
}
