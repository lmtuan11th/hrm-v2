<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\LeaveDurationType;
use App\Service\AttendanceLegacyRoster;
use App\Service\AttendanceLegacyWorkday;
use App\Service\DutyFields;
use DateTimeImmutable;
use RuntimeException;

/** Leave orders intersecting the period, with a distinct daily comparison per employee and type. */
final class AttendanceLeaveReportService extends AttendanceActivityReport
{
    public const DESCRIPTION = 'Đơn giao với kỳ lọc. Tổng hợp theo ngày nghỉ đã duyệt, không tính số dư phép.';
    protected const TABLE = 'leave_days';
    protected const CATALOG = 'leave_types';
    protected const TYPE_NAME = 'name';
    protected const TYPE_FIELDS = 'id code name company_rate insurance_rate remove_holiday';
    protected const STATES = parent::STATES + ['Off' => 'Không có ngày phải nghỉ'];
    private const METRICS = [
        'approved' => 'Ngày duyệt trong kỳ',
        'calculated' => 'Ngày đã tính',
        'unpaid' => 'Ngày chưa ghi nhận',
    ];
    private array $shifts;
    private array $holidayGrades;
    private array $byType = [];
    private int $unknown = 0;
    private AttendanceLegacyRoster $roster;
    private AttendanceLegacyWorkday $workday;

    /** Order and attendance filters. */
    public static function fields(): array
    {
        return [
            'type_id' => 'Loại nghỉ',
            'duration' => 'Thời lượng nghỉ',
            ...self::STAFF_FIELDS,
            'status' => 'Trạng thái đơn',
            'state' => 'Trạng thái tính công',
            'difference' => 'Chênh lệch',
        ];
    }

    /** Use the same duration codes as LeaveDays. */
    protected function choices(): array
    {
        return parent::choices() + [
            'duration' => array_column(LeaveDurationType::options(), 'name', 'id'),
            'difference' => [1 => 'Chỉ có chênh lệch'],
        ];
    }

    /** No personal medical fields, documents or unstructured leave notes are read. */
    protected function prepare(): void
    {
        $this->roster = new AttendanceLegacyRoster();
        $this->workday = new AttendanceLegacyWorkday();
        $fields = 'id work_hours time_start time_end break_time_start break_time_end modified';
        $this->shifts = array_column($this->query('shifts', $fields)->execute()->fetchAll('assoc'), null, 'id');
        $grades = $this->query('att_grade_types', 'id holiday_leave_id')->execute()->fetchAll('assoc');
        $this->holidayGrades = array_column($grades, 'holiday_leave_id', 'id');
        $this->sheet('detail', 'Chi tiết đơn nghỉ', self::STAFF + [
            'position' => 'Chức vụ',
            'code' => 'Mã loại',
            'name' => 'Tên loại nghỉ',
            'start' => 'Từ ngày',
            'end' => 'Đến ngày',
            'duration' => 'Thời lượng',
            'order_days' => 'Ngày toàn đơn',
            'period_days' => 'Ngày thuộc kỳ',
            'calculated' => 'Ngày đã tính',
            'company_rate' => 'Công ty (%)',
            'insurance_rate' => 'Bảo hiểm (%)',
            'status' => 'Trạng thái đơn',
            'state' => 'Tính công',
            'reason' => 'Lý do theo loại nghỉ',
            'note' => 'Ghi chú',
        ]);
        $this->sheet('employees', 'Tổng hợp theo nhân viên');
        $this->sheet('types', 'Tổng hợp theo loại nghỉ', [
            'code' => 'Mã loại',
            'name' => 'Tên loại nghỉ',
            'employees' => 'Nhân viên',
            'orders' => 'Đơn nghỉ',
        ] + self::METRICS);
    }

    /** Read calendars for complete orders, even when only part is selected. */
    protected function batch(array $ids): void
    {
        $fields = 'id code employee_id date_start date_end leave_type_id duration_type status';
        $orders = $this->grouped($this->query('leave_days', $fields)
            ->where(['employee_id IN' => $ids, 'date_start <' => $this->stop, 'date_end >=' => $this->start])
            ->orderByAsc('date_start')->orderByAsc('id'));
        if (!$orders) {
            return;
        }
        $ids = array_keys($orders);
        $from = $this->filters['date_from'];
        $to = $this->filters['date_to'];
        foreach ($orders as $list) {
            foreach ($list as $order) {
                $a = substr($order['date_start'], 0, 10);
                $b = substr($order['date_end'], 0, 10);
                if ((new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days <= 366) {
                    $from = min($from, $a);
                    $to = max($to, $b);
                }
            }
        }
        $this->history->load($ids, ['date_from' => $from, 'date_to' => $to]);
        $start = "$from 00:00:00";
        $stop = "$to 23:59:59";
        $work = $this->grouped($this->query('workdays', 'employee_id work_date workday_type shift_id')
            ->where(['employee_id IN' => $ids, 'work_date >=' => $start, 'work_date <=' => $stop]), 'work_date');
        $holidays = $this->query('holidays', 'holiday_date')
            ->where(['holiday_date >=' => $start, 'holiday_date <=' => $stop])->execute()->fetchAll('assoc');
        $holidays = array_column($holidays, null, 'holiday_date');
        $grades = $this->grouped($this->query('att_grades', 'employee_id date_effective att_grade_type_id')
            ->where(['employee_id IN' => $ids, 'date_effective <=' => $stop])
            ->orderByDesc('date_effective')->orderByDesc('id'));
        $personal = $units = '';
        foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $weekday) {
            $personal .= " {$weekday}_shift_id";
            $units .= " {$weekday}_shift_id1 {$weekday}_shift_id2";
        }
        $rosters = $this->grouped($this->query('rosters', 'employee_id date_start date_end roster_type' . $personal)
            ->where(['employee_id IN' => $ids, 'date_start <=' => $stop])
            ->where(['OR' => ['date_end IS' => null, 'date_end >=' => $start]])->orderByAsc('id'));
        $orgs = $this->history->units();
        $unitRosters = $orgs ? $this->grouped(
            $this->query('org_rosters', 'org_structure_id date_effective' . $units)
                ->where(['org_structure_id IN' => $orgs, 'date_effective <=' => $stop])->orderByAsc('id'),
            null,
            'org_structure_id',
        ) : [];
        $items = $this->items($ids, [
            'break_time_start', 'break_time_end', 'leave_type_id1', 'leave_type_id2', 'leave_type_id3',
            'leave_hours1', 'leave_hours2', 'leave_hours3',
        ]);
        foreach ($orders as $id => $list) {
            $calendar = compact('holidays', 'unitRosters') + [
                'grades' => $grades[$id] ?? [],
                'work' => $work[$id] ?? [],
                'personal' => $rosters[$id] ?? [],
                'items' => $items[$id] ?? [],
            ];
            $coverage = [];
            foreach ($list as $order) {
                if ($order['status'] !== 'Approved') {
                    continue;
                }
                foreach ($this->dates($order, false) as $date) {
                    $coverage[$date][$order['leave_type_id']][] = $order;
                }
            }
            $seen = [];
            foreach ($list as $order) {
                if (
                    $this->matches('status', $order['status']) && $this->matches('duration', $order['duration_type'])
                    && $this->matches('type_id', $order['leave_type_id'])
                ) {
                    $this->project($order, $calendar, $coverage, $seen);
                }
            }
        }
    }

    /** Extremely long legacy intervals keep their in-period projection and an unknown order total. */
    private function dates(array $order, bool $whole): iterable
    {
        $start = substr($order['date_start'], 0, 10);
        $end = substr($order['date_end'], 0, 10);
        if (!$whole) {
            $start = max($this->filters['date_from'], $start);
            $end = min($this->filters['date_to'], $end);
        }
        $last = new DateTimeImmutable($end);
        for ($day = new DateTimeImmutable($start); $day <= $last; $day = $day->modify('+1 day')) {
            yield $day->format('Y-m-d');
        }
    }

    /** Prefer saved work calendars. Explicit OFF is distinct from missing roster data. */
    private function schedule(int $employee, string $date, array $calendar): array
    {
        $saved = $calendar['items'][$date] ?? $calendar['work'][$date] ?? [];
        if ($saved) {
            return $saved;
        }
        $history = $this->history->forDay($employee, $date, true);
        $units = $calendar['unitRosters'][$history['org_structure_id']] ?? [];
        $personal = $calendar['personal'];
        $planned = $this->roster->getShifts($date, $personal, [$history], $units);
        $midnight = "$date 00:00:00";
        if ($planned) {
            return [[
                'shift_id' => $planned[0],
                'workday_type' => isset($calendar['holidays'][$midnight]) ? 'Holiday' : 'Workday',
            ]];
        }
        foreach ($personal as $row) {
            if ($row['date_start'] <= $midnight && (!$row['date_end'] || $row['date_end'] >= $midnight)) {
                return $row['roster_type'] === 'Off' ? [['workday_type' => 'Weekend']] : [];
            }
        }
        foreach ($units as $unit) {
            if ($unit['date_effective'] <= $midnight && $history['date_effective'] <= $midnight) {
                return [['workday_type' => 'Weekend']];
            }
        }

        return [];
    }

    /** Fractions use scheduled work_hours, not paid hours or a universal day length. */
    private function requested(array $order, string $date, array $schedule, bool $removeHoliday): ?float
    {
        if (!$schedule || count($schedule) > 1) {
            return null;
        }
        $row = $schedule[0];
        $kind = $row['workday_type'];
        if ($kind === 'Weekend' || ($kind === 'Holiday' && !$removeHoliday)) {
            return 0;
        }
        if (!in_array($kind, ['Workday', 'Holiday'], true)) {
            return null;
        }
        $duration = $order['duration_type'];
        if ($duration === 'Full') {
            return 1;
        }
        if (in_array($duration, ['FirstHalfShift', 'LastHalfShift'], true)) {
            return 0.5;
        }
        $shift = $this->shifts[$row['shift_id']] ?? null;
        if (
            $duration !== 'MiddleShift' || !$shift || $shift['work_hours'] <= 0
            || (!empty($row['stamp']) && $shift['modified'] > $row['stamp'])
            || substr($order['date_start'], 0, 10) !== substr($order['date_end'], 0, 10)
        ) {
            return null;
        }
        try {
            $times = $this->roster->getShiftTimes($date, $shift);
        } catch (RuntimeException) {
            return null;
        }
        $from = $order['date_start'];
        $to = $order['date_end'];
        $break = $this->workday->overlap(
            $from,
            $to,
            $row['break_time_start'] ?? $times['break_start'],
            $row['break_time_end'] ?? $times['break_end'],
        );

        return $from >= $times['shift_start'] && $to <= $times['shift_end'] && $from <= $to
            ? (strtotime($to) - strtotime($from) - $break) / 3600 / $shift['work_hours'] : null;
    }

    /** Only convert an unambiguous daily bucket with a known shift denominator. */
    private function calculated(array $items, int $type): ?float
    {
        if (count($items) !== 1) {
            return null;
        }
        $item = $items[0];
        $shift = $this->shifts[$item['shift_id']] ?? null;
        $slots = [$item['leave_type_id1'], $item['leave_type_id2'], $item['leave_type_id3']];
        if (count(array_keys($slots, $type)) !== 1) {
            return null;
        }
        $hours = $this->buckets($item, 'leave', 3)[$type] ?? null;
        if (!$shift || $shift['work_hours'] <= 0 || $hours === null) {
            return null;
        }
        if ($item['stamp'] && $shift['modified'] > $item['stamp']) {
            return null;
        }

        return $hours / $shift['work_hours'];
    }

    /** Two complementary half-day orders can override a holiday together. */
    private function holidayOverride(array $order, array $day): bool
    {
        $parts = [];
        foreach ([...array_merge([], ...array_values($day)), $order] as $leave) {
            if (!empty($this->types[$leave['leave_type_id']]['remove_holiday'])) {
                $parts[$leave['duration_type']] = true;
            }
        }

        return isset($parts['Full']) || isset($parts['FirstHalfShift'], $parts['LastHalfShift']);
    }

    /** The engine replaces requests on a holiday only when a holiday leave is configured. */
    private function autoHoliday(array $grades, string $date): bool
    {
        foreach ($grades as $grade) {
            $type = $grade['att_grade_type_id'];
            if ($grade['date_effective'] <= "$date 00:00:00" && array_key_exists($type, $this->holidayGrades)) {
                return !empty($this->holidayGrades[$type]);
            }
        }

        return false;
    }

    /** Keep the request intact and clip the daily contributions to the selected history and dates. */
    private function project(array $order, array $calendar, array $coverage, array &$seen): void
    {
        $id = (int)$order['employee_id'];
        $type = (int)$order['leave_type_id'];
        $approved = $order['status'] === 'Approved';
        $catalog = $this->types[$type] ?? [];
        $whole = (new DateTimeImmutable($order['date_start']))->diff(new DateTimeImmutable($order['date_end']))->days;
        $complete = $whole <= 366;
        $full = $complete ? 0.0 : null;
        $period = 0.0;
        $person = null;
        $units = $positions = $sources = $shared = [];
        $actual = $unpaid = null;
        $uncertain = $open = false;
        foreach ($this->dates($order, $complete) as $date) {
            $schedule = $this->schedule($id, $date, $calendar);
            $override = ($schedule[0]['workday_type'] ?? '') === 'Holiday'
                && (!$this->autoHoliday($calendar['grades'], $date)
                || $this->holidayOverride($order, $coverage[$date] ?? []));
            $amount = $this->requested($order, $date, $schedule, $override);
            $full = $full === null || $amount === null ? null : $full + $amount;
            if ($date < $this->filters['date_from'] || $date > $this->filters['date_to']) {
                continue;
            }
            $current = $this->person($id, $date);
            if (!$current) {
                continue;
            }
            $person = $current;
            $units[$person['department'] ?? 'Chưa xác định'] = true;
            $positions[$person['position'] ?? 'Chưa xác định'] = true;
            $period = $period === null || $amount === null ? null : $period + $amount;
            $items = $calendar['items'][$date] ?? [];
            $saved = $approved ? $this->calculated($items, $type) : null;
            $sameType = $coverage[$date][$type] ?? [];
            $overlap = $approved && count($sameType) > 1;
            if ($overlap) {
                $allSelected = true;
                foreach ($sameType as $related) {
                    if (!$this->matches('duration', $related['duration_type'])) {
                        $allSelected = false;
                        break;
                    }
                }
                $shared[$date] = $allSelected ? $saved : null;
                $uncertain = true;
            } elseif ($saved !== null) {
                $actual = ($actual ?? 0) + $saved;
            }
            if ($amount === null || ($amount > 0 && $saved === null && $items)) {
                $uncertain = true;
            }
            if ($amount > 0 && !$items) {
                $open = true;
            }
            if (!$overlap && $amount !== null && $approved) {
                $unpaid = ($unpaid ?? 0) + max(0, $amount - ($saved ?? 0));
            }
            if ($this->detailKey !== null) {
                $sources[] = [
                    'Đơn' => $order['code'] ?: '#' . $order['id'],
                    'Ngày' => $date,
                    'Bộ phận' => $person['department'],
                    'Ngày đăng ký' => $amount,
                    'Ngày tính theo loại' => $saved,
                    'Kỳ công' => implode(', ', array_unique(array_column($items, 'attendance_month'))),
                    'Ghi chú' => $overlap ? 'Kết quả dùng chung nhiều đơn.' : null,
                ];
            }
        }
        if (!$person) {
            return;
        }
        $state = match (true) {
            !$approved => 'Excluded',
            $uncertain => 'Review',
            $open => 'Uncalculated',
            $period == 0 && $actual === null => 'Off',
            default => 'Calculated',
        };
        $delta = $state === 'Calculated' && $actual !== null ? round($actual - $period, 6) : null;
        if (!$this->passes($state, $delta)) {
            return;
        }
        $person['department'] = implode(' / ', array_keys($units));
        $person['position'] = implode(' / ', array_keys($positions));
        $notes = [];
        if ($shared) {
            $notes[] = 'Chỉ cộng phần chung một lần khi chọn đủ đơn cùng loại trong ngày.';
        }
        if ($uncertain || !$complete) {
            $notes[] = 'Cần kiểm tra lịch, thời lượng hoặc kết quả theo ca.';
        }
        if ($actual !== null && ($open || $uncertain)) {
            $notes[] = 'Cột đã tính chỉ gồm các ngày phân bổ được.';
        }
        if ($delta !== null && $delta != 0) {
            $notes[] = "Chênh lệch $delta ngày.";
        }
        $row = $person + [
            'code' => $catalog['code'] ?? "#$type",
            'name' => $catalog['name'] ?? null,
            'start' => $order['date_start'],
            'end' => $order['date_end'],
            'duration' => LeaveDurationType::labelOf($order['duration_type']),
            'order_days' => $full,
            'period_days' => $period,
            'calculated' => $actual,
            'company_rate' => isset($catalog['company_rate']) ? (float)$catalog['company_rate'] : null,
            'insurance_rate' => isset($catalog['insurance_rate']) ? (float)$catalog['insurance_rate'] : null,
            'status' => DutyFields::LABELS['status'][$order['status']] ?? $order['status'],
            'state' => static::STATES[$state],
            'reason' => $catalog['name'] ?? null,
            'note' => implode(' ', $notes),
        ];
        $this->append('detail', $row, 'leave-' . $order['id'], $sources);
        foreach ($shared as $date => $value) {
            if (isset($seen[$date][$type]) || $value === null) {
                continue;
            }
            $seen[$date][$type] = true;
            $actual = ($actual ?? 0) + $value;
            $this->sum($this->sheets['detail']['totals'], 'calculated', $value);
        }
        $this->unknown += (int)($approved && $uncertain);
        $metrics = ['approved' => $approved ? $period : null, 'calculated' => $actual, 'unpaid' => $unpaid];
        $this->employee($row, $metrics, $type, $metrics['approved']);
        $this->byType[$type] ??= ['code' => $row['code'], 'name' => $row['name'], 'orders' => 0];
        $this->byType[$type]['persons'][$id] = true;
        $this->byType[$type]['orders']++;
        foreach ($metrics as $field => $value) {
            $this->sum($this->byType[$type], $field, $value);
        }
    }

    /** Distinct employee count is not the sum of type-level headcounts. */
    protected function finish(): void
    {
        $this->employees(self::METRICS);
        foreach ($this->byType as $row) {
            $row['employees'] = count($row['persons']);
            $this->append('types', $row);
        }
        $this->sheets['types']['totals']['employees'] = count($this->groups);
        $totals = $this->sheets['employees']['totals'];
        $this->summary = [
            'Nhân viên' => count($this->groups),
            'Đơn nghỉ' => $this->sheets['detail']['total'],
            'Ngày duyệt trong kỳ' => $totals['approved'] ?? null,
            'Ngày đã tính' => $totals['calculated'] ?? null,
            'Ngày chưa ghi nhận' => $totals['unpaid'] ?? null,
            'Đơn duyệt cần đối soát' => $this->unknown,
        ];
    }
}
