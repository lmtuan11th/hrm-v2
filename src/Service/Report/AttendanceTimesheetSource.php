<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Enum\LeaveDurationType;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceLegacyGrade;
use App\Service\AttendanceLegacyPeriod;
use App\Service\AttendanceLegacyRoster;
use App\Service\DutyEvidenceService;
use App\Service\DutySnapshot;
use Cake\Database\Connection;
use Cake\Database\Query\SelectQuery;
use DateTimeImmutable;
use Generator;

/** Bounded reads on the Attendance connection. No payroll fields or personal profile data. */
final class AttendanceTimesheetSource
{
    private int $queries = 0;
    private array $leaveCodes;

    /** Consumer-approved codes, independent of the IDs in any one installation. */
    public function __construct(private readonly Connection $db)
    {
        $this->leaveCodes = (require CONFIG . 'attendance_report.php')['leave_codes'];
    }

    /** Count executed data statements, excluding authorization and option lists. */
    public function queryCount(): int
    {
        return $this->queries;
    }

    public function dutyTypes(): array
    {
        $this->queries++;

        return $this->query('duty_types', 'id code duty_type_name')->where(['is_active' => 1])
            ->orderByAsc('id')->execute()->fetchAll('assoc');
    }

    /** Read scalar projections without creating ORM associations for unrelated catalogs. */
    private function query(string $table, string $columns): SelectQuery
    {
        return $this->db->selectQuery()->from($table)->select(explode(' ', $columns))->where(Rules::active($table));
    }

    /** Group small batches in PHP so that joins cannot multiply leave, shift or duty rows. */
    private function grouped(SelectQuery $query, string $key, ?string $date = null): array
    {
        $this->queries++;
        $rows = [];
        foreach ($query->execute()->fetchAll('assoc') as $row) {
            if ($date) {
                $rows[$row[$key]][substr((string)$row[$date], 0, 10)][] = $row;
            } else {
                $rows[$row[$key]][] = $row;
            }
        }

        return $rows;
    }

    /** Include the last assignment before the range, not the entire history of each employee. */
    private function effective(string $table, string $fields, array $ids, string $start, string $stop): array
    {
        $previous = $this->db->selectQuery()->from(['prior' => $table]);
        $previous->select([$previous->func()->max('prior.date_effective')])
            ->where(Rules::active('prior'))
            ->where(['prior.date_effective <' => $start])
            ->where("prior.employee_id = $table.employee_id");
        if ($table === 'att_grades') {
            $previous->where(['prior.att_grade_type_id >' => 0]);
        }
        $query = $this->query($table, 'id employee_id date_effective ' . $fields)
            ->where(['employee_id IN' => $ids, 'date_effective <' => $stop])
            ->where(['OR' => ['date_effective >=' => $start, 'date_effective' => $previous]])
            ->orderByDesc('date_effective');

        return $this->grouped($query, 'employee_id');
    }

    /** Yield each employee once, even when the monthly header is absent or duplicated. */
    public function employees(array $filters): Generator
    {
        $this->queries = 0;
        $formulaColumn = $this->db->getSchemaCollection()->describe('attendance_items')
            ->hasColumn('paid_work_day_formula_result') ? ' paid_work_day_formula_result' : '';
        $month = $filters['attendance_month'];
        $first = new DateTimeImmutable($month . '-01');
        $prior = $first->modify('-1 month')->format('Y-m-d 00:00:00');
        $next = $first->modify('+1 month')->format('Y-m-d 00:00:00');
        $start = $first->format('Y-m-d 00:00:00');
        $query = $this->query('employees', 'id code employee_name date_employment date_quit');
        if (!empty($filters['employee_id'])) {
            $query->where(['id' => $filters['employee_id']]);
        }
        $keyword = $filters['keyword'] ?? '';
        if ($keyword !== '') {
            $match = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => ['code LIKE' => $match, 'employee_name LIKE' => $match]]);
        }
        $inMonth = $this->query('attendances', 'employee_id')
            ->where(['attendance_month >=' => $start, 'attendance_month <' => $next]);
        $query->where(['OR' => [
            ['id IN' => $inMonth],
            ['AND' => [
                ['OR' => ['date_employment IS' => null, 'date_employment <' => $next]],
                ['OR' => ['date_quit IS' => null, 'date_quit >' => $prior]],
            ]],
        ]]);
        $this->queries++;
        $people = $query->orderByAsc('code')->orderByAsc('id')->execute()->fetchAll('assoc');
        $this->queries++;
        $types = $this->query(
            'att_grade_types',
            'id w_from w_end w_deposit l_from l_end ot_from ot_end business_leave_id holiday_leave_id '
            . 'miss_in_out_leave_id method_count_type tracking_method_type modified',
        )->execute()->fetchAll('assoc');
        $this->queries++;
        $shifts = array_column($this->query('shifts', 'id shift_name work_hours paid_hours modified')
            ->execute()->fetchAll('assoc'), null, 'id');
        $this->queries++;
        $leaves = array_column($this->query('leave_types', 'id name code remove_holiday modified')
            ->execute()->fetchAll('assoc'), null, 'id');
        // Keep labels for archived types. The current rate is informational, never a payroll snapshot.
        $this->queries++;
        $overtimeTypes = array_column($this->db->selectQuery()->from('overtime_types')
            ->select(['id', 'code', 'overtime_type_name', 'overtime_type', 'overtime_rate', 'is_deleted'])
            ->execute()->fetchAll('assoc'), null, 'id');
        $this->queries++;
        $units = array_column($this->query('org_structures', 'id org_structure_name order_number')
            ->execute()->fetchAll('assoc'), null, 'id');
        $defaultPeriod = (new AttendanceLegacyPeriod())->build($month, []);
        $selector = new AttendanceLegacyGrade();
        $snapshotReader = new DutySnapshot($this->db);
        $evidence = new DutyEvidenceService();
        foreach (array_chunk($people, 100) as $batch) {
            $ids = array_column($batch, 'id');
            $previous = $this->grouped(
                $this->query('attendances', 'employee_id anl_day_remain')
                ->where(['attendance_month >=' => $prior, 'attendance_month <' => $start, 'employee_id IN' => $ids]),
                'employee_id',
            );
            $headers = $this->grouped($this->query(
                'attendances',
                'id employee_id work_history_id real_work_day paid_work_day anl_day_available anl_day_addin '
                . 'anl_day_using anl_day_remain paid_leave_hours un_paid_leave_hours holiday_hours '
                . 'holiday_night_hours created modified '
                . 'overtime_hours1 overtime_hours2 overtime_hours3 overtime_hours4 '
                . 'overtime_hours5 overtime_hours6 overtime_hours7 overtime_hours8',
            )->where([
                'attendance_month >=' => $start,
                'attendance_month <' => $next,
                'employee_id IN' => $ids,
            ]), 'employee_id');
            $assignments = $this->effective('att_grades', 'att_grade_type_id modified', $ids, $prior, $next);
            $periods = $selected = [];
            foreach ($ids as $id) {
                $selected[$id] = $selector->available($month, [$id], $assignments[$id] ?? [], $types)[$id] ?? null;
                $periods[$id] = $selected[$id]['period'] ?? $defaultPeriod;
            }
            [$requestsByEmployee, $leaveRanges] = $this->requests($periods, $leaves);
            $firstDate = min(array_column($periods, 'attendance_from'));
            $lastDate = max(array_column($periods, 'attendance_to'));
            $registrations = $this->grouped($this->query(
                'overtimes',
                'id employee_id work_date in_time out_time status approved_hours '
                . 'register_hours1 register_hours2 register_hours3 register_hours4 '
                . 'overtime_type_id1 overtime_type_id2 overtime_type_id3 overtime_type_id4',
            )->where([
                'employee_id IN' => $ids,
                'work_date >=' => $firstDate,
                'work_date <=' => $lastDate,
            ])->orderByAsc('id'), 'employee_id', 'work_date');
            $assignmentsByEmployee = $evidence->load(
                $this->db,
                $ids,
                substr($firstDate, 0, 10),
                substr($lastDate, 0, 10),
                plansOnly: $snapshotReader->supportsDirect,
            );
            $this->queries += 2;
            $conflicts = $this->dutyConflicts(array_keys($assignmentsByEmployee), $firstDate, $lastDate);
            $fields = 'org_structure_id location_id employee_type_id date_expiry';
            $histories = $this->effective('work_histories', $fields, $ids, $prior, $next);
            $linked = [];
            $attendanceIds = [];
            foreach ($headers as $rows) {
                if (count($rows) === 1) {
                    $attendanceIds[] = $rows[0]['id'];
                    if ($rows[0]['work_history_id']) {
                        $linked[] = $rows[0]['work_history_id'];
                    }
                }
            }
            $byId = $linked ? $this->grouped($this->query('work_histories', 'id employee_id ' . $fields)
                ->where(['id IN' => $linked, 'employee_id IN' => $ids]), 'id') : [];
            $contracts = $this->grouped($this->query('contracts', 'employee_id date_start date_end')
                ->where(['employee_id IN' => $ids, 'date_start <' => $next])
                ->where(['OR' => ['date_end IS' => null, 'date_end >=' => $prior]]), 'employee_id');
            $days = $this->grouped(
                $this->query(
                    'workdays',
                    'id employee_id work_date status data_type workday_type shift_id created modified '
                    . 'leave_type_id in_time out_time in_time_root out_time_root '
                    . 'work_hours holiday_hours holiday_night_hours weekend_hours weekend_night_hours',
                )->where(['employee_id IN' => $ids, 'work_date >=' => $prior, 'work_date <' => $next])
                    ->orderByAsc('id'),
                'employee_id',
                'work_date',
            );
            $items = $adjustments = [];
            if ($attendanceIds) {
                $items = $this->grouped($this->query(
                    'attendance_items',
                    'id attendance_id attendance_date workday_type shift_id first_time_in last_time_out '
                    . 'break_time_start break_time_end work_hours work_paid_hours paid_leave_hours un_paid_leave_hours '
                    . 'holiday_hours holiday_night_hours weekend_hours weekend_night_hours is_holiday '
                    . 'late_min early_min late_min_round early_min_round leave_type_id1 leave_type_id2 leave_type_id3 '
                    . 'leave_hours1 leave_hours2 leave_hours3 '
                    . 'overtime_type_id1 overtime_type_id2 overtime_type_id3 overtime_type_id4 '
                    . 'overtime_hours1 overtime_hours2 overtime_hours3 overtime_hours4' . $formulaColumn,
                )->where(['attendance_id IN' => $attendanceIds])->orderByAsc('id'), 'attendance_id', 'attendance_date');
                $adjustments = $snapshotReader->load($attendanceIds);
                $this->queries++;
            }

            $unscheduled = [];
            foreach ($requestsByEmployee as $id => $dates) {
                $key = $headers[$id][0]['id'] ?? 0;
                $gaps = array_diff_key($dates, $days[$id] ?? [], $items[$key] ?? []);
                if ($gaps) {
                    $unscheduled[$id] = array_keys($gaps);
                }
            }
            $calendar = $this->calendar($unscheduled, $histories, $prior, $next);
            foreach ($batch as $person) {
                $id = (int)$person['id'];
                $duplicates = count($headers[$id] ?? []) > 1;
                $header = $duplicates ? null : ($headers[$id][0] ?? null);
                if ($header) {
                    $header['previous_remain'] = count($previous[$id] ?? []) === 1
                        ? $previous[$id][0]['anl_day_remain'] : null;
                }
                $assignment = $selected[$id];
                $period = $periods[$id];
                $to = substr($period['attendance_to'], 0, 10);
                $from = substr($period['attendance_from'], 0, 10);
                if (
                    !$header && !$duplicates && (($person['date_quit'] && substr($person['date_quit'], 0, 10) <= $from)
                    || ($person['date_employment'] && substr($person['date_employment'], 0, 10) > $to))
                ) {
                    continue;
                }
                $history = null;
                $warnings = [];
                if ($duplicates) {
                    $warnings[] = 'Nhiều bảng công cùng tháng. Không chọn hoặc cộng các bảng trùng.';
                } elseif ($header && $header['work_history_id']) {
                    $history = $byId[$header['work_history_id']][0] ?? null;
                    if ((int)($history['employee_id'] ?? 0) !== $id) {
                        $history = null;
                    }
                } else {
                    $matches = array_values(array_filter(
                        $histories[$id] ?? [],
                        static fn($h) => $h['date_effective'] <= $period['attendance_to']
                            && (!$h['date_expiry'] || substr($h['date_expiry'], 0, 10) >= $to),
                    ));
                    if ($matches && $matches[0]['date_effective'] !== ($matches[1]['date_effective'] ?? null)) {
                        $history = $matches[0];
                        if ($header) {
                            $warnings[] = 'Thiếu liên kết lịch sử. Dùng phân công có hiệu lực cuối kỳ.';
                        }
                    }
                }
                $unit = $units[$history['org_structure_id'] ?? 0] ?? null;
                if (!$unit) {
                    $warnings[] = 'Chưa xác định đơn vị.';
                }
                $grade = $assignment['type'] ?? [];
                $stamp = $header['created'] ?? $header['modified'] ?? null;
                if (!$assignment) {
                    $warnings[] = 'Thiếu phương thức. Tháng lịch chỉ dùng làm khung tra cứu.';
                } elseif ($stamp && max($grade['modified'], $assignment['grade']['modified']) > $stamp) {
                    $warnings[] = 'Phương thức thay đổi sau khi tính. Cần xác nhận lại kỳ và ký hiệu.';
                    unset($grade['business_leave_id'], $grade['holiday_leave_id'], $grade['method_count_type']);
                    unset($grade['miss_in_out_leave_id']);
                }
                $active = array_filter(
                    $contracts[$id] ?? [],
                    static fn($c) => substr($c['date_start'], 0, 10) <= $to
                        && (!$c['date_end'] || substr($c['date_end'], 0, 10) >= $to),
                );
                if (count($active) > 1) {
                    $warnings[] = 'Nhiều hợp đồng bao phủ ngày cuối kỳ.';
                }
                $contract = match (count($active)) {
                    0 => 'none',
                    1 => 'covered',
                    default => 'multiple',
                };
                $factors = [
                    'org_structure_ids' => $history['org_structure_id'] ?? null,
                    'location_ids' => $history['location_id'] ?? null,
                    'employee_type_ids' => $history['employee_type_id'] ?? null,
                    'grade_ids' => $grade['id'] ?? null,
                ];
                foreach ($factors as $field => $value) {
                    if (!empty($filters[$field]) && !in_array((int)$value, $filters[$field], true)) {
                        continue 2;
                    }
                }
                if (!empty($filters['contract_status']) && $filters['contract_status'] !== $contract) {
                    continue;
                }
                $key = $header['id'] ?? 0;
                $daily = $items[$key] ?? [];
                $duty = $adjustments[$key] ?? [];
                foreach ($duty as $day => $snapshots) {
                    foreach ($snapshots as $snapshot) {
                        if ((int)$snapshot['employee_id'] !== $id) {
                            unset($duty[$day]);
                            $warnings[] = 'Liên kết điều chỉnh trực sai nhân viên ngày ' . $day;
                            break;
                        }
                    }
                }
                foreach ($daily as &$records) {
                    foreach ($records as &$item) {
                        $this->enrich($item, $shifts, $leaves, $grade, $stamp);
                    }
                    unset($item);
                }
                unset($records);
                $workdays = $days[$id] ?? [];
                $recorded = $snapshotReader->supportsDirect || empty($assignmentsByEmployee[$id]['duties'])
                    ? [] : $this->recordedShifts($grade, $daily, $workdays);
                $dutyDays = $evidence->period(
                    $assignmentsByEmployee[$id] ?? [],
                    $from,
                    $to,
                    $recorded,
                    $stamp,
                    plansOnly: $snapshotReader->supportsDirect,
                );
                if ($snapshotReader->supportsDirect) {
                    foreach ($duty as $date => $snapshots) {
                        foreach ($snapshots as $snapshot) {
                            foreach ($snapshot['turns'] ?? [] as $turn) {
                                $dutyDays[$date]['turns'][] = $turn;
                            }
                        }
                    }
                }
                $ranges = array_merge($conflicts[$id] ?? [], $leaveRanges[$id] ?? []);
                $overtimes = [];
                foreach ($registrations[$id] ?? [] as $date => $entries) {
                    if ($date < $from || $date > $to) {
                        continue;
                    }
                    foreach ($entries as $entry) {
                        $entry['in_ot_period'] = $entry['work_date'] >= $period['overtime_from']
                            && $entry['work_date'] <= $period['overtime_to'];
                        $overtimes[$date][] = $entry;
                        if (strcasecmp((string)$entry['status'], 'Approved') === 0 && $entry['approved_hours'] > 0) {
                            $ranges[] = [$date, $date, 'tăng ca'];
                        }
                    }
                }
                foreach ($dutyDays as $date => &$info) {
                    if (!empty($info['rests']) && !empty($grade['miss_in_out_leave_id'])) {
                        $info['miss_in_out_leave_id'] = (int)$grade['miss_in_out_leave_id'];
                    }
                    foreach ($ranges as [$startDay, $endDay, $reason]) {
                        if ($date >= $startDay && $date <= $endDay) {
                            $info['conflicts'][] = $reason;
                        }
                    }
                }
                unset($info);
                $requests = $requestsByEmployee[$id] ?? [];
                $schedule = $calendar[$id] ?? [];
                foreach (array_diff_key($requests, $daily) as $date => $applications) {
                    $workday = $workdays[$date][0] ?? null;
                    $shift = $shifts[$workday['shift_id'] ?? 0] ?? null;
                    $analyzed = $workday['modified'] ?? $workday['created'] ?? null;
                    if ($shift && (!$shift['modified'] || $shift['modified'] <= $analyzed)) {
                        $workdays[$date][0]['shift_hours'] = $shift['work_hours'];
                    }
                }
                yield compact(
                    'person',
                    'unit',
                    'contract',
                    'from',
                    'to',
                    'header',
                    'daily',
                    'overtimes',
                    'overtimeTypes',
                    'duty',
                    'dutyDays',
                    'workdays',
                    'requests',
                    'schedule',
                    'warnings',
                    'duplicates',
                    'grade',
                );
            }
        }
    }

    /** NoInOut and end-of-period deposits can supply times without a pair of punches. */
    private function recordedShifts(array $grade, array $daily, array $workdays): array
    {
        if (($grade['tracking_method_type'] ?? null) === 'NoInOut') {
            return [];
        }
        if (empty($grade['w_deposit'])) {
            return $daily;
        }
        $matched = [];
        foreach ($daily as $date => $items) {
            foreach ($items as $item) {
                foreach ($workdays[$date] ?? [] as $day) {
                    if (
                        $day['shift_id'] === $item['shift_id'] && $day['in_time_root'] === $item['first_time_in']
                        && $day['out_time_root'] === $item['last_time_out']
                    ) {
                        $matched[$date][] = $item;
                        break;
                    }
                }
            }
        }

        return $matched;
    }

    /** Use the same activity and interval tests as Attendance without disclosing personal notes. */
    private function dutyConflicts(array $ids, string $start, string $end): array
    {
        if (!$ids) {
            return [];
        }
        $result = [];
        $trips = $this->grouped($this->query('business_trips', 'employee_id date_start_actual date_end_actual')
            ->where([
                'employee_id IN' => $ids,
                'status' => 'Approved',
                'date_start_actual <=' => $end,
                'date_end_actual >=' => $start,
            ]), 'employee_id');
        foreach ($trips as $id => $rows) {
            foreach ($rows as $row) {
                $result[$id][] = [
                    substr($row['date_start_actual'], 0, 10),
                    substr($row['date_end_actual'], 0, 10),
                    'công tác',
                ];
            }
        }
        $maternity = $this->grouped($this->query('maternities', 'employee_id date_start date_end date_end_real')
            ->where(['employee_id IN' => $ids, 'date_start <=' => $end])
            ->where(['OR' => ['date_end >=' => $start, 'date_end_real >=' => $start]]), 'employee_id');
        foreach ($maternity as $id => $rows) {
            foreach ($rows as $row) {
                $result[$id][] = [
                    substr($row['date_start'], 0, 10),
                    substr(max($row['date_end'], $row['date_end_real']), 0, 10),
                    'thai sản',
                ];
            }
        }

        return $result;
    }

    /** Match the engine's leave period, then expand only the visible work dates, inclusive. */
    private function requests(array $periods, array $types): array
    {
        $rows = $this->grouped($this->query(
            'leave_days',
            'id employee_id leave_type_id date_start date_end duration_type status modified',
        )->where([
            'employee_id IN' => array_keys($periods),
            'status' => 'Approved',
            'date_start <=' => max(array_column($periods, 'attendance_to')),
            'date_end >=' => min(array_column($periods, 'attendance_from')),
        ])->orderByAsc('date_start')->orderByAsc('id'), 'employee_id');
        $result = $ranges = [];
        foreach ($rows as $id => $applications) {
            $period = $periods[$id];
            foreach ($applications as $request) {
                $type = $types[$request['leave_type_id']] ?? null;
                $start = $request['date_start'];
                $end = $request['date_end'];
                // Legacy requests with unknown codes still block a conflicting duty overlay.
                $ranges[$id][] = [substr($start, 0, 10), substr($end, 0, 10), 'nghỉ'];
                $duration = LeaveDurationType::tryFrom((string)$request['duration_type']);
                if (
                    !$type || trim((string)$type['code']) === '' || !$start || $end < $start
                    || $start > $period['leave_to'] || $end < $period['leave_from']
                    || $duration === null
                    || ($duration === LeaveDurationType::MiddleShift && $start === $end)
                ) {
                    continue;
                }
                $request += [
                    'duration_type_label' => $duration->label(),
                    'code' => $type['code'],
                    'name' => $type['name'],
                    'remove_holiday' => (int)$type['remove_holiday'],
                    'type_modified' => $type['modified'],
                ];
                $from = substr(max($start, $period['attendance_from']), 0, 10);
                $to = new DateTimeImmutable(substr(min($end, $period['attendance_to']), 0, 10));
                for ($day = new DateTimeImmutable($from); $day <= $to; $day = $day->modify('+1 day')) {
                    $result[$id][$day->format('Y-m-d')][] = $request;
                }
            }
        }

        return [$result, $ranges];
    }

    /** Only consult current rosters for approved dates with neither a workday nor a saved item. */
    private function calendar(array $gaps, array $histories, string $from, string $stop): array
    {
        if (!$gaps) {
            return [];
        }
        $fields = $orgFields = '';
        foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $weekday) {
            $fields .= " {$weekday}_shift_id";
            $orgFields .= " {$weekday}_shift_id1 {$weekday}_shift_id2";
        }
        $personal = $this->grouped($this->query('rosters', 'employee_id date_start date_end roster_type' . $fields)
            ->where(['employee_id IN' => array_keys($gaps), 'date_start <' => $stop])
            ->where(['OR' => ['date_end IS' => null, 'date_end >=' => $from]]), 'employee_id');
        $units = [];
        foreach ($gaps as $id => $dates) {
            foreach ($histories[$id] ?? [] as $history) {
                $units[$history['org_structure_id']] = true;
            }
        }
        $orgs = $units ? $this->grouped(
            $this->query('org_rosters', 'org_structure_id date_effective' . $orgFields)
                ->where(['org_structure_id IN' => array_keys($units), 'date_effective <' => $stop]),
            'org_structure_id',
        ) : [];
        $holidays = $this->grouped($this->query('holidays', 'holiday_date')
            ->where(['holiday_date >=' => $from, 'holiday_date <' => $stop]), 'holiday_date');
        $roster = new AttendanceLegacyRoster();
        $result = [];
        foreach ($gaps as $id => $dates) {
            $history = $histories[$id] ?? [];
            $unitIds = array_filter(array_column($history, 'org_structure_id'));
            $assigned = array_intersect_key($orgs, array_flip($unitIds));
            $schedules = array_merge(...array_values($assigned));
            foreach ($dates as $date) {
                $shifts = $roster->getShifts($date, $personal[$id] ?? [], $history, $schedules);
                $result[$id][$date] = isset($holidays[$date . ' 00:00:00']) ? 'Holiday'
                    : ($shifts || (!$assigned && empty($personal[$id])) ? 'Workday' : 'Weekend');
            }
        }

        return $result;
    }

    /** Never use a changed shift or leave definition to reinterpret a historical item. */
    private function enrich(array &$item, array $shifts, array $leaves, array $grade, ?string $stamp): void
    {
        $shift = $shifts[$item['shift_id']] ?? null;
        $item['shift_name'] = $shift['shift_name'] ?? null;
        $changed = $stamp && ($shift['modified'] ?? null) > $stamp;
        $item['shift_hours'] = $changed ? null : ($shift['work_hours'] ?? null);
        $item['paid_hours'] = $changed ? null : ($shift['paid_hours'] ?? $item['shift_hours']);
        for ($slot = 1; $slot <= 3; $slot++) {
            $id = $item['leave_type_id' . $slot];
            if (!$id || !isset($leaves[$id])) {
                continue;
            }
            $leave = $leaves[$id];
            $kind = $this->leaveCodes[$leave['code']] ?? null;
            if ((int)$id === (int)($grade['holiday_leave_id'] ?? null) && $item['workday_type'] === 'Holiday') {
                $kind = 'Holiday';
            } elseif ((int)$id === (int)($grade['business_leave_id'] ?? null)) {
                $kind = 'Trip';
            }
            $item['leaves'][$id] = [
                'name' => $leave['name'],
                'code' => $leave['code'],
                'modified' => $leave['modified'],
                'kind' => $stamp && $leave['modified'] > $stamp ? null : $kind,
            ];
        }
    }
}
