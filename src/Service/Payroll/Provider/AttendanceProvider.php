<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceFormulaRegistry;
use App\Service\DutySnapshot;
use Cake\Database\Connection;

/** Read saved attendance headers, detail and duty snapshots. No attendance calculation is invoked. */
final class AttendanceProvider
{
    private const HEADER = [
        'StdWorkDay' => 'std_work_day', 'RealWorkDay' => 'real_work_day', 'PaidWorkDay' => 'paid_work_day',
        'PaidLeaveHours' => 'paid_leave_hours', 'UnPaidLeaveHours' => 'un_paid_leave_hours',
        'LateHours' => 'late_hours', 'EarlyHours' => 'early_hours', 'LateEarlyCount' => 'late_early_count',
        'NightShiftHours' => 'night_shift_hours', 'WeekendHours' => 'weekend_hours',
        'WeekendNightHours' => 'weekend_night_hours', 'HolidayHours' => 'holiday_hours',
        'HolidayNightHours' => 'holiday_night_hours', 'SickDayTaken' => 'sick_day_taken',
        'SickDayRemain' => 'sick_day_remain', 'AnlDayAvailable' => 'anl_day_available',
        'AnlDayAddin' => 'anl_day_addin', 'AnlDayUsing' => 'anl_day_using', 'AnlDayRemain' => 'anl_day_remain',
    ];
    private const DETAIL = [
        'WorkHours' => 'work_hours', 'WorkPaidHours' => 'work_paid_hours',
        'PaidLeaveHours' => 'paid_leave_hours', 'UnPaidLeaveHours' => 'un_paid_leave_hours',
        'LateMinRound' => 'late_min_round', 'EarlyMinRound' => 'early_min_round',
        'LateEarlyCount' => 'late_early_count', 'NightShiftHours' => 'night_shift_hours',
    ];
    private array $catalogs = [];
    private readonly ?DutySnapshot $duty;
    private readonly bool $trace;

    /** Resolve dimension IDs and optional snapshot capabilities once per report. */
    public function __construct(private readonly Connection $db)
    {
        $schema = $db->getSchemaCollection();
        $this->trace = $schema->describe('attendance_items')->hasColumn(AttendanceFormulaRegistry::RESULT);
        $this->duty = in_array('duty_daily_adjustments', $schema->listTables(), true) ? new DutySnapshot($db) : null;
        foreach (['leave', 'overtime'] as $kind) {
            $rows = $db->selectQuery()->from($kind . '_types')->select(['id', 'code'])
                ->where(['is_deleted' => 0])->execute()->fetchAll('assoc');
            $this->catalogs[$kind] = array_column($rows, 'code', 'id');
        }
    }

    /** Load all relevant rows per batch. Headers with multiple active versions are never merged. */
    public function load(array $ids, string $from, string $to): array
    {
        $fields = ['id', 'employee_id', 'work_history_id', 'attendance_month', ...array_values(self::HEADER)];
        $headers = $this->db->selectQuery()->from('attendances')->select([...$fields, ...$this->slots(6, 8)])
            ->where(Rules::active('attendances'))->where([
                'employee_id IN' => $ids, 'attendance_month >=' => $from,
                'attendance_month <=' => $to . ' 23:59:59',
            ])->execute()->fetchAll('assoc');
        $data = ['headers' => [], 'items' => [], 'duty' => []];
        foreach ($headers as $row) {
            $data['headers'][$row['employee_id']][] = $row;
        }
        if (!$headers) {
            return $data;
        }
        $attendanceIds = array_column($headers, 'id');
        $fields = ['attendance_id', 'attendance_date', 'pregnancy_hours', ...array_values(self::DETAIL)];
        if ($this->trace) {
            $fields[] = AttendanceFormulaRegistry::RESULT;
        }
        $items = $this->db->selectQuery()->from('attendance_items')->select([...$fields, ...$this->slots(3, 4)])
            ->where(Rules::active('attendance_items'))->where(['attendance_id IN' => $attendanceIds])
            ->orderByAsc('attendance_date')->orderByAsc('id')->execute()->fetchAll('assoc');
        foreach ($items as $row) {
            $data['items'][$row['attendance_id']][] = $row;
        }
        $data['duty'] = $this->duty?->load($attendanceIds) ?? [];

        return $data;
    }

    /** Respect the distinct slot counts of the monthly and daily tables. */
    private function slots(int $leave, int $overtime): array
    {
        $fields = [];
        foreach (['leave' => $leave, 'overtime' => $overtime] as $kind => $size) {
            foreach (range(1, $size) as $i) {
                $fields[] = $kind . '_type_id' . $i;
                $fields[] = $kind . '_hours' . $i;
            }
        }

        return $fields;
    }

    /** Keep the stored paid total intact, including any previously applied duty and leave credit. */
    public function populate(array &$context, array $data): void
    {
        $headers = $data['headers'][$context['employee_id']] ?? [];
        $context['attendance'] = null;
        $context['duty'] = [];
        if (!$headers) {
            $context['warnings'][] = 'Chưa có bảng công tháng.';

            return;
        }
        if (count($headers) !== 1) {
            $context['errors'][] = 'Nhiều bảng công đang hoạt động trong tháng. Cần đối soát trước khi sử dụng.';

            return;
        }
        $header = $headers[0];
        $id = $header['id'];
        $items = $data['items'][$id] ?? [];
        $duties = $data['duty'][$id] ?? [];
        $context['attendance'] = [
            'id' => $id, 'work_history_id' => $header['work_history_id'], 'item_count' => count($items),
            'formula_days' => [], 'allocation' => null,
        ];
        if ($context['work_history_id'] && (int)$context['work_history_id'] !== (int)$header['work_history_id']) {
            $context['errors'][] = 'Lịch sử công tác của bảng công khác lịch sử áp dụng trong kỳ.';
        }
        foreach (self::HEADER as $name => $column) {
            $context['variables'][$name] = $header[$column] === null ? null : (string)$header[$column];
        }
        $complete = isset($header['paid_work_day'], $header['real_work_day'], $header['std_work_day']) && $items;
        if (!$complete) {
            $context['warnings'][] = 'Bảng công thiếu tổng công hoặc chi tiết ngày.';
        }
        $this->buckets($context, $header, $items, (bool)$complete);
        foreach ($duties as $date => $rows) {
            foreach ($rows as $row) {
                if ((int)$row['employee_id'] !== $context['employee_id']) {
                    $context['errors'][] = 'Điều chỉnh trực không khớp nhân viên của bảng công.';
                    $context['attendance']['allocation'] = 'conflict';

                    return;
                }
            }
        }
        if ($this->duty && $complete) {
            $summary = DutySnapshot::summary($duties);
            $context['variables']['DutyDays'] = $summary['duty_days'];
            $context['variables']['DutyCount'] = $summary['duty_turns'];
            if (!$this->duty->supportsDirect) {
                unset($context['variables']['DutyDays'], $context['variables']['DutyCount']);
                $context['warnings'][] = 'Snapshot chỉ lưu ra trực, chưa xác định được ngày và ca trực.';
            }
            $context['variables']['DutyAdjustmentDays'] = (string)$summary['duty_adjustment'];
            foreach ($duties as $date => $rows) {
                foreach ($rows as $row) {
                    $context['duty'][] = [
                        'date' => $date, 'turns' => count($row['turns'] ?? []),
                        'kind' => isset($row['duty_rest_id']) ? 'Ra trực' : 'Trực',
                        'adjustment' => (string)$row['adjustment_paid_days'],
                    ];
                }
            }
        } elseif (!$this->duty) {
            $context['warnings'][] = 'Thiếu nguồn điều chỉnh trực đã lưu.';
        }
        if ($items) {
            $this->split($context, $items, $duties);
        }
    }

    /** Use monthly buckets for hours, and distinct stored dates for leave counts. */
    private function buckets(array &$context, array $header, array $items, bool $complete): void
    {
        $totals = $counts = [];
        foreach (['leave' => 6, 'overtime' => 8] as $kind => $size) {
            $prefix = $kind === 'leave' ? 'LeaveHours_' : 'OvertimeHours_';
            foreach (range(1, $size) as $i) {
                $id = $header[$kind . '_type_id' . $i];
                $amount = $header[$kind . '_hours' . $i];
                if (!$id && !$amount) {
                    continue;
                }
                $code = $this->catalogs[$kind][$id] ?? null;
                if (!$code || $amount === null || isset($totals[$prefix . $code])) {
                    $context['warnings'][] = 'Loại ' . $kind . ' thiếu mã, thiếu số giờ hoặc trùng trên bảng công.';
                    $context['invalid_buckets'][$kind] = true;
                    continue;
                }
                $totals[$prefix . $code] = (string)$amount;
            }
        }
        $detail = [];
        foreach ($items as $item) {
            foreach (range(1, 3) as $i) {
                $code = $this->catalogs['leave'][$item['leave_type_id' . $i]] ?? null;
                if ($code && $item['leave_hours' . $i] > 0) {
                    $counts[$code][substr($item['attendance_date'], 0, 10)] = true;
                } elseif ($item['leave_type_id' . $i] && (!$code || $item['leave_hours' . $i] === null)) {
                    $context['invalid_buckets']['leave'] = true;
                }
            }
            foreach (range(1, 4) as $i) {
                $code = $this->catalogs['overtime'][$item['overtime_type_id' . $i]] ?? null;
                if ($code && $item['overtime_hours' . $i] !== null) {
                    $detail[$code] = bcadd($detail[$code] ?? '0', (string)$item['overtime_hours' . $i], 2);
                } elseif ($item['overtime_type_id' . $i]) {
                    $context['invalid_buckets']['overtime'] = true;
                }
            }
        }
        $context['variables'] += $totals;
        if (!$complete) {
            return;
        }
        foreach ($this->catalogs['leave'] as $code) {
            $name = 'LeaveHours_' . $code;
            $count = count($counts[$code] ?? []);
            if (isset($context['invalid_buckets']['leave'])) {
                $context['conflicts'][$name] = 'Dữ liệu loại nghỉ trên bảng công cần đối soát.';
                $context['conflicts']['LeaveCount_' . $code] = $context['conflicts'][$name];
                continue;
            }
            $context['variables'][$name] ??= '0';
            if ($context['variables'][$name] == 0 && $count > 0) {
                $context['conflicts'][$name] = 'Chi tiết có ngày nghỉ nhưng bảng công tháng không có giờ nghỉ.';
                $context['conflicts']['LeaveCount_' . $code] = $context['conflicts'][$name];
            } elseif ($context['variables'][$name] > 0 && $count === 0) {
                $context['conflicts']['LeaveCount_' . $code] = 'Có giờ nghỉ nhưng thiếu chi tiết ngày nghỉ.';
            } else {
                $context['variables']['LeaveCount_' . $code] = $count;
            }
        }
        foreach ($this->catalogs['overtime'] as $code) {
            $name = 'OvertimeHours_' . $code;
            if (isset($context['invalid_buckets']['overtime'])) {
                $context['conflicts'][$name] = 'Dữ liệu loại tăng ca trên bảng công cần đối soát.';
                $context['conflicts']['OvertimeHoursItem_' . $code] = $context['conflicts'][$name];
                continue;
            }
            $context['variables'][$name] ??= '0';
            if (bccomp($context['variables'][$name], $detail[$code] ?? '0', 2) !== 0) {
                $context['conflicts']['OvertimeHoursItem_' . $code] = 'Giờ tăng ca chi tiết khác tổng tháng.';
                if (!isset($totals[$name])) {
                    $context['conflicts'][$name] = 'Chi tiết có tăng ca nhưng bảng công tháng thiếu loại này.';
                }
                continue;
            }
            $context['variables']['OvertimeHoursItem_' . $code] = $detail[$code] ?? '0';
        }
    }

    /** Sum only stored hour/minute fields. Daily paid days need complete trace and reconciliation. */
    private function split(array &$context, array $items, array $duties): void
    {
        $sums = $paid = $dates = [];
        $canSplit = $this->trace && $this->duty !== null && count($context['work_histories']) === 1;
        $pregnancy = null;
        $missingHours = [];
        foreach ($items as $item) {
            $day = substr((string)$item['attendance_date'], 0, 10);
            $trace = $item[AttendanceFormulaRegistry::RESULT] ?? null;
            if ($trace !== null) {
                $context['attendance']['formula_days'][] = ['date' => $day, 'result' => (string)$trace];
            }
            if ($trace === null || isset($dates[$day]) || $item['paid_leave_hours'] > 0) {
                $canSplit = false;
            }
            $dates[$day] = true;
            if ($item['pregnancy_hours'] !== null) {
                $pregnancy = bcadd($pregnancy ?? '0', (string)$item['pregnancy_hours'], 2);
            }
            foreach ($context['salary_periods'] as $period) {
                if ($day < $period['from'] || $day > $period['to']) {
                    continue;
                }
                $index = $period['index'];
                if ($index === null) {
                    $canSplit = false;
                    $context['warnings'][] = 'Có ngày công chưa có mức lương cơ bản hiệu lực.';
                    break;
                }
                foreach (self::DETAIL as $key => $field) {
                    $name = $key . '_' . $index;
                    if ($item[$field] === null) {
                        if (in_array($field, ['work_hours', 'work_paid_hours'], true)) {
                            $missingHours[$name] = true;
                        }
                        continue;
                    }
                    $sums[$name] = bcadd($sums[$name] ?? '0', (string)$item[$field], 2);
                }
                if ($trace !== null) {
                    $total = (string)$trace;
                    foreach ($duties[$day] ?? [] as $duty) {
                        $total = bcadd($total, (string)$duty['adjustment_paid_days'], 6);
                    }
                    $paid[$index] = bcadd($paid[$index] ?? '0', $total, 6);
                }
                break;
            }
            if ($day < $context['date_from'] || $day > $context['date_to']) {
                $canSplit = false;
                $context['warnings'][] = 'Chi tiết công có ngày nằm ngoài tháng lương.';
            }
        }
        $context['variables']['PregnancyHours'] = $pregnancy;
        $context['variables'] += array_diff_key($sums, $missingHours);
        if ($missingHours) {
            $context['warnings'][] = 'Thiếu giờ làm việc hoặc giờ hưởng lương trong chi tiết công.';
        }
        if (array_diff_key($duties, $dates)) {
            $canSplit = false;
        }
        if (count($context['salary_periods']) <= 1) {
            return;
        }
        $total = '0';
        foreach ($paid as $value) {
            $total = bcadd($total, $value, 6);
        }
        $header = $context['variables']['PaidWorkDay'];
        if (
            !$canSplit || $header === null || count($paid) !== count($context['salary_periods'])
            || bccomp($total, $header, 6) !== 0
        ) {
            $context['attendance']['allocation'] = 'conflict';
            $context['warnings'][] = 'Chưa thể phân bổ công hưởng lương theo mức lương. '
                . 'Thiếu kết quả ngày, có ngày nghỉ hoặc tổng chi tiết không khớp bảng công.';

            return;
        }
        $context['attendance']['allocation'] = 'available';
        foreach ($context['salary_periods'] as &$period) {
            $period['paid_days'] = $paid[$period['index']];
        }
        unset($period);
    }
}
