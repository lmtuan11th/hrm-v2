<?php
declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkdaysTable;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Datasource\Locator\LocatorInterface;
use Cake\Log\Log;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use DateTimeImmutable;
use DateTimeInterface;
use Throwable;

/** Runs the PHP V1 Workday stage. Attendance calculation consumes the stored rows separately. */
final class WorkdayAnalysisService
{
    public const MAX_EMPLOYEES = 100;

    private const INPUT_FIELDS = [
        'Shifts' => [
            'id', 'time_start', 'time_end', 'before_hours', 'after_hours', 'break_time_start', 'break_time_end',
            'night_shift_start', 'night_shift_end', 'work_hours', 'first_half_as_full', 'pregnancy_type',
            'pregnancy_priority',
        ],
        'AttGradeTypes' => [
            'id', 'tracking_method_type', 'w_from', 'w_end', 'w_deposit', 'l_from', 'l_end', 'ot_from', 'ot_end',
            'late_min_formular', 'early_min_formular', 'business_leave_id', 'holiday_leave_id', 'pregnant_leave_id',
        ],
        'LeaveTypes' => ['id', 'remove_holiday'],
        'Holidays' => ['holiday_date'],
        'DutyTypes' => ['id', 'period_mask'],
        'EmployeeDuties' => ['employee_id', 'duty_date', 'duty_type_id'],
        'DutyRests' => ['employee_id'],
        'WorkHistories' => ['employee_id', 'org_structure_id', 'date_effective'],
        'Rosters' => [
            'employee_id', 'date_start', 'date_end', 'roster_type', 'sun_shift_id', 'mon_shift_id', 'tue_shift_id',
            'wed_shift_id', 'thu_shift_id', 'fri_shift_id', 'sat_shift_id',
        ],
        'OrgRosters' => [
            'org_structure_id', 'date_effective', 'sun_shift_id1', 'mon_shift_id1', 'tue_shift_id1',
            'wed_shift_id1', 'thu_shift_id1', 'fri_shift_id1', 'sat_shift_id1', 'sun_shift_id2', 'mon_shift_id2',
            'tue_shift_id2', 'wed_shift_id2', 'thu_shift_id2', 'fri_shift_id2', 'sat_shift_id2',
        ],
        'AttGrades' => ['employee_id', 'date_effective', 'att_grade_type_id'],
        'LeaveDays' => ['employee_id', 'date_start', 'date_end', 'duration_type', 'leave_type_id'],
        'Pregnancies' => ['employee_id', 'date_start', 'date_end', 'early_type'],
        'Maternities' => ['employee_id', 'date_start', 'date_end', 'date_end_real'],
        'BusinessTrips' => ['employee_id', 'date_start_actual', 'date_end_actual'],
    ];

    // These schema-verified tables are inputs only. No CRUD, policies or options are needed for them.
    private const INPUT_TABLES = [
        'Holidays' => 'holidays',
        'Pregnancies' => 'pregnancies',
        'Maternities' => 'maternities',
        'BusinessTrips' => 'business_trips',
    ];

    private readonly LocatorInterface $tables;
    private readonly AttendanceLegacyRoster $roster;
    private readonly AttendanceLegacyWorkday $analyser;

    public function __construct(?LocatorInterface $tables = null)
    {
        $this->tables = $tables ?? FactoryLocator::get('Table');
        $this->roster = new AttendanceLegacyRoster();
        $this->analyser = new AttendanceLegacyWorkday($this->roster);
    }

    public static function monthStart(string $month): DateTimeImmutable
    {
        if (!preg_match('/\A\d{4}-(?:0[1-9]|1[0-2])\z/', $month)) {
            throw new ApiProblemException('Tháng phải có dạng YYYY-MM.', 422);
        }

        return new DateTimeImmutable($month . '-01 00:00:00');
    }

    public static function writesEnabled(): bool
    {
        return Configure::read('HRM.workdayWriteEnabled', false) === true;
    }

    /** @param list<int> $employeeIds Empty selects all active employees for the operator CLI. */
    public function analyse(string $month, array $employeeIds, int $userId, bool $preview): array
    {
        $firstDay = self::monthStart($month);
        if (!$preview && (!self::writesEnabled() || $userId <= 0)) {
            throw new ApiProblemException('Chưa cho phép ghi kết quả phân tích ngày công.', 403);
        }

        $nextMonth = $firstDay->modify('+1 month');
        $start = $firstDay->format('Y-m-d H:i:s');
        $stop = $nextMonth->format('Y-m-d H:i:s');
        $logStop = $nextMonth->modify('+1 day')->format('Y-m-d H:i:s');
        $employeesQuery = $this->tables->get('Employees')->find()
            ->select(['id', 'date_employment', 'date_quit'])
            ->where(AttendanceConfigurationRules::active('Employees'));
        if ($employeeIds !== []) {
            $employeesQuery->where(['Employees.id IN' => $employeeIds]);
        }
        $employees = $this->rows($employeesQuery);
        $shifts = array_column($this->load('Shifts'), null, 'id');
        $gradeTypes = array_column($this->load('AttGradeTypes'), null, 'id');
        $leaveTypes = array_column($this->load('LeaveTypes'), null, 'id');
        $dutyEnabled = (bool)Configure::read('HRM.dutyAnalysisEnabled', false);
        $dutyTypes = $dutyEnabled ? array_column($this->load('DutyTypes'), null, 'id') : [];
        $holidays = [];
        foreach ($this->load('Holidays', ['holiday_date >=' => $start, 'holiday_date <' => $logStop]) as $holiday) {
            if (substr((string)$holiday['holiday_date'], 11, 8) === '00:00:00') {
                $holidays[substr((string)$holiday['holiday_date'], 0, 10)] = true;
            }
        }
        $result = [
            'preview' => $preview,
            'month' => $month,
            'requested' => count($employees),
            'calculated' => 0,
            'skipped' => 0,
            'details' => [],
            'mode' => 'analyse_workdays_from_logs',
        ];

        foreach (array_chunk($employees, self::MAX_EMPLOYEES) as $batch) {
            $ids = array_column($batch, 'id');
            $byEmployee = ['employee_id IN' => $ids];
            $duty = $rest = [];
            if ($dutyEnabled) {
                $duty = $this->group($this->load('EmployeeDuties', $byEmployee + [
                    'duty_date >=' => $firstDay->format('Y-m-d'),
                    'duty_date <' => $nextMonth->format('Y-m-d'),
                    'status' => 'Approved',
                ]));
                $rest = $this->group($this->load('DutyRests', $byEmployee + [
                    'rest_date >=' => $firstDay->format('Y-m-d'),
                    'rest_date <' => $nextMonth->format('Y-m-d'),
                    'status' => 'Approved',
                ]));
            }

            $histories = $this->group($this->load('WorkHistories', $byEmployee));
            $orgIds = [];
            foreach ($histories as $employeeHistories) {
                foreach ($employeeHistories as $history) {
                    if ((int)$history['org_structure_id'] !== 0) {
                        $orgIds[(int)$history['org_structure_id']] = true;
                    }
                }
            }
            $orgRosters = $orgIds === [] ? [] : $this->group(
                $this->load('OrgRosters', ['org_structure_id IN' => array_keys($orgIds)]),
                'org_structure_id'
            );
            $logs = $this->group($this->rows($this->tables->get('AttendanceLogs')
                ->find('forAnalysis', employeeIds: $ids, start: $start, stop: $logStop)));
            $rosters = $this->group($this->load('Rosters', $byEmployee));
            $grades = $this->group($this->load('AttGrades', $byEmployee + ['date_effective <' => $stop]));
            $leaves = $this->group($this->load('LeaveDays', $byEmployee + [
                'date_start <' => $stop, 'date_end >=' => $start, 'status' => 'Approved',
            ]));
            $pregnancies = $this->group($this->load('Pregnancies', $byEmployee));
            $maternities = $this->group($this->load('Maternities', $byEmployee));
            $trips = $this->group($this->load('BusinessTrips', $byEmployee + [
                'date_start_actual <' => $stop, 'date_end_actual >=' => $start, 'status' => 'Approved',
            ]));
            $workdays = $this->tables->get('Workdays');
            $manual = $preview ? $this->group($this->rows($workdays
                ->find('manual', employeeIds: $ids, start: $start, stop: $stop))) : [];

            foreach ($batch as $employee) {
                $id = (int)$employee['id'];
                try {
                    $employeeGrades = $grades[$id] ?? [];
                    if ($employeeGrades === []) {
                        throw new ApiProblemException('Chưa có phương thức công.', 422);
                    }
                    usort($employeeGrades, static fn(array $a, array $b): int =>
                        strcmp((string)$b['date_effective'], (string)$a['date_effective']));
                    $employeeHistories = $histories[$id] ?? [];
                    $employeeOrgRosters = [];
                    foreach (array_unique(array_column($employeeHistories, 'org_structure_id')) as $orgId) {
                        array_push($employeeOrgRosters, ...($orgRosters[(int)$orgId] ?? []));
                    }
                    $employeeLeaves = $leaves[$id] ?? [];
                    foreach ($employeeLeaves as &$leave) {
                        $leave['remove_holiday'] = (int)($leaveTypes[(int)$leave['leave_type_id']]['remove_holiday'] ?? 0);
                    }
                    unset($leave);

                    $generate = fn(array $manualRows): array => $this->generate(
                        $firstDay, $nextMonth, $employee, $shifts, $gradeTypes, $holidays, $employeeGrades,
                        $logs[$id] ?? [], $rosters[$id] ?? [], $employeeHistories, $employeeOrgRosters,
                        $employeeLeaves, $pregnancies[$id] ?? [], $maternities[$id] ?? [], $trips[$id] ?? [], $manualRows
                    );
                    $generated = $preview
                        ? count($generate($manual[$id] ?? []))
                        : $this->replaceMachineRows($workdays, $id, $start, $stop, $userId, $generate);

                    $result['calculated']++;
                    $result['details'][] = [
                        'employee_id' => $id,
                        'status' => 'success',
                        'message' => $generated . ' Workday; các dòng Manual được giữ nguyên',
                        'duty_summary' => $this->summarizeDuty($duty[$id] ?? [], $rest[$id] ?? [], $dutyTypes),
                    ];
                } catch (Throwable $exception) {
                    Log::warning('Analyse Workday #' . $id . ': ' . $exception::class);
                    $result['skipped']++;
                    $result['details'][] = [
                        'employee_id' => $id,
                        'status' => 'skipped',
                        'message' => $exception instanceof ApiProblemException
                            ? $exception->getMessage()
                            : 'Không thể phân tích ngày công. Kiểm tra cấu hình ca, công thức hoặc nhật ký hệ thống.',
                    ];
                }
            }
        }

        return $result;
    }

    private function generate(
        DateTimeImmutable $firstDay,
        DateTimeImmutable $nextMonth,
        array $employee,
        array $shifts,
        array $gradeTypes,
        array $holidays,
        array $grades,
        array $logs,
        array $rosters,
        array $histories,
        array $orgRosters,
        array $leaves,
        array $pregnancies,
        array $maternities,
        array $trips,
        array $manualRows
    ): array {
        $manualDays = [];
        foreach ($manualRows as $row) {
            if ($row['status'] === 'Manual') {
                $manualDays[substr((string)$row['work_date'], 0, 10)] = true;
            }
        }

        $generated = [];
        for ($date = $firstDay; $date < $nextMonth; $date = $date->modify('+1 day')) {
            $day = $date->format('Y-m-d');
            if ($this->analyser->notEmployed($employee, $day) || isset($manualDays[$day])) {
                continue;
            }
            $shiftIds = $this->roster->getShifts($day, $rosters, $histories, $orgRosters);
            $grade = $this->gradeOnDay($grades, $gradeTypes, $day);
            $dailyLeave = $this->analyser->onDate($leaves, $day, 'date_start', 'date_end');
            $isHoliday = isset($holidays[$day]);
            foreach ($shiftIds as $shiftId) {
                if (!isset($shifts[$shiftId])) {
                    throw new ApiProblemException("Ca #{$shiftId} không tồn tại ngày {$day}.", 422);
                }
                $generated[] = $this->analyser->analyseScheduledDay(
                    $employee, $day, $shifts[$shiftId], $logs, $grade, $dailyLeave, $pregnancies, $maternities,
                    $trips, $isHoliday, $rosters, $histories, $orgRosters, $holidays
                );
            }
            if ($shiftIds !== []) {
                continue;
            }

            $row = $this->analyser->baseWorkday($employee, $day, null, $isHoliday ? 'Holiday' : 'Weekend');
            $this->detectUnscheduledLogs($row, $day, $logs, $shifts);
            if ($isHoliday) {
                $hasMaternity = $this->analyser->onDate($maternities, $day, 'date_start', 'date_end') !== [];
                $hasRemoveHoliday = false;
                foreach ($dailyLeave as $leave) {
                    if (!empty($leave['remove_holiday']) && ($leave['duration_type'] ?? '') === 'Full') {
                        $hasRemoveHoliday = true;
                    }
                }
                if (!$hasMaternity && !$hasRemoveHoliday) {
                    $row['leave_type_id'] = $grade['holiday_leave_id'] ?? null;
                }
                $row['data_type'] = $row['in_time'] !== null && $row['out_time'] !== null ? 'Extraordinary' : 'Valid';
            }
            $generated[] = $row;
        }

        return $generated;
    }

    private function replaceMachineRows(
        WorkdaysTable $workdays,
        int $employeeId,
        string $start,
        string $stop,
        int $userId,
        callable $generate
    ): int {
        $connection = $workdays->getConnection();
        if ($connection !== $this->tables->get('Employees')->getConnection()) {
            throw new ApiProblemException('Bảng ngày công và nhân viên phải dùng chung kết nối.', 500);
        }

        return $connection->transactional(function () use ($connection, $workdays, $employeeId, $start, $stop, $userId, $generate): int {
            DutyFields::lockEmployee($connection, $employeeId, activeOnly: true);
            $manual = $this->rows($workdays->find('manual', employeeIds: [$employeeId], start: $start, stop: $stop)
                ->useWriteRole());
            $generated = $generate($manual);
            $workdays->updateAll(['is_deleted' => 1, 'modified_by' => (string)$userId], [
                'employee_id' => $employeeId,
                'work_date >=' => $start,
                'work_date <' => $stop,
                'status' => 'Machine',
                'OR' => [['is_deleted' => 0], ['is_deleted IS' => null]],
            ]);
            foreach ($generated as $row) {
                unset($row['resolved_shift_times']);
                $row['created_by'] = $row['modified_by'] = (string)$userId;
                $entity = $workdays->newEntity($row, ['validate' => false]);
                $workdays->saveOrFail($entity, ['checkRules' => false, 'atomic' => false]);
            }

            return count($generated);
        });
    }

    private function summarizeDuty(array $duties, array $rests, array $types): array
    {
        $nightDates = [];
        foreach ($duties as $duty) {
            if (((int)($types[(int)$duty['duty_type_id']]['period_mask'] ?? 0) & 4) !== 0) {
                $nightDates[] = substr((string)$duty['duty_date'], 0, 10);
            }
        }

        return [
            'approved_duties' => count($duties),
            'approved_night_duties' => count($nightDates),
            'approved_rests' => count($rests),
            'night_duty_dates' => $nightDates,
        ];
    }

    private function gradeOnDay(array $rows, array $types, string $day): array
    {
        foreach ($rows as $row) {
            if (
                !empty($row['date_effective']) && $row['date_effective'] <= $day . ' 00:00:00'
                && isset($types[(int)$row['att_grade_type_id']])
            ) {
                return $types[(int)$row['att_grade_type_id']];
            }
        }

        return [];
    }

    private function group(array $rows, string $key = 'employee_id'): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $groups[(int)$row[$key]][] = $row;
        }

        return $groups;
    }

    private function load(string $alias, array $conditions = []): array
    {
        $options = isset(self::INPUT_TABLES[$alias])
            ? ['className' => Table::class, 'table' => self::INPUT_TABLES[$alias]] : [];
        $query = $this->tables->get($alias, $options)->find()->select(self::INPUT_FIELDS[$alias])
            ->where(AttendanceConfigurationRules::active($alias))
            ->where($conditions);

        return $this->rows($query);
    }

    private function rows(SelectQuery $query): array
    {
        return $query->enableHydration(false)->all()->map(static function (array $row): array {
            foreach ($row as &$value) {
                if ($value instanceof DateTimeInterface) {
                    $value = $value->format('Y-m-d H:i:s');
                }
            }
            unset($value);

            return $row;
        })->toList();
    }

    /** Nhận diện ngày nghỉ: C# dò lần lượt mọi ca và chọn cặp log hợp lệ. */
    private function detectUnscheduledLogs(array &$workday, string $day, array $logs, array $shifts): void
    {
        $candidates = [];
        foreach ($shifts as $shift) {
            if (empty($shift['time_start']) || empty($shift['time_end'])) {
                continue;
            }
            $times = $this->roster->getShiftTimes($day, $shift);
            $low = (new DateTimeImmutable($times['shift_start']))
                ->modify('-' . (int)round((float)($shift['before_hours'] ?? 0) * 3600) . ' seconds')->format('Y-m-d H:i:s');
            $high = (new DateTimeImmutable($times['shift_end']))
                ->modify('+' . (int)round((float)($shift['after_hours'] ?? 0) * 3600) . ' seconds')->format('Y-m-d H:i:s');
            [$in, $out] = $this->analyser->getFirstLast($logs, $low, $high, $times);
            if ($in !== null && $out !== null && $in < $out) {
                $candidates[] = [
                    'shift_id' => (int)$shift['id'],
                    'in' => $in,
                    'out' => $out,
                    'hours' => (strtotime($out) - strtotime($in)) / 3600,
                    'times' => $times,
                ];
            }
        }
        if ($candidates === []) {
            return;
        }
        usort($candidates, static fn(array $a, array $b): int => $b['hours'] <=> $a['hours']
            ?: $a['shift_id'] <=> $b['shift_id']);
        // C# xử lý song song trên toàn bộ ca, có thể không ổn định khi nhiều ca trùng khớp.
        if (
            count($candidates) > 1 && abs($candidates[0]['hours'] - $candidates[1]['hours']) < 0.001
            && $candidates[0]['shift_id'] !== $candidates[1]['shift_id']
        ) {
            throw new ApiProblemException('Ngày nghỉ ' . $day . ': nhiều ca phát hiện IN/OUT trùng nhau; cần chọn ca thủ công.');
        }
        $best = $candidates[0];
        $workday['shift_id'] = $best['shift_id'];
        $workday['in_time'] = $best['in'];
        $workday['out_time'] = $best['out'];
        $workday['in_time_root'] = $best['in'];
        $workday['out_time_root'] = $best['out'];
        $workday['data_type'] = 'Valid';
        $workday['work_hours'] = $best['hours'] - $this->analyser->overlap(
            $best['in'],
            $best['out'],
            $best['times']['break_start'],
            $best['times']['break_end']
        ) / 3600;
    }
}
