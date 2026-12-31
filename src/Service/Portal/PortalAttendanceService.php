<?php
declare(strict_types=1);

namespace App\Service\Portal;

use App\Model\Entity\AttendanceLog;
use App\Model\Entity\PortalAccess;
use App\Model\Table\AttGradeTypesTable;
use App\Model\Table\OrgRostersTable;
use App\Model\Table\OvertimesTable;
use App\Model\Table\RostersTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceLegacyRoster;
use App\Service\AttendanceLegacyWorkday;
use App\Service\AttendanceSymbolService;
use App\Service\DutyFields;
use App\Service\DutySnapshot;
use App\Service\OrgStructureHierarchyService;
use App\Service\Report\AttendanceMissingLogClassifier;
use App\Service\Report\AttendanceMissingLogsSource;
use App\Service\Report\AttendanceOvertimeReportService;
use App\Service\Report\AttendanceSymbolResolver;
use App\Service\Report\AttendanceTimesheetSource;
use App\Service\Report\WorkdayReportAssignments;
use Cake\ORM\Locator\LocatorAwareTrait;
use DateTimeImmutable;

final class PortalAttendanceService
{
    use LocatorAwareTrait;

    public function __construct(private readonly PortalAccess $access)
    {
    }

    public function logs(DateTimeImmutable $start, DateTimeImmutable $end, string $type): array
    {
        $query = $this->fetchTable('AttendanceLogs')->find('visible')->useWriteRole()
            ->select(['time_log', 'log_type', 'code'])->where(['employee_id' => $this->access->employeeId])
            ->orderByDesc('time_log')->orderByDesc('id')->enableHydration(false);
        Rules::filterDateRange($query, 'time_log', $start->format('Y-m-d'), $end->format('Y-m-d'));
        if ($type !== '') {
            $query->where(['log_type' => $type]);
        }

        return $query->all()->map(static fn(array $row): array => [
            'time' => $row['time_log']?->format('Y-m-d H:i:s'),
            'type' => $row['log_type'],
            'origin' => AttendanceLog::origin($row['code']),
        ])->toList();
    }

    public function schedule(DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $from = $start->format('Y-m-d');
        $to = $end->format('Y-m-d');
        $stop = $end->modify('+1 day')->format('Y-m-d');
        $id = $this->access->employeeId;
        $history = $this->fetchTable('WorkHistories');
        $assignments = new WorkdayReportAssignments($history);
        $assignments->load([$id], ['date_from' => $from, 'date_to' => $to]);
        $person = $this->fetchTable('Employees')->find('visible')->useWriteRole()
            ->where(['Employees.id' => $id])->select(['date_employment', 'date_quit'])
            ->disableHydration()->disableResultsCasting()->firstOrFail();
        $personal = $this->fetchTable('Rosters')->find('visible')->useWriteRole()
            ->select(['date_start', 'date_end', 'roster_type', ...RostersTable::SHIFT_FIELDS])
            ->where(['employee_id' => $id, 'date_start <' => $stop])
            ->where(['OR' => ['date_end IS' => null, 'date_end >=' => $from]])
            ->disableHydration()->disableResultsCasting()->toArray();
        $units = $assignments->units();
        $orgs = $units ? $this->fetchTable('OrgRosters')->find('visible')->useWriteRole()
            ->select(['date_effective', 'org_structure_id', ...OrgRostersTable::SHIFT_FIELDS])
            ->where(['org_structure_id IN' => $units, 'date_effective <' => $stop])
            ->disableHydration()->disableResultsCasting()->toArray() : [];
        $shifts = $this->fetchTable('Shifts')->find('visible')->useWriteRole()
            ->select(['id', 'shift_name', 'time_start', 'time_end', 'break_time_start', 'break_time_end'])
            ->enableHydration(false)->all()->indexBy('id')->toArray();
        $holidays = $this->fetchTable('Holidays')->find()->useWriteRole()
            ->select(['holiday_date'])->where(Rules::active('Holidays'))
            ->where(['holiday_date >=' => $from, 'holiday_date <' => $stop])->enableHydration(false);
        $holidayDates = [];
        foreach ($holidays as $holiday) {
            $holidayDates[DutyFields::day($holiday['holiday_date'])] = true;
        }
        $saved = $this->fetchTable('Workdays')->find('visible')->useWriteRole()
            ->select(['work_date', 'shift_id'])->where(['employee_id' => $id, 'work_date >=' => $from, 'work_date <' => $stop])
            ->orderByAsc('id')->enableHydration(false);
        $recorded = [];
        foreach ($saved as $row) {
            if ($row['shift_id']) {
                $recorded[DutyFields::day($row['work_date'])][$row['shift_id']] = true;
            }
        }
        $defaults = $history->getConnection()->selectQuery()->from(['g' => 'att_grades'])
            ->innerJoin(['t' => 'att_grade_types'], 't.id = g.att_grade_type_id')
            ->select(['g.date_effective', ...AttGradeTypesTable::SHIFT_FIELDS])
            ->where(Rules::active('g'))->where(Rules::active('t'))
            ->where(['g.employee_id' => $id, 'g.date_effective <' => $stop])
            ->orderByDesc('g.date_effective')->orderByDesc('g.id')->execute()->fetchAll('assoc');
        $duties = (new PortalDutyService($this->access))->duties($start, $end, plansOnly: true);
        $roster = new AttendanceLegacyRoster();
        $workday = new AttendanceLegacyWorkday();
        $days = [];
        for ($date = $start; $date <= $end; $date = $date->modify('+1 day')) {
            $day = $date->format('Y-m-d');
            $assignment = $assignments->forDay($id, $day, true);
            $outside = $workday->notEmployed($person, $day);
            $planned = $outside ? [] : $roster->getShifts($day, $personal, [$assignment], $orgs);
            $midnight = $day . ' 00:00:00';
            $override = array_filter($personal, static fn(array $row): bool =>
                $row['date_start'] <= $midnight && (!$row['date_end'] || $row['date_end'] >= $midnight)
            );
            $hasUnitRoster = array_filter($orgs, static fn(array $row): bool =>
                (int)$row['org_structure_id'] === $assignment['org_structure_id'] && $row['date_effective'] <= $midnight
            );
            $type = match (true) {
                $outside => 'Ngoài thời gian làm việc',
                isset($holidayDates[$day]) => 'Ngày lễ',
                $planned !== [] => 'Ngày làm việc',
                in_array('Off', array_column($override, 'roster_type'), true) => 'Ngày nghỉ theo lịch',
                $assignment['history_issue'] !== null || $override || !$hasUnitRoster => 'Chưa xác định lịch',
                default => 'Ngày nghỉ theo lịch',
            };
            $default = null;
            if ($type === 'Chưa xác định lịch' && !$override && empty($recorded[$day]) && !$hasUnitRoster) {
                foreach ($defaults as $grade) {
                    if ($grade['date_effective'] <= $midnight) {
                        $default = $grade[AttGradeTypesTable::SHIFT_FIELDS[(int)$date->format('N') - 1]];
                        break;
                    }
                }
            }
            $entries = [];
            $shiftIds = array_unique([...$planned, ...array_keys($recorded[$day] ?? []), ...($default ? [$default] : [])]);
            foreach ($shiftIds as $shiftId) {
                $shift = $shifts[$shiftId] ?? [];
                $times = $shift && $shift['time_start'] && $shift['time_end'] ? $roster->getShiftTimes($day, $shift) : [];
                $hasBreak = !empty($shift['break_time_start']) && !empty($shift['break_time_end']);
                $entries[] = [
                    'name' => $shift['shift_name'] ?? 'Chưa xác định ca',
                    'source' => match (true) {
                        in_array($shiftId, $planned, true) => null,
                        $default !== null => 'Mặc định theo phương thức công',
                        default => 'Đã ghi nhận',
                    },
                    'start' => $times['shift_start'] ?? null,
                    'end' => $times['shift_end'] ?? null,
                    'break_start' => $hasBreak ? ($times['break_start'] ?? null) : null,
                    'break_end' => $hasBreak ? ($times['break_end'] ?? null) : null,
                ];
            }
            $days[$day] = [
                'type' => $type,
                'unit' => $assignment['org_structure_name'],
                'shifts' => $entries,
                'duties' => $duties[$day] ?? [],
            ];
        }

        return $days;
    }

    /** Only the monthly header owns the official totals. The report source supplies symbol context. */
    public function attendance(DateTimeImmutable $month): array
    {
        $id = $this->access->employeeId;
        $table = $this->fetchTable('Attendances');
        $metrics = [
            'std_work_day', 'real_work_day', 'paid_work_day', 'paid_leave_hours',
            'un_paid_leave_hours', 'late_hours', 'early_hours', 'late_early_count', 'night_shift_hours',
            'weekend_hours', 'weekend_night_hours', 'holiday_hours', 'holiday_night_hours',
        ];
        $fields = ['id', 'modified', ...$metrics];
        for ($slot = 1; $slot <= 8; $slot++) {
            array_push($fields, "overtime_type_id$slot", "overtime_hours$slot");
        }
        $headers = $table->find('visible')->find('inMonth', month: $month)->useWriteRole()
            ->where(['Attendances.employee_id' => $id])->select($fields)->limit(2)->enableHydration(false)->toArray();
        if (count($headers) > 1) {
            return ['duplicate' => true];
        }
        $db = $table->getConnection();
        $source = new AttendanceTimesheetSource($db);
        $period = $source->employees(['employee_id' => $id, 'attendance_month' => $month->format('Y-m')])->current();
        $header = $headers[0] ?? null;
        if (($period['duplicates'] ?? false) || ($header['id'] ?? null) != ($period['header']['id'] ?? null)) {
            return ['duplicate' => true];
        }
        $from = $period['from'] ?? $month->format('Y-m-d');
        $to = $period['to'] ?? $month->format('Y-m-t');
        $days = $this->workdays($from, $to);
        $totals = [];
        $overtime = [];
        $updated = null;
        if ($header) {
            $updated = $header['modified']?->format('Y-m-d H:i:s');
            $overtime = $this->slots($header, $period['overtimeTypes'], 8);
            $totals = array_intersect_key($header, array_flip($metrics));
            $snapshots = (new PortalDutyService($this->access))->verifiedResults($from, $to, $period['duty']);
            $conflicts = array_diff_key($period['duty'], $snapshots);
            if (!$conflicts) {
                $totals += DutySnapshot::summary($snapshots);
            }
            $symbols = new AttendanceSymbolService($db);
            $symbols->loadForPeriod($from, $to);
            $resolver = new AttendanceSymbolResolver($symbols);
            foreach (array_keys($period['daily'] + $period['duty']) as $date) {
                $items = $period['daily'][$date] ?? [];
                $saved = $snapshots[$date] ?? [];
                $cell = $resolver->resolve(
                    $date, $items, $saved, $period['requests'][$date] ?? [],
                    $period['workdays'][$date] ?? [], $period['schedule'][$date] ?? null,
                );
                $info = $period['dutyDays'][$date] ?? [];
                unset($info['planned_ids']);
                if (isset($conflicts[$date])) {
                    $days[$date]['conflict'] = true;
                } elseif ($info || $saved) {
                    $cell = $resolver->withDuty($date, $cell, $info, $items, $saved, true);
                }
                $days[$date]['symbol'] = $cell['symbol'] ?? null;
                $days[$date]['note'] = $cell['reason'] ?? null;
                if (!empty($cell['warnings'])) {
                    $days[$date]['note'] = 'Ký hiệu công cần HR đối soát.';
                }
                $days[$date]['adjustments'] = PortalDutyService::adjustments($saved);
                foreach ($items as $item) {
                    if ((int)$item['attendance_id'] !== (int)$header['id']) {
                        continue;
                    }
                    $days[$date]['items'][] = $this->item($item, $period['overtimeTypes']);
                }
            }
        }
        ksort($days);

        return compact('from', 'to', 'days', 'totals', 'updated', 'overtime') + [
            'duplicate' => false,
            'duty_conflict' => !empty($conflicts),
        ];
    }

    private function item(array $item, array $types): array
    {
        return array_intersect_key($item, array_flip([
            'shift_name', 'workday_type', 'first_time_in', 'last_time_out', 'work_hours', 'work_paid_hours',
            'late_min', 'early_min', 'late_min_round', 'early_min_round', 'paid_leave_hours', 'un_paid_leave_hours',
        ])) + [
            'formula' => $item['paid_work_day_formula_result'] ?? null,
            'overtime' => $this->slots($item, $types, 4),
            'leave' => implode(', ', array_column($item['leaves'] ?? [], 'name')),
        ];
    }

    private function slots(array $row, array $types, int $count): array
    {
        $values = [];
        for ($slot = 1; $slot <= $count; $slot++) {
            $type = $row["overtime_type_id$slot"] ?? null;
            $hours = $row["overtime_hours$slot"] ?? null;
            if ($type !== null || $hours !== null) {
                $values[] = ['type' => $types[$type]['overtime_type_name'] ?? 'Chưa xác định loại', 'hours' => $hours];
            }
        }

        return $values;
    }

    private function reportFilters(string $from, string $to): array
    {
        return [
            'employee_id' => $this->access->employeeId,
            'date_from' => $from,
            'date_to' => $to,
            'org_structure_ids' => [],
        ] + array_fill_keys(['shift_id', ...WorkdayReportAssignments::ASSIGNMENT], null);
    }

    private function workdays(string $from, string $to): array
    {
        $source = new AttendanceMissingLogsSource(
            $this->fetchTable('WorkHistories'),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        );
        $classifier = new AttendanceMissingLogClassifier(new DateTimeImmutable());
        $query = $this->fetchTable('Workdays')->find('visible')->useWriteRole()
            ->where(['employee_id' => $this->access->employeeId])
            ->select(['id', 'late_min', 'early_min', 'late_min_round', 'early_min_round'])
            ->enableHydration(false);
        Rules::filterDateRange($query, 'work_date', $from, $to);
        $minutes = $query->all()->indexBy('id')->toArray();
        $days = [];
        foreach ($source->days($this->reportFilters($from, $to), true) as $context) {
            [$state] = $classifier->classify($context);
            $date = $context['day'];
            $days[$date]['unit'] = $context['assignment']['org_structure_name'];
            foreach ($context['records'] ?: [[]] as $record) {
                $days[$date]['workdays'][] = [
                    'shift' => $state['shift_name'],
                    'status' => $state['status_label'],
                    'missing' => $state['missing_count'] > 0,
                    'type' => $record['workday_type'] ?? null,
                    'in' => $record['in_time'] ?? null,
                    'out' => $record['out_time'] ?? null,
                    'hours' => $record['work_hours'] ?? null,
                    'leave' => $state['leave_code'],
                    'analyzed' => $record !== [],
                ] + array_diff_key($minutes[$record['id'] ?? 0] ?? [], ['id' => true]);
            }
        }

        return $days;
    }

    public function overtimes(DateTimeImmutable $month): array
    {
        $report = new AttendanceOvertimeReportService(
            $this->fetchTable('WorkHistories'),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        );
        $filters = $this->reportFilters($month->format('Y-m-d'), $month->format('Y-m-t'))
            + array_fill_keys(array_keys(AttendanceOvertimeReportService::fields()), null);
        $rows = $report->build($filters, null)['sheets']['detail']['rows'];
        $result = [];
        foreach ($rows as $row) {
            $result[] = array_intersect_key($row, array_flip([
                'date', 'type', 'requested', 'approved', 'calculated', 'status', 'state',
            ]));
        }

        $orders = $this->fetchTable('Overtimes')->find('visible')->useWriteRole()
            ->select(['work_date', 'in_time', 'out_time', 'approved_hours', 'status'])
            ->where(['Overtimes.employee_id' => $this->access->employeeId])
            ->orderByDesc('Overtimes.work_date')->orderByDesc('Overtimes.id')->enableHydration(false);
        Rules::filterDateRange($orders, 'work_date', $filters['date_from'], $filters['date_to']);
        foreach (OvertimesTable::SLOTS as $slot) {
            $alias = 'OvertimeTypes' . $slot;
            $orders->leftJoin([$alias => 'overtime_types'], "$alias.id = Overtimes.overtime_type_id$slot")
                ->select(["type$slot" => "$alias.overtime_type_name", "register_hours$slot"]);
        }
        $requests = [];
        foreach ($orders as $row) {
            $slots = [];
            foreach (OvertimesTable::SLOTS as $slot) {
                if ($row["type$slot"] !== null || $row["register_hours$slot"] !== null) {
                    $slots[] = ['type' => $row["type$slot"], 'hours' => $row["register_hours$slot"]];
                }
            }
            $requests[] = [
                'date' => DutyFields::day($row['work_date']),
                'start' => $row['in_time']?->format('Y-m-d H:i:s'),
                'end' => $row['out_time']?->format('Y-m-d H:i:s'),
                'approved' => $row['status'] === 'Approved' ? $row['approved_hours'] : null,
                'status' => DutyFields::LABELS['status'][$row['status']] ?? 'Chưa xác định',
                'slots' => $slots,
            ];
        }

        return ['requests' => $requests, 'calculated' => array_reverse($result)];
    }
}
