<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\ApiProblemException;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Datasource\Locator\LocatorInterface;
use Cake\Log\Log;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;
use Throwable;

/**
 * Giai đoạn port C# D06_AttendanceService.CalculateAttendance.
 * Dữ liệu Workdays được sinh bởi Workday analysis trước; riêng NoInOut được phép
 * sinh tạm từ roster nếu chưa có Workday, đúng nhánh C#.
 * Không xóa bảng công cũ nếu tính thất bại. Mỗi nhân viên có transaction riêng.
 */
class AttendanceCalculationService
{
    public const MAX_EMPLOYEES = 100;

    private const INPUT_TABLES = [
        'Holidays' => 'holidays',
        'Maternities' => 'maternities',
        'BusinessTrips' => 'business_trips',
    ];

    private const PROTECTED_HEADER_FIELDS = [
        'code',
        'description',
        'sick_day_taken',
        'sick_day_remain',
        'anl_day_available',
        'anl_day_addin',
        'anl_day_using',
        'anl_day_remain',
    ];

    private readonly LocatorInterface $tables;
    private AttendanceLegacyPeriod $period;
    private AttendanceLegacyGrade $gradeSelector;
    private AttendanceLegacyRoster $roster;
    private AttendanceLegacyWorkday $workday;
    private AttendanceLegacyEngine $engine;
    private DutyAdjustmentService $dutyService;

    public function __construct(?LocatorInterface $tables = null)
    {
        $this->tables = $tables ?? FactoryLocator::get('Table');
        $this->period = new AttendanceLegacyPeriod();
        $this->gradeSelector = new AttendanceLegacyGrade($this->period);
        $this->roster = new AttendanceLegacyRoster();
        $this->workday = new AttendanceLegacyWorkday($this->roster);
        $this->engine = new AttendanceLegacyEngine();
        $this->dutyService = new DutyAdjustmentService($this->tables);
    }

    public static function writesEnabled(): bool
    {
        return Configure::read('HRM.attendanceWriteEnabled', false) === true;
    }

    /**
     * @param list<int> $employeeIds Pass an empty list for All after validating the caller's scope.
     * @param \Closure(int, array):void|null $capture Optional diagnostic observer of the calculated header and items.
     */
    public function calculate(
        string $month,
        array $employeeIds,
        int $userId,
        bool $preview,
        ?Closure $capture = null
    ): array {
        $m = WorkdayAnalysisService::monthStart($month);
        if (!$preview && (!self::writesEnabled() || $userId <= 0)) {
            throw new ApiProblemException('Chưa cho phép ghi kết quả tính công.', 403);
        }
        $all = $employeeIds === [];
        $employeesTable = $this->table('Employees');
        $employeeSchema = $employeesTable->getSchema();
        $selected = $employeesTable->find();
        if ($employeeSchema->hasColumn('is_deleted')) {
            $selected->where($this->active('Employees'));
        }
        if ($employeeIds !== []) {
            $selected->where(['Employees.id IN' => $employeeIds]);
        } elseif ($employeeSchema->hasColumn('date_quit')) {
            $selected->where(['OR' => [
                ['Employees.date_quit IS' => null],
                ['Employees.date_quit >=' => $m->format('Y-m-d 00:00:00')],
            ]]);
        }
        $employeeRows = $this->records($selected);
        if (!$all && count($employeeRows) !== count(array_unique($employeeIds))) {
            throw new ApiProblemException('Danh sách chọn có nhân viên không tồn tại.', 422);
        }
        $result = [
            'mode' => 'csharp_workday_to_attendance',
            'preview' => $preview,
            'month' => $month,
            'requested' => count($employeeRows),
            'calculated' => 0,
            'skipped' => 0,
            'details' => [],
            'process_id' => null,
        ];
        if ($employeeRows === []) {
            return $result;
        }

        $from = $m->modify('-1 month')->format('Y-m-d 00:00:00');
        $to = $m->modify('+2 months')->format('Y-m-d 00:00:00');
        $types = $this->load('AttGradeTypes');
        $shifts = $this->byId($this->load('Shifts'));
        $leaveTypes = $this->byId($this->load('LeaveTypes'));
        $holidays = $this->load('Holidays', ['holiday_date >=' => $from, 'holiday_date <=' => $to]);
        $holidayDates = [];
        foreach ($holidays as $h) {
            if (!empty($h['holiday_date'])) {
                if (substr((string)$h['holiday_date'], 11, 8) === '00:00:00') {
                    $holidayDates[substr((string)$h['holiday_date'], 0, 10)] = true;
                }
            }
        }

        // Opt-in: giữ nguyên tính công hiện tại khi chưa bật chức năng trực.
        $dutyEnabled = (bool)Configure::read('HRM.dutyCreditEnabled', false);
        $reviewDuty = $dutyEnabled || Configure::read('HRM.dutyAnalysisEnabled', false);
        $evidence = new DutyEvidenceService();
        $result['duty_enabled'] = $dutyEnabled;

        $attendanceTable = $preview ? null : $this->table('Attendances');
        $itemTable = $preview ? null : $this->table('AttendanceItems');
        // Theo C#: chia thành nhóm 100 nhân viên; không giới hạn tổng số khi chọn All.
        foreach (array_chunk($employeeRows, self::MAX_EMPLOYEES) as $employees) {
            $ids = array_column($employees, 'id');
            $assignments = $reviewDuty ? $evidence->load(
                $employeesTable->getConnection(),
                $ids,
                substr($from, 0, 10),
                $m->format('Y-m-t'),
            ) : [];
            $dutyContext = $dutyEnabled
                ? $this->dutyService->preload(
                    $ids,
                    substr($from, 0, 10),
                    substr($to, 0, 10),
                    $assignments,
                )
                : [];

            // C# lấy các thay đổi đến cuối kỳ chuẩn + 1 tháng, bao gồm lịch sử tháng trước.
            $grades = $this->load('AttGrades', [
                'employee_id IN' => $ids,
                'date_effective <=' => $m->modify('+1 month')->modify('-1 second')->format('Y-m-d H:i:s')
            ]);
            $available = $this->gradeSelector->available($month, $ids, $grades, $types);
            // Exclude turns and rests even when duty credit is disabled, without applying any credit.
            if (!$reviewDuty) {
                $formulaIds = array_keys(array_filter(
                    $available,
                    static fn(array $info): bool => AttendanceDailyFormula::enabled($info['type']),
                ));
                if ($formulaIds) {
                    $assignments = $evidence->load(
                        $employeesTable->getConnection(),
                        $formulaIds,
                        substr($from, 0, 10),
                        $m->format('Y-m-t'),
                    );
                }
            }
            $histories = $this->load('WorkHistories', ['employee_id IN' => $ids]);
            $orgIds = array_values(array_unique(array_filter(array_map('intval', array_column($histories, 'org_structure_id')))));
            $historiesByEmployee = $this->groupByEmployee($histories);
            unset($histories);
            $rostersByEmployee = $this->groupByEmployee($this->load('Rosters', ['employee_id IN' => $ids]));
            $orgRosters = $orgIds !== [] ? $this->load('OrgRosters', ['org_structure_id IN' => $orgIds]) : [];
            $workdaysByEmployee = $this->groupByEmployee($this->load('Workdays', [
                'employee_id IN' => $ids,
                'work_date >=' => $from,
                'work_date <' => $to
            ]));
            $leavesByEmployee = $this->groupByEmployee($this->load('LeaveDays', [
                'employee_id IN' => $ids,
                'date_start <' => $to,
                'date_end >=' => $from,
                'status' => 'Approved'
            ]));
            $overtimesByEmployee = $this->groupByEmployee($this->load('Overtimes', [
                'employee_id IN' => $ids,
                'work_date >=' => $from,
                'work_date <' => $to,
                'status' => 'Approved'
            ]));
            $maternitiesByEmployee = $this->groupByEmployee($this->load('Maternities', ['employee_id IN' => $ids]));
            $tripsByEmployee = $this->groupByEmployee($this->load('BusinessTrips', [
                'employee_id IN' => $ids,
                'date_start_actual <' => $to,
                'date_end_actual >=' => $from,
                'status' => 'Approved'
            ]));

            foreach ($employees as $employee) {
                $employeeId = (int)$employee['id'];
                try {
                    if (!isset($available[$employeeId])) {
                        throw new RuntimeException('Chưa có phương thức công hợp lệ theo kỳ (GetAvailableGrades).');
                    }
                    $info = $available[$employeeId];
                    $grade = $info['type'];
                    $period = $info['period'];
                    $attStart = $period['attendance_from'];
                    $attEnd = $period['attendance_to'];
                    $employeeWorkdays = array_values(array_filter(
                        $workdaysByEmployee[$employeeId] ?? [],
                        static fn(array $w): bool => ($w['work_date'] ?? '') >= $attStart && ($w['work_date'] ?? '') <= $attEnd
                    ));
                    $persistedWorkdays = $employeeWorkdays;
                    $history = $historiesByEmployee[$employeeId] ?? [];
                    $personalRoster = $rostersByEmployee[$employeeId] ?? [];
                    $orgRoster = array_values(array_filter(
                        $orgRosters,
                        static fn(array $r): bool => in_array(
                            (int)($r['org_structure_id'] ?? 0),
                            array_map('intval', array_column($history, 'org_structure_id')),
                            true
                        )
                    ));
                    $employeeLeaves = $leavesByEmployee[$employeeId] ?? [];
                    $employeeMaternity = $maternitiesByEmployee[$employeeId] ?? [];
                    $employeeTrips = $tripsByEmployee[$employeeId] ?? [];
                    $employeeOvertimes = $overtimesByEmployee[$employeeId] ?? [];

                    if ($employeeWorkdays === [] && ($grade['tracking_method_type'] ?? '') === 'NoInOut') {
                        $employeeWorkdays = $this->workday->synthesizeNoInOut(
                            $employee,
                            $period,
                            $grade,
                            $personalRoster,
                            $history,
                            $orgRoster,
                            $shifts,
                            $employeeLeaves,
                            $employeeMaternity,
                            $employeeTrips,
                            $holidayDates,
                            $leaveTypes
                        );
                    }
                    if ($employeeWorkdays === []) {
                        throw new RuntimeException('Chưa có Workday trong kỳ; hãy phân tích chấm công trước.');
                    }

                    foreach ($employeeWorkdays as &$w) {
                        $sid = (int)($w['shift_id'] ?? 0);
                        if ($sid > 0 && isset($shifts[$sid])) {
                            $w['resolved_shift_times'] ??= $this->roster->getShiftTimes(
                                substr((string)$w['work_date'], 0, 10),
                                $shifts[$sid]
                            );
                        }
                    }
                    unset($w);

                    // C# WorkHistoryID lấy bản ghi có hiệu lực mới nhất <= ngày cuối kỳ.
                    usort($history, static fn(array $a, array $b): int =>
                    strcmp((string)($b['date_effective'] ?? ''), (string)($a['date_effective'] ?? '')));
                    $workHistoryId = null;
                    foreach ($history as $h) {
                        if (!empty($h['date_effective']) && $h['date_effective'] <= $attEnd) {
                            $workHistoryId = (int)$h['id'];
                            break;
                        }
                    }
                    $useDailyFormula = AttendanceDailyFormula::enabled($grade);
                    if (
                        $useDailyFormula
                        && !$this->table('AttendanceItems')->getSchema()->hasColumn(AttendanceFormulaRegistry::RESULT)
                    ) {
                        throw new RuntimeException('Thiếu cột lưu công theo ngày trong chi tiết công.');
                    }
                    $dutyDays = $evidence->processingDays(
                        $assignments[$employeeId] ?? [],
                        substr($attStart, 0, 10),
                        substr($attEnd, 0, 10),
                        ($grade['tracking_method_type'] ?? null) === 'NoInOut' ? [] : $persistedWorkdays,
                    );
                    $data = $this->engine->calculateEmployee([
                        'duty_days' => $dutyDays,
                        'employee' => $employee,
                        'attendance_month' => $month . '-01',
                        'grade_type' => $grade,
                        'period' => $period,
                        'workdays' => $employeeWorkdays,
                        'shifts' => $shifts,
                        'leave_types' => $leaveTypes,
                        'leaves' => $this->inPeriod($employeeLeaves, $period['leave_from'], $period['leave_to'], 'date_start', 'date_end'),
                        'overtimes' => $this->inPeriod($employeeOvertimes, $period['overtime_from'], $period['overtime_to'], 'work_date', 'work_date'),
                        'maternities' => $employeeMaternity,
                        'business_trips' => $employeeTrips,
                        'holidays' => $holidays,
                        'work_history_id' => $workHistoryId,
                    ]);

                    $dutySummary = $evidence->summary($reviewDuty ? $dutyDays : []);
                    $formulaMessage = '';
                    if ($useDailyFormula) {
                        $applied = count(array_column($data['items'], AttendanceFormulaRegistry::RESULT));
                        $excluded = count($data['items']) - $applied;
                        $formulaMessage = " · Công thức ngày: $applied dòng áp dụng, $excluded dòng giữ công gốc";
                    }
                    // Only the paid header changes. Turns and rests are accounted for on their own dates.
                    if ($dutyEnabled) {
                        $data = $this->dutyService->apply($data, $dutyContext, [
                            'duty_days' => $dutyDays,
                            'employee_id' => $employeeId,
                            'period' => $period,
                            'grade' => $grade,
                            'shifts' => $shifts,
                            'workdays' => $employeeWorkdays,
                            'holidays' => $holidays,
                            'leaves' => $employeeLeaves,
                            'overtimes' => $employeeOvertimes,
                            'maternities' => $employeeMaternity,
                            'business_trips' => $employeeTrips,
                        ]);
                    }

                    // The monthly header is DECIMAL(10,2). Round once after duty, for preview and save alike.
                    if (($useDailyFormula && $applied > 0) || $data['paid_base_by_date']) {
                        $data['header']['paid_work_day'] = round($data['header']['paid_work_day'], 2);
                    }
                    if ($capture !== null) {
                        $capture($employeeId, $data);
                    }

                    // Preview không lưu. Snapshot trực ghi cùng transaction của Attendance.
                    if (!$preview) {
                        $this->saveEmployee(
                            $attendanceTable,
                            $itemTable,
                            $data,
                            $userId,
                            $month,
                            $dutyEnabled,
                            $period,
                            $persistedWorkdays,
                            $employeeWorkdays,
                            ($grade['tracking_method_type'] ?? '') === 'NoInOut',
                        );
                    }
                    $dutyMessage = $dutyEnabled && !empty($data['duty_adjustments'])
                        ? '; chênh công trực ' . sprintf('%+.2f', (float)$data['duty_adjustment_days'])
                        : '';
                    // The persistence payload is internal. Keep it out of calculation API and CLI output.
                    foreach ($data['duty_adjustments'] ?? [] as $index => $adjustment) {
                        unset($data['duty_adjustments'][$index]['verification_snapshot']);
                    }
                    $result['calculated']++;
                    $result['details'][] = [
                        'employee_id' => $employeeId,
                        'status' => 'success',
                        'message' => 'Đã tính ' . count($data['items']) . ' chi tiết công'
                            . $formulaMessage . $dutyMessage . ($preview ? ' (xem trước)' : ''),
                        'paid_work_day' => $data['header']['paid_work_day'] ?? null,
                        'std_work_day' => $data['header']['std_work_day'] ?? null,
                        'real_work_day' => $data['header']['real_work_day'] ?? null,
                        'duty_adjustment_days' => $data['duty_adjustment_days'] ?? 0,
                        'duty_summary' => $dutySummary,
                        'duty_adjustments' => $data['duty_adjustments'] ?? [],
                        'duty_checks' => $data['duty_checks'] ?? [],
                    ];
                } catch (Throwable $exception) {
                    Log::warning('Attendance calculation skipped (' . $exception::class . ').');
                    $result['skipped']++;
                    $result['details'][] = [
                        'employee_id' => $employeeId,
                        'status' => 'skipped',
                        'message' => $exception instanceof ApiProblemException
                            || $exception::class === RuntimeException::class
                            ? $exception->getMessage()
                            : 'Không thể tính hoặc lưu công vì lỗi hệ thống.',
                    ];
                }
            }
        }
        return $result;
    }

    private function saveEmployee(
        Table $table,
        Table $items,
        array $data,
        int $userId,
        string $month,
        bool $dutyEnabled,
        array $period,
        array $persistedWorkdays,
        array $calculationDays,
        bool $noInOut,
    ): void {
        $connection = $table->getConnection();
        $workdays = $this->table('Workdays');
        $employees = $this->table('Employees');
        if (
            $connection !== $items->getConnection() || $connection !== $workdays->getConnection()
            || $connection !== $employees->getConnection()
        ) {
            throw new RuntimeException('Nguồn chấm công và bảng kết quả phải dùng chung kết nối.');
        }

        $employeeId = (int)$data['header']['employee_id'];
        $connection->transactional(function () use (
            $connection, $workdays, $table, $items, $data, $userId, $month, $employeeId,
            $dutyEnabled, $period, $persistedWorkdays, $calculationDays, $noInOut
        ): void {
            DutyFields::lockEmployee($connection, $employeeId, activeOnly: true);

            $currentWorkdays = $this->records($workdays->find()->useWriteRole()
                ->where($this->active('Workdays'))
                ->where([
                    'employee_id' => $employeeId,
                    'work_date >=' => $period['attendance_from'],
                    'work_date <=' => $period['attendance_to'],
                ]));
            $previous = array_column($persistedWorkdays, null, 'id');
            $current = array_column($currentWorkdays, null, 'id');
            ksort($previous, SORT_NUMERIC);
            ksort($current, SORT_NUMERIC);
            if ($current !== $previous) {
                throw new ApiProblemException('Ngày công đã thay đổi trong lúc tính. Hãy xem trước lại.', 409);
            }

            $from = $month . '-01 00:00:00';
            $to = (new DateTimeImmutable($from))->modify('+1 month')->format('Y-m-d H:i:s');
            $oldRows = $this->records($table->find()->useWriteRole()
                ->where($this->active($table->getAlias()))
                ->where([
                    'employee_id' => $employeeId,
                    'attendance_month >=' => $from,
                    'attendance_month <' => $to,
                ]));
            $this->assertReplaceable($oldRows, $items);
            $oldIds = array_column($oldRows, 'id');
            if ($dutyEnabled || $oldIds !== []) {
                $adjustments = $this->table('DutyDailyAdjustments');
                if ($connection !== $adjustments->getConnection()) {
                    throw new RuntimeException('Bảng đối soát ra trực phải dùng chung kết nối với bảng công.');
                }
                if ($oldIds !== []) {
                    $linked = $adjustments->find()->useWriteRole()->select(['id'])
                        ->where($this->active('DutyDailyAdjustments'))
                        ->where(['attendance_id IN' => $oldIds]);
                    if ($dutyEnabled) {
                        $linked->where(['OR' => ['employee_id !=' => $employeeId, 'employee_id IS' => null]]);
                    }
                    if ($linked->first() !== null) {
                        $message = $dutyEnabled
                            ? 'Đối soát ra trực đang hiệu lực không khớp nhân viên của bảng công cũ.'
                            : 'Bảng công cũ có đối soát ra trực đang hiệu lực.';
                        throw new ApiProblemException($message, 409);
                    }
                }
            }
            if ($dutyEnabled) {
                $this->dutyService->assertSourcesStillApproved(
                    $data['duty_adjustments'] ?? [],
                    $connection,
                    $calculationDays,
                    $noInOut ? [] : $persistedWorkdays,
                );
            }

            if ($oldIds !== []) {
                $items->updateAll(
                    ['is_deleted' => 1, 'modified_by' => (string)$userId],
                    ['attendance_id IN' => $oldIds, 'OR' => ['is_deleted' => 0, 'is_deleted IS' => null]]
                );
                $table->updateAll(
                    ['is_deleted' => 1, 'modified_by' => (string)$userId],
                    ['id IN' => $oldIds]
                );
            }
            $audit = [
                'created_by' => (string)$userId,
                'modified_by' => (string)$userId,
                'is_deleted' => 0,
            ];
            $attendanceId = $this->insertCalculatedRow($table, $data['header'] + $audit);
            foreach ($data['items'] as $row) {
                $this->insertCalculatedRow($items, $row + ['attendance_id' => $attendanceId] + $audit);
            }
            if ($dutyEnabled) {
                $this->dutyService->syncSnapshots(
                    $data['duty_adjustments'] ?? [],
                    $attendanceId,
                    array_map('intval', $oldIds),
                    $employeeId,
                    $userId
                );
            }
        });
    }

    private function assertReplaceable(array $oldRows, Table $items): void
    {
        if ($oldRows === []) {
            return;
        }
        if (Configure::read('HRM.attendanceReplaceEnabled', false) !== true || count($oldRows) !== 1) {
            throw new ApiProblemException('Kỳ đã có bảng công cần được đối soát trước khi tính lại.', 409);
        }
        $old = $oldRows[0];
        foreach (self::PROTECTED_HEADER_FIELDS as $field) {
            if (($old[$field] ?? null) !== null) {
                throw new ApiProblemException('Bảng công đang có dữ liệu cần bảo toàn khi tính lại.', 409);
            }
        }
        foreach (['created_by' => 'modified_by', 'created' => 'modified'] as $initial => $latest) {
            if (isset($old[$initial], $old[$latest]) && $old[$initial] !== $old[$latest]) {
                throw new ApiProblemException('Bảng công cũ đã được chỉnh sửa sau khi tạo.', 409);
            }
        }
        $activeItems = $items->find()->useWriteRole()->select(['code', 'description'])
            ->where($this->active($items->getAlias()))
            ->where(['attendance_id' => $old['id']])->enableHydration(false)->all()->toList();
        if ($activeItems === [] || array_filter($activeItems, static fn(array $row): bool =>
            $row['code'] !== null || $row['description'] !== null
        ) !== []) {
            throw new ApiProblemException('Bảng công cũ có thể đã được điều chỉnh thủ công.', 409);
        }
    }

    private function insertCalculatedRow(Table $table, array $fields): int
    {
        if (array_diff(array_keys($fields), $table->getSchema()->columns()) !== []) {
            throw new RuntimeException('Schema bảng công không khớp dữ liệu kết quả.');
        }
        $entity = $table->newEntity($fields, [
            'validate' => false,
            'accessibleFields' => array_fill_keys(array_keys($fields), true),
        ]);
        $table->saveOrFail($entity, ['atomic' => false, 'checkRules' => false]);

        return (int)$entity->get('id');
    }

    private function table(string $name): Table
    {
        if (isset(self::INPUT_TABLES[$name]) && !$this->tables->exists($name)) {
            return $this->tables->get($name, ['className' => Table::class, 'table' => self::INPUT_TABLES[$name]]);
        }

        return $this->tables->get($name);
    }

    private function load(string $name, array $where = []): array
    {
        $table = $this->table($name);
        $query = $table->find();
        if ($table->getSchema()->hasColumn('is_deleted')) {
            $query->where($this->active($table->getAlias()));
        }
        if ($where !== []) {
            $query->where($where);
        }
        return $this->records($query);
    }

    private function records(SelectQuery $query): array
    {
        $rows = $query->enableHydration(false)->toArray();
        foreach ($rows as &$row) {
            foreach ($row as &$value) {
                if ($value instanceof DateTimeInterface) {
                    $value = $value->format('Y-m-d H:i:s');
                }
            }
            unset($value);
        }
        unset($row);
        return $rows;
    }

    private function active(string $alias): array
    {
        return AttendanceConfigurationRules::active($alias);
    }

    private function groupByEmployee(array $records): array
    {
        $groups = [];
        foreach ($records as $record) {
            $groups[(int)($record['employee_id'] ?? 0)][] = $record;
        }

        return $groups;
    }

    private function byId(array $rows): array
    {
        $result = [];
        foreach ($rows as $r) {
            $result[(int)$r['id']] = $r;
        }
        return $result;
    }

    private function inPeriod(array $records, string $from, string $to, string $start, string $end): array
    {
        return array_values(array_filter(
            $records,
            static fn(array $r): bool =>
            !empty($r[$start]) && !empty($r[$end]) && $r[$start] <= $to && $r[$end] >= $from
        ));
    }
}
