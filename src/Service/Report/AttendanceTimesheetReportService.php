<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Service\AttendanceLegacyWorkday;
use App\Service\AttendanceSymbolService;
use App\Service\DutyEvidenceService;
use App\Service\DutySnapshot;
use Cake\Core\Configure;
use Cake\Database\Connection;
use DateTimeImmutable;

/** One read model for the browser, drill-down and complete workbook. */
final class AttendanceTimesheetReportService
{
    public const COLUMNS = [
        'real_work_days' => 'Công thực tế',
        'leave_days' => 'Nghỉ phép',
        'holiday_days' => 'Nghỉ lễ',
        'holiday_work_days' => 'Làm lễ',
        'deducted_work_days' => 'Công nghỉ theo QĐ trễ, sớm, ra ngoài',
        'leave_previous' => 'Tồn tháng trước',
        'leave_added' => 'Cộng trong tháng',
        'leave_remaining' => 'Còn lại',
        'total_overtime_hours' => 'Tổng giờ tăng ca (OT)',
        'total_work_days' => 'Tổng công',
        ...DutySnapshot::COLUMNS,
    ];
    public const CONTRACTS = [
        'covered' => 'Có HĐ bao phủ cuối kỳ',
        'none' => 'Không thấy HĐ cuối kỳ',
        'multiple' => 'Nhiều HĐ cuối kỳ',
    ];
    public const DUTY_COLUMNS = [
        'turns' => 'Lượt trực xác nhận',
        'nights' => 'Lượt trực đêm',
        'holidays' => 'Lượt trực lễ',
        'hours' => 'Giờ trực có log',
        'rest_days' => 'Ngày ra trực đã tính',
        'adjustment' => 'Công điều chỉnh',
        'days' => 'Số ngày trực',
    ];
    public const STATES = [
        'calculated' => 'Đã tính công',
        'uncalculated' => 'Chưa tính công',
        'missing' => 'Thiếu dữ liệu chi tiết',
        'difference' => 'Có chênh lệch',
        'warning' => 'Có cảnh báo',
    ];
    private const MEASURES = ['work_days', 'leave_days', 'holiday_days', 'holiday_work_days'];
    private AttendanceTimesheetSource $source;
    private AttendanceSymbolResolver $resolver;
    private AttendanceLegacyWorkday $workday;
    private AttendanceSymbolService $symbols;
    private array $legend;

    /** All report queries use the same connection. */
    public function __construct(Connection $connection)
    {
        $this->source = new AttendanceTimesheetSource($connection);
        $this->symbols = new AttendanceSymbolService($connection);
        $this->resolver = new AttendanceSymbolResolver($this->symbols);
        $this->workday = new AttendanceLegacyWorkday();
    }

    /** A null page means all employees. The server always totals the full filtered set. */
    public function build(array $filters, ?int $page = null, int $size = 50): array
    {
        $started = microtime(true);
        $retrieved = date(DATE_ATOM);
        $periods = $groups = $calendars = [];
        $versions = null;
        $leaveLegend = $dutyLegend = [];
        $total = $warned = $uncomputed = 0;
        $sum = $this->emptyTotals();
        $selected = $filters['period'] ?? '';
        $hash = hash_init('sha256');
        foreach ($this->source->employees($filters) as $employee) {
            $key = $employee['from'] . '_' . $employee['to'];
            $periods[$key] = ['date_from' => $employee['from'], 'date_to' => $employee['to']];
            if ($selected !== '' && $selected !== $key) {
                continue;
            }
            if ($selected === '' && count($periods) > 1) {
                continue;
            }
            if ($versions === null) {
                $versions = $this->loadSymbols($employee);
                hash_update($hash, serialize($versions));
            }
            $dates = $calendars[$key] ??= $this->dates($employee['from'], $employee['to']);
            $row = $this->row($employee, $dates);
            if (!$this->matches($row, $filters['state'] ?? '')) {
                continue;
            }
            $unit = $employee['unit'];
            $id = (int)($unit['id'] ?? 0);
            $groups[$id] ??= [
                'org_structure_id' => $id,
                'org_structure_name' => $unit['org_structure_name'] ?? 'Chưa xác định đơn vị',
                'order' => (int)($unit['order_number'] ?? PHP_INT_MAX),
                'summary' => $this->emptyTotals(),
                'rows' => [],
            ];
            $total++;
            $warned += (int)(bool)$row['warnings'];
            $uncomputed += (int)($row['status'] === 'uncalculated');
            $this->accumulate($groups[$id]['summary'], $row['summary']);
            $this->accumulate($sum, $row['summary']);
            hash_update($hash, serialize([$key, $id, $groups[$id]['org_structure_name'], $row]));
            hash_update($hash, serialize([
                $employee['daily'],
                $employee['duty'],
                $employee['dutyDays'],
                $employee['requests'],
                array_intersect_key($employee['workdays'], $employee['requests']),
                $employee['schedule'],
            ]));
            foreach ($row['days'] as $day => $cell) {
                // Only the detail endpoint needs the registrations, already included in the digest.
                unset($row['days'][$day]['overtime']);
                if (!empty($cell['duty']['direct_credit_saved'])) {
                    foreach ($cell['duty']['turns'] ?? [] as $turn) {
                        $this->addDutyLabel(
                            $dutyLegend,
                            trim((string)$turn['duty_type_code']) !== '' ? $turn['duty_type_code'] : '#' . $turn['id'],
                            $turn['duty_type_name'] ?: 'Trực theo lịch #' . $turn['id'],
                        );
                    }
                    if (!empty($cell['combined'])) {
                        $this->addDutyLabel($dutyLegend, $cell['symbol'], $cell['display_label'], true);
                    }
                }
                foreach ($cell['leave_types'] ?? [] as $type) {
                    $leaveLegend[$type['id']] = [
                        'id' => 'leave-' . $type['id'],
                        'source' => 'leave_types',
                        'code' => $type['code'],
                        'label' => $type['name'],
                        'category' => 'Loại nghỉ',
                        'date_effective' => null,
                        'date_expiry' => null,
                    ] + array_fill_keys(self::MEASURES, null);
                }
            }
            $groups[$id]['rows'][] = $row;
        }
        $options = array_values($periods);
        if ($selected === '' && count($options) > 1) {
            return ['choose_period' => true, 'periods' => $options];
        }
        if ($selected !== '' && !isset($periods[$selected])) {
            throw new ApiProblemException('Kỳ không còn phù hợp. Hãy chọn lại kỳ công.', 422);
        }
        $period = $selected !== '' ? $periods[$selected] : ($options[0] ?? null);
        if (!$period) {
            throw new ApiProblemException('Không có nhân viên phù hợp với bộ lọc.', 404);
        }
        $key = $period['date_from'] . '_' . $period['date_to'];
        $period['month'] = $filters['attendance_month'];
        uasort(
            $groups,
            static fn($a, $b) => [$a['order'], $a['org_structure_name']] <=> [$b['order'], $b['org_structure_name']],
        );
        $units = count($groups) - (int)isset($groups[0]);
        $pageSize = $page === null ? max(1, $total) : $size;
        $page = min($page ?? 1, max(1, (int)ceil($total / $pageSize)));
        $offset = ($page - 1) * $pageSize;
        $index = 0;
        $visible = [];
        foreach ($groups as $group) {
            $rows = [];
            foreach ($group['rows'] as $row) {
                $index++;
                if ($index > $offset && $index <= $offset + $pageSize) {
                    $rows[] = ['number' => $index] + $row;
                }
            }
            if ($rows) {
                $group['count'] = count($group['rows']);
                $group['rows'] = $rows;
                $visible[] = $group;
            }
        }

        $legend = $this->catalog($versions, $dutyLegend, $leaveLegend);
        hash_update($hash, serialize($legend));

        return [
            'organization' => (string)Configure::read('App.companyName', Configure::read('App.name', 'HRM')),
            'period' => $period,
            'periods' => $options,
            'dates' => $calendars[$key],
            'legend' => $legend,
            'columns' => self::COLUMNS,
            'duty_columns' => self::DUTY_COLUMNS,
            'groups' => $visible,
            'grand_total' => $sum,
            'filters' => array_filter($filters, static fn($v) => $v !== '' && $v !== [] && $v !== null),
            'metadata' => [
                'retrieved_at' => $retrieved,
                'version' => hash_final($hash),
                'total' => $total,
                'units' => $units,
                'warned' => $warned,
                'uncalculated' => $uncomputed,
                'page' => $page,
                'page_size' => $pageSize,
                'queries' => $this->source->queryCount() + 1,
                'elapsed_ms' => (int)round((microtime(true) - $started) * 1000),
            ],
        ];
    }

    /** Catalog before search. Used historical and combined codes are added only for matching rows. */
    public function legend(string $from, string $to): array
    {
        return $this->catalog($this->symbols->loadForPeriod($from, $to));
    }

    private function catalog(array $versions, array $duty = [], array $leave = []): array
    {
        foreach ($this->source->dutyTypes() as $type) {
            $this->addDutyLabel($duty, $type['code'], $type['duty_type_name']);
        }
        foreach ($versions as &$version) {
            $key = $version['rule_key'];
            $version['category'] = match ($key) {
                'Rest' => 'Ra trực',
                'Holiday', 'HolidayWork' => 'Ngày lễ',
                'WorkRest', 'RestWork', 'RestHoliday', 'RestDuty', 'DayNightDuty', 'WorkDuty' => 'Kết hợp',
                'NightDuty', 'DayDuty', 'MorningDuty', 'AfternoonDuty' => 'Trực',
                'Work', 'MorningWork', 'AfternoonWork', 'HalfWork' => 'Làm việc',
                default => $version['category'],
            };
        }
        unset($version);

        return array_merge($versions, array_values($leave), array_values($duty));
    }

    private function addDutyLabel(array &$entries, string $code, string $label, bool $combined = false): void
    {
        $source = $combined ? 'combined' : 'duty_types';
        $id = $source . '-' . hash('sha256', serialize([$code, $label]));
        $entries[$id] = [
            'id' => $id,
            'source' => $source,
            'code' => $code,
            'label' => $label,
            'category' => $combined ? 'Kết hợp' : 'Trực',
            'date_effective' => null,
            'date_expiry' => null,
        ] + array_fill_keys(self::MEASURES, null);
    }

    /** Detail uses the same period, filters and grouping, limited to one authorized employee. */
    public function detail(array $filters, string $date): array
    {
        foreach ($this->source->employees($filters) as $employee) {
            if (
                $date < $employee['from'] || $date > $employee['to']
                || ($filters['period'] && $filters['period'] !== $employee['from'] . '_' . $employee['to'])
            ) {
                break;
            }
            $this->loadSymbols($employee);
            $row = $this->row($employee, $this->dates($employee['from'], $employee['to']));
            if (!$this->matches($row, $filters['state'] ?? '')) {
                break;
            }
            $cell = $row['days'][$date];
            $overtime = $cell['overtime'] ?? $this->overtimeDay($employee, $date);
            unset($cell['overtime']);

            return [
                'employee_name' => $row['employee_name'],
                'employee_code' => $row['employee_code'],
                'date' => $date,
                'cell' => $cell,
                'reference' => $this->legend[$cell['symbol_version_id'] ?? 0] ?? null,
                'items' => $employee['daily'][$date] ?? [],
                'overtime' => $overtime,
                'snapshots' => $employee['duty'][$date] ?? [],
                'turns' => $employee['dutyDays'][$date]['turns'] ?? [],
                'rests' => $employee['dutyDays'][$date]['rests'] ?? [],
                'workdays' => $employee['workdays'][$date] ?? [],
                'requests' => $employee['requests'][$date] ?? [],
                'warnings' => $row['warnings'],
            ];
        }

        throw new ApiProblemException('Không tìm thấy ngày công trong phạm vi báo cáo.', 404);
    }

    /** Only one selected period can contribute rows to a report. */
    private function loadSymbols(array $employee): array
    {
        $versions = $this->symbols->loadForPeriod($employee['from'], $employee['to']);
        $this->legend = array_column($versions, null, 'id');

        return $versions;
    }

    /** Include month in every key, even for a regular calendar month. */
    private function dates(string $from, string $to): array
    {
        $days = [];
        $last = new DateTimeImmutable($to);
        for ($day = new DateTimeImmutable($from); $day <= $last; $day = $day->modify('+1 day')) {
            $weekday = (int)$day->format('w');
            $days[] = [
                'date' => $day->format('Y-m-d'),
                'day' => $day->format('d/m'),
                'weekday' => $weekday ? 'T' . ($weekday + 1) : 'CN',
            ];
        }

        return $days;
    }

    /** Data-state criteria may overlap, for example a calculated but incomplete attendance. */
    private function matches(array $row, string $state): bool
    {
        return match ($state) {
            'calculated', 'uncalculated' => $row['status'] === $state,
            'missing' => $row['missing'],
            'difference' => $row['differences'] !== [],
            'warning' => $row['warnings'] !== [],
            default => true,
        };
    }

    /** The persisted result wins, even when the current employment dates disagree. */
    private function cell(array $employee, string $date): array
    {
        $items = $employee['daily'][$date] ?? [];
        $snapshots = $employee['duty'][$date] ?? [];
        $workdays = $employee['workdays'][$date] ?? [];
        $requests = $employee['requests'][$date] ?? [];
        if (
            $items || $snapshots || ($requests && !$employee['duplicates']
            && !$this->workday->notEmployed($employee['person'], $date))
        ) {
            return $this->resolver->resolve(
                $date,
                $items,
                $snapshots,
                $requests,
                $workdays,
                $employee['schedule'][$date] ?? null,
            );
        }
        [$state, $label] = match (true) {
            $employee['duplicates'] => ['duplicate', 'Trùng bảng công'],
            $this->workday->notEmployed($employee['person'], $date) => ['outside', 'Ngoài thời gian làm việc'],
            $date > date('Y-m-d') => ['future', 'Ngày tương lai'],
            !$employee['header'] && !$workdays => ['unanalyzed', 'Chưa có phân tích ngày và bảng công'],
            !$employee['header'] => ['uncalculated', 'Đã có ngày công, chưa tính công'],
            default => ['missing', 'Thiếu chi tiết trong bảng công'],
        };

        return ['symbol' => null, 'resolution_status' => $state, 'reason' => $label];
    }

    /** Each numeric slot stores hours for one type, with no rate conversion. */
    private function overtimeSlots(array $row, string $prefix, array $catalog): array
    {
        $slots = [];
        for ($slot = 1; $slot <= 4; $slot++) {
            $typeId = $row['overtime_type_id' . $slot] ?? null;
            $hours = $row[$prefix . $slot] ?? null;
            if ($typeId === null && $hours === null) {
                continue;
            }
            $slots[] = [
                'slot' => $slot,
                'type_id' => $typeId,
                'type' => $catalog[$typeId] ?? null,
                'hours' => $hours === null ? null : (float)$hours,
            ];
        }

        return $slots;
    }

    /** Keep registrations separate from persisted hours. A time interval alone cannot establish worked OT. */
    private function overtimeDay(array $employee, string $date): array
    {
        $catalog = $employee['overtimeTypes'];
        $items = $employee['daily'][$date] ?? [];
        $entries = $counted = $warnings = [];
        foreach ($items as $item) {
            foreach ($this->overtimeSlots($item, 'overtime_hours', $catalog) as $slot) {
                $counted[] = ['item_id' => $item['id']] + $slot;
            }
        }
        $hours = $items ? array_sum(array_column($counted, 'hours')) : null;
        $approved = 0.0;
        foreach ($employee['overtimes'][$date] ?? [] as $entry) {
            $slots = $this->overtimeSlots($entry, 'register_hours', $catalog);
            $registered = array_filter(array_column($slots, 'hours'), static fn($h) => $h !== null);
            $requested = $registered ? array_sum($registered) : null;
            $entries[] = [
                'id' => $entry['id'],
                'work_date' => $entry['work_date'],
                'in_time' => $entry['in_time'],
                'out_time' => $entry['out_time'],
                'status' => $entry['status'],
                'registered_hours' => $requested,
                'approved_hours' => $entry['approved_hours'] === null ? null : (float)$entry['approved_hours'],
                'groups' => $slots,
            ];
            if (
                !$slots || count($registered) !== count($slots)
                || in_array(null, array_column($slots, 'type_id'), true)
            ) {
                $warnings[] = 'Thiếu loại hoặc số giờ đăng ký tăng ca.';
            }
            if ($items && !in_array($entry['work_date'], array_column($items, 'attendance_date'), true)) {
                $warnings[] = 'Mốc ngày đăng ký OT chưa khớp chi tiết ngày công đã lưu.';
            }
            if (strcasecmp((string)$entry['status'], 'Approved') !== 0) {
                continue;
            }
            if (!$entry['in_ot_period']) {
                $warnings[] = 'Ngày đăng ký nằm ngoài kỳ OT của phương thức tính công.';
                continue;
            }
            if ((float)$entry['approved_hours'] <= 0) {
                $warnings[] = 'Đơn tăng ca đã duyệt chưa có số giờ duyệt dương.';
                continue;
            }
            $approved += (float)$entry['approved_hours'];
        }
        if ($approved > 0 && ($hours === null || abs($hours - $approved) > 0.000001)) {
            $warnings[] = 'Giờ tăng ca đã duyệt chưa khớp giờ đã tính. Kiểm tra đăng ký và lần tính công gần nhất.';
        }

        return [
            'registrations' => $entries,
            'counted' => $counted,
            'total_overtime_hours' => $hours,
            'actual_hours' => null,
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /** A single monthly header owns the official total. Never add its slots to the daily slots. */
    private function overtimeTotal(?array $header, float $daily, array &$warnings, array &$differences): ?float
    {
        if ($header === null) {
            return null;
        }
        $slots = [];
        for ($i = 1; $i <= 8; $i++) {
            if ($header['overtime_hours' . $i] !== null) {
                $slots[] = (float)$header['overtime_hours' . $i];
            }
        }
        if (!$slots && $daily > 0) {
            $warnings[] = 'Bảng tổng thiếu giờ OT. Hiển thị tổng giờ đã lưu trong chi tiết kỳ.';

            return $daily;
        }
        $total = array_sum($slots);
        $this->compare($differences, 'Giờ tăng ca trên bảng tổng và chi tiết', $total, $daily);

        return $total;
    }

    /** Preserve official days and compare only supported measures, not late counts or payroll coefficients. */
    private function row(array $employee, array $dates): array
    {
        $header = $employee['header'];
        $person = $employee['person'];
        $warnings = $employee['warnings'];
        $status = $employee['duplicates'] ? 'duplicate' : ($header ? 'calculated' : 'uncalculated');
        if (!$header && !$employee['duplicates']) {
            $warnings[] = 'Chưa tính công.';
        }
        $days = $differences = [];
        $reference = array_fill_keys(self::MEASURES, 0);
        $missing = $header && !$employee['daily'];
        $unresolved = 0;
        $displayOnly = false;
        $counted = 0;
        $itemTotals = array_fill_keys([
            'paid_leave_hours', 'un_paid_leave_hours', 'holiday_hours', 'holiday_night_hours',
        ], 0);
        $addition = ($employee['grade']['method_count_type'] ?? '') === 'Addition' ? 0.0 : null;
        $hasDailyResult = false;
        $real = 0;
        $dailyOvertime = 0.0;
        foreach ($dates as $column) {
            $date = $column['date'];
            $cell = $this->cell($employee, $date);
            if (isset($employee['dutyDays'][$date]) || isset($employee['duty'][$date])) {
                $cell = $this->resolver->withDuty(
                    $date,
                    $cell,
                    $employee['dutyDays'][$date] ?? [],
                    $employee['daily'][$date] ?? [],
                    $employee['duty'][$date] ?? [],
                    (bool)$header,
                );
            }
            $ot = $this->overtimeDay($employee, $date);
            $cell['total_overtime_hours'] = $ot['total_overtime_hours'];
            $dailyOvertime += $ot['total_overtime_hours'] ?? 0;
            if ($ot['registrations'] || $ot['counted']) {
                $cell['overtime'] = $ot;
            }
            foreach ($ot['warnings'] as $warning) {
                $cell['warnings'][] = $warning;
            }
            $days[$date] = $cell;
            $state = $cell['reference_status'] ?? $cell['resolution_status'];
            foreach ($cell['warnings'] ?? [] as $warning) {
                $warnings[] = $date . ' · ' . $warning;
            }
            if ($state === 'outside') {
                continue;
            }
            if ($state === 'missing' || ($header && !isset($employee['daily'][$date]) && $state !== 'future')) {
                $missing = true;
            }
            if ($state === 'resolved') {
                $counted++;
                foreach (self::MEASURES as $field) {
                    $value = $this->legend[$cell['symbol_version_id']][$field];
                    $reference[$field] = round($reference[$field] + $value, 6);
                }
            } elseif ($state === 'off') {
                $counted++;
            } elseif (isset($cell['leave_types'])) {
                $displayOnly = true;
            } else {
                $unresolved++;
            }
            foreach ($employee['daily'][$date] ?? [] as $item) {
                if ($addition !== null && $item['workday_type'] !== 'Weekend') {
                    if (isset($item['paid_work_day_formula_result'])) {
                        $hasDailyResult = true;
                        $addition += (float)$item['paid_work_day_formula_result'];
                    } else {
                        $addition = $item['paid_hours'] > 0 && $item['work_paid_hours'] !== null
                            ? $addition + $item['work_paid_hours'] / $item['paid_hours'] : null;
                    }
                }
                foreach ($itemTotals as $field => $sum) {
                    $itemTotals[$field] += (float)$item[$field];
                }
                $real += (int)(($item['work_hours'] + $item['weekend_hours'] + $item['weekend_night_hours']
                    + $item['holiday_hours'] + $item['holiday_night_hours']) > 0);
            }
        }
        if ($missing) {
            $warnings[] = 'Thiếu chi tiết trong kỳ.';
        }
        $outside = array_diff_key($employee['daily'] + $employee['duty'], $days);
        if ($outside) {
            $warnings[] = 'Có dữ liệu ngoài kỳ phục dựng. Cần xác nhận kỳ gốc.';
        }
        if ($header && $unresolved) {
            $warnings[] = "$unresolved ngày chưa xác định được ký hiệu.";
        }
        $complete = $counted && !$unresolved && !$outside && !$missing && !$displayOnly;
        $summary = [
            'real_work_days' => $header['real_work_day'] ?? null,
            'leave_days' => $header['anl_day_using'] ?? null,
            'holiday_days' => $complete ? $reference['holiday_days'] : null,
            'holiday_work_days' => $complete ? $reference['holiday_work_days'] : null,
            'deducted_work_days' => null,
            'leave_previous' => $header['previous_remain'] ?? null,
            'leave_added' => $header['anl_day_addin'] ?? null,
            'leave_remaining' => $header['anl_day_remain'] ?? null,
            'total_overtime_hours' => $this->overtimeTotal($header, $dailyOvertime, $warnings, $differences),
            'total_work_days' => $header['paid_work_day'] ?? null,
            ...($header ? DutySnapshot::summary(array_intersect_key($employee['duty'], $days))
                : array_fill_keys(array_keys(DutySnapshot::COLUMNS), null)),
        ];
        $summary = array_map(static fn($v) => $v === null ? null : (float)$v, $summary);
        if ($header && !$outside && $employee['daily']) {
            $this->compare($differences, 'Công thực tế và số dòng có giờ', $summary['real_work_days'], $real);
            foreach ($itemTotals as $field => $value) {
                $this->compare($differences, $field, $header[$field], $value);
            }
        }
        if ($complete) {
            $this->compare(
                $differences,
                'Công thực tế và ký hiệu',
                $summary['real_work_days'],
                $reference['work_days'],
            );
            $this->compare($differences, 'Phép năm và ký hiệu', $header['anl_day_using'], $reference['leave_days']);
            $this->compare(
                $differences,
                'Tổng công và bốn thành phần tham chiếu',
                $summary['total_work_days'],
                array_sum($reference),
            );
        }
        if (
            isset(
                $header['previous_remain'],
                $header['anl_day_addin'],
                $header['anl_day_using'],
                $header['anl_day_remain'],
            )
        ) {
            $this->compare(
                $differences,
                'Số dư phép trước điều chỉnh',
                $header['anl_day_remain'],
                $header['previous_remain'] + $header['anl_day_addin'] - $header['anl_day_using'],
            );
        }
        foreach ($employee['duty'] as $snapshots) {
            foreach ($snapshots as $snapshot) {
                if ($addition !== null) {
                    $addition += (float)$snapshot['adjustment_paid_days'];
                }
                if ($snapshot['tracking_only']) {
                    $this->compare($differences, 'Chỉ ghi nhận trực ' . $snapshot['work_date'], $snapshot['adjustment_paid_days'], 0);
                    continue;
                }
                $this->compare(
                    $differences,
                    'Công trực ' . $snapshot['work_date'],
                    isset($snapshot['employee_duty_id'])
                        ? max((float)$snapshot['base_paid_days'], (float)$snapshot['target_paid_days'])
                        : $snapshot['target_paid_days'],
                    $snapshot['base_paid_days'] + $snapshot['adjustment_paid_days'],
                );
            }
        }
        // Paid leave hours alone cannot reconstruct the historical company rate.
        if (
            $addition !== null && !$outside && !$missing && $employee['daily']
            && (float)($header['paid_leave_hours'] ?? 0) === 0.0 && $itemTotals['paid_leave_hours'] == 0
        ) {
            $this->compare(
                $differences,
                'Công hưởng và chi tiết Addition',
                $summary['total_work_days'],
                $hasDailyResult ? round($addition, 2) : $addition,
            );
        }
        if ($differences) {
            $warnings[] = 'Có chênh lệch đối soát.';
        }

        return [
            'employee_id' => (int)$person['id'],
            'employee_code' => $person['code'],
            'employee_name' => $person['employee_name'],
            'contract_status_label' => self::CONTRACTS[$employee['contract']],
            'status' => $status,
            'days' => $days,
            'summary' => $summary,
            'duty_summary' => $this->dutySummary($employee, $days),
            'reference' => $counted ? $reference : null,
            'reference_complete' => $complete,
            'anl_day_available' => $header['anl_day_available'] ?? null,
            'missing' => $missing,
            'warnings' => $warnings,
            'differences' => $differences,
        ];
    }

    /** Counts and signed adjustments are informational. Never add them to the paid header. */
    private function dutySummary(array $employee, array $days): array
    {
        $totals = array_fill_keys(array_keys(self::DUTY_COLUMNS), null);
        $hoursKnown = true;
        foreach ($days as $date => $cell) {
            $snapshots = $employee['duty'][$date] ?? [];
            foreach ($snapshots as $snapshot) {
                $totals['adjustment'] = round(($totals['adjustment'] ?? 0) + $snapshot['adjustment_paid_days'], 2);
                if (isset($snapshot['employee_duty_id'])) {
                    continue;
                }
                // Legacy requests can share a date. Only the source of this adjustment determines its rest type.
                $rests = array_column($cell['duty']['rests'] ?? [], null, 'id');
                $rest = $rests[$snapshot['duty_rest_id']] ?? null;
                if (
                    (int)$snapshot['worked_mask'] !== DutyEvidenceService::DAY
                    && (int)($snapshot['rest_type'] ?? $rest['rest_type'] ?? -1) !== 0
                ) {
                    $totals['rest_days'] = ($totals['rest_days'] ?? 0) + 1;
                }
            }
            if (empty($cell['duty']['verified'])) {
                continue;
            }
            $totals['days'] = ($totals['days'] ?? 0) + 1;
            $item = $employee['daily'][$date][0] ?? [];
            foreach ($cell['duty']['turns'] as $turn) {
                $totals['turns'] = ($totals['turns'] ?? 0) + 1;
                $totals['nights'] = ($totals['nights'] ?? 0)
                    + (int)(bool)($turn['verified_mask'] & DutyEvidenceService::NIGHT);
                $totals['holidays'] = ($totals['holidays'] ?? 0)
                    + (int)(($item['workday_type'] ?? '') === 'Holiday' || !empty($item['is_holiday']));
                $hoursKnown = $hoursKnown && $turn['hours'] !== null;
                $totals['hours'] = $hoursKnown ? round(($totals['hours'] ?? 0) + $turn['hours'], 2) : null;
            }
        }

        return $totals;
    }

    /** Compare DECIMAL values before formatting them for display. */
    private function compare(array &$differences, string $label, mixed $stored, float $reference): void
    {
        if ($stored === null) {
            return;
        }
        $delta = (float)$stored - $reference;
        if (abs($delta) > 0.000001) {
            $differences[] = [
                'label' => $label,
                'source' => (float)$stored,
                'reference' => round($reference, 6),
                'delta' => round($delta, 6),
            ];
        }
    }

    /** Unknown measures remain blank even on the total row. */
    private function emptyTotals(): array
    {
        return array_fill_keys(array_keys(self::COLUMNS), null);
    }

    /** Aggregate available values once, without adding the department subtotals. */
    private function accumulate(array &$sum, array $row): void
    {
        foreach ($row as $field => $value) {
            if ($value !== null) {
                $sum[$field] = round(($sum[$field] ?? 0) + $value, 6);
            }
        }
    }
}
