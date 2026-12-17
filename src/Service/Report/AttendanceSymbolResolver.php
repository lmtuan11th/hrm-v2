<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Service\AttendanceSymbolService;

/** Interprets saved items only. No calls to the calculation or duty engines. */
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
            ...array_merge(...array_values(self::PAIRS)),
        ], true);
    }

    /** Keep the version ID in each cell and the full metadata once in the report. */
    public function resolve(string $date, array $items, array $snapshots = []): array
    {
        $cell = $this->classify($items, $snapshots);
        if (!isset($cell['rule_key'])) {
            return $cell;
        }
        $version = $this->symbols->getByRuleKey($cell['rule_key'], $date);
        if (!$version) {
            return $cell + $this->unknown('Thiếu phiên bản ký hiệu có hiệu lực cho ' . $cell['rule_key'] . '.');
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
            $rule = match (true) {
                $mask === 0 && $this->same($target, 1) => 'Rest',
                $mask === 1 && $this->same($target, 1.5) => 'WorkRest',
                in_array($mask, [2, 3], true) && $this->same($target, 2) => 'RestWork',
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
