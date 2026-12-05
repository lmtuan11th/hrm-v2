<?php
declare(strict_types=1);

use App\Service\AttendanceCalculationService;
use App\Service\WorkdayAnalysisService;
use App\Test\Support\AttendanceAcceptanceFixture as Acceptance;
use App\Test\Support\AttendanceFixture as Fixture;
use App\Test\Support\WorkdayFixture as Workdays;
use Cake\Core\Configure;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\ConnectionManager;
use Cake\Datasource\FactoryLocator;
use Cake\I18n\Date;
use Cake\I18n\Time;

if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? null, ['v1', 'v2'], true)) {
    fwrite(STDERR, "Usage: php tests/smoke/attendance-v1-parity.php v1|v2 [HRM-V1-checkout] [--localized] [--acceptance]\n");
    exit(2);
}

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/Support/AttendanceFixture.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
$localized = in_array('--localized', $argv, true);
$acceptance = in_array('--acceptance', $argv, true);
if ($acceptance) {
    require dirname(__DIR__) . '/Support/AttendanceAcceptanceFixture.php';
}
// Use identical ISO output for the main domain comparison. Localized fixtures expose the V1 adapter defect.
Date::setToStringFormat($localized ? 'MM/dd/yyyy' : 'yyyy-MM-dd');
Time::setToStringFormat($localized ? 'h:mm a' : 'HH:mm:ss');
$legacy = $argv[1] === 'v1';
if ($legacy) {
    $sourceArgs = array_values(array_diff(array_slice($argv, 2), ['--localized', '--acceptance']));
    $source = $sourceArgs[0] ?? dirname(__DIR__, 3) . '/hrm';
    foreach ([
        'Service/AttendanceLegacyPeriod', 'Service/AttendanceLegacyRoster', 'Service/AttendanceLegacyWorkday',
        'Service/AttendanceLegacyFormula', 'Service/WorkdayAnalysisService', 'Service/AttendanceLegacyGrade',
        'Service/AttendanceLegacyEngine', 'Service/AttendanceCalculationService', 'Service/DutyCreditEngine',
        'Service/DutyAdjustmentService', 'Model/Table/AttendancesTable', 'Model/Table/AttendanceItemsTable',
        'Model/Table/WorkdaysTable', 'Model/Entity/Attendance', 'Model/Entity/AttendanceItem', 'Model/Entity/Workday',
    ] as $class) {
        require $source . '/src/' . $class . '.php';
    }
}

if (ConnectionManager::configured() !== []) {
    throw new RuntimeException('The parity harness requires no configured datasource.');
}
[$db, $tables] = Fixture::environment($legacy);
$driver = $db->getDriver();
if (!$driver instanceof Sqlite || $driver->config()['database'] !== ':memory:') {
    throw new RuntimeException('The parity harness requires private SQLite memory.');
}
FactoryLocator::add('Table', $tables);
Configure::write([
    'HRM.attendanceWriteEnabled' => true,
    'HRM.attendanceReplaceEnabled' => true,
    'HRM.workdayWriteEnabled' => true,
    'HRM.dutyAnalysisEnabled' => false,
    'HRM.dutyCreditEnabled' => true,
]);
Fixture::calendars($db);
Fixture::dutyConfiguration($db);

$cases = [
    1 => 'Workday phase 14 thật từ log: tới trễ 1 giây, về sớm 1 giây, hai máy cùng timestamp',
    2 => 'Workday phase 14 thật: ca qua năm, log ở hai cửa sổ, holiday spill',
    3 => 'Kỳ công, kỳ phép và OT lệch nhau, lấy grade/hồ sơ hiệu lực cuối kỳ',
    4 => 'Nửa ngày hưởng lương và nghỉ giờ giao thời gian nghỉ trưa',
    5 => 'Subtraction và phép không hưởng lương cả ngày',
    6 => 'Thiếu lượt ra, gán loại nghỉ mặc định',
    7 => 'Lễ và phép bỏ lễ, ngày lễ có timestamp lệch nửa đêm',
    8 => 'OT Approved được chặn theo tổng, bỏ Pending, bỏ timestamp không trùng',
    9 => 'NoInOut fallback từ lịch đơn vị và chuyển lịch sử giữa kỳ',
    10 => 'Thiếu Workday trên InOut',
    11 => 'Ra trực toàn ngày, nguồn trực từ cuối tháng trước, lưu snapshot',
    12 => 'Ra trực chiều, xác nhận ca sáng, chỉnh tổng công',
    13 => 'Giao ra trực với OT được duyệt, skip',
    14 => 'Nhiều đăng ký ra trực Approved cùng ngày, skip',
    15 => 'Công tác và thai sản thay loại phép theo ngày',
    16 => 'Công thức ngoài baseline parser, skip',
    17 => 'Bốn nhóm nghỉ vượt ba slot chi tiết, skip',
    18 => 'Hai ca cùng nhân viên và ngày, giữ hai chi tiết',
    19 => 'Thiếu assignment grade, skip',
    20 => 'Late raw log chỉ có hiệu lực khi chạy lại Workday; tính công lại',
    21 => 'Nhân viên đã nghỉ trước kỳ, scope all loại',
    22 => 'Workday Manual còn hiệu lực và dòng deleted không tham gia',
    23 => 'Phương thức tính công chưa hỗ trợ, skip',
    24 => 'Ra trực với Workday Manual, skip',
    25 => 'Ca bắt đầu nửa đêm, giờ vào/ra ngày giữ đến giây',
];
foreach ($cases as $id => $description) {
    $employeeFields = match ($id) {
        1, 20 => ['date_employment' => '2025-12-31 00:00:00'],
        2 => ['date_employment' => '2025-12-31 10:00:00'],
        9 => ['date_employment' => '2025-12-28 10:00:00', 'date_quit' => '2025-12-31 10:00:00'],
        21 => ['date_quit' => '2025-11-29 00:00:00'],
        default => [],
    };
    $grade = match ($id) {
        2 => 6,
        3 => 4,
        5 => 2,
        9 => 3,
        16 => 5,
        19 => null,
        23 => 7,
        default => 1,
    };
    Workdays::employee($db, $id, $employeeFields, $grade, $id === 2 ? 12 : 11);
}
$db->insert('att_grade_types', ['id' => 7, 'method_count_type' => 'Unknown']);
$db->insert('att_grades', [
    'employee_id' => 3, 'att_grade_type_id' => 4, 'date_effective' => '2025-12-30 08:00:00',
]);
foreach ([
    [3, 12, '2025-12-25 08:00:00'], [3, 11, '2025-12-26 08:00:00'], [9, 12, '2025-12-30 00:00:00'],
] as [$employee, $org, $date]) {
    $db->insert('work_histories', [
        'employee_id' => $employee, 'org_structure_id' => $org, 'date_effective' => $date,
    ]);
}

Workdays::logs($db, 1, '2025-12-31', [['08:00:01', 'In', 'A'], ['08:00:01', 'In', 'B'], '16:59:59']);
Workdays::logs($db, 2, '2025-12-31', ['21:00:00', '20:59:59']);
Workdays::logs($db, 2, '2026-01-01', ['07:00:00', '07:00:01']);
Workdays::logs($db, 20, '2025-12-31', ['08:00:00']);
$workdayRunner = new WorkdayAnalysisService();
$stageOne = $workdayRunner->analyse(Fixture::MONTH, [1, 2, 20], 42, false);
if ($stageOne['calculated'] !== 3) {
    throw new RuntimeException('Phase 14 fixture setup failed: ' . json_encode($stageOne, JSON_THROW_ON_ERROR));
}
foreach ([
    [3, '2025-11-25', []], [3, '2025-11-26', []], [3, '2025-12-15', []], [3, '2025-12-25', []],
    [3, '2025-12-26', []], [4, '2025-12-10', []], [4, '2025-12-11', []], [5, '2025-12-11', []],
    [6, '2025-12-12', ['out_time' => null]], [7, '2025-12-25', ['workday_type' => 'Holiday']],
    [7, '2025-12-26', ['workday_type' => 'Workday']], [8, '2025-12-11', []],
    [11, '2025-12-01', ['in_time' => null, 'out_time' => null]],
    [12, '2025-12-12', ['out_time' => '2025-12-12 12:00:00', 'early_min_round' => '240.00']],
    [13, '2025-12-12', ['in_time' => null, 'out_time' => null]],
    [14, '2025-12-12', ['in_time' => null, 'out_time' => null]],
    [15, '2025-12-13', []], [15, '2025-12-14', []], [16, '2025-12-15', []], [17, '2025-12-15', []],
    [18, '2025-12-20', []], [18, '2025-12-20', ['shift_id' => 2, 'in_time' => '2025-12-20 22:00:00',
        'out_time' => '2025-12-21 06:00:00']],
    [21, '2025-12-01', []], [22, '2025-12-02', ['status' => 'Manual']],
    [22, '2025-12-03', ['is_deleted' => 1]], [23, '2025-12-04', []],
    [24, '2025-12-08', ['status' => 'Manual', 'in_time' => null, 'out_time' => null]],
    [25, '2025-12-08', ['shift_id' => 3, 'in_time' => '2025-12-08 00:00:00', 'out_time' => '2025-12-08 08:00:01']],
] as [$employee, $date, $fields]) {
    Fixture::workday($db, $employee, $date, $fields);
}
foreach ([
    [3, 'Full', '2025-12-25 00:00:00', '2025-12-25 23:59:59', 6],
    [4, 'FirstHalfShift', '2025-12-10 00:00:00', '2025-12-10 23:59:59', 4],
    [4, 'MiddleShift', '2025-12-11 11:30:00', '2025-12-11 13:42:30', 7],
    [5, 'Full', '2025-12-11 00:00:00', '2025-12-11 23:59:59', 5],
    [7, 'Full', '2025-12-25 00:00:00', '2025-12-25 23:59:59', 6],
] as [$employee, $duration, $start, $end, $type]) {
    Workdays::leave($db, $employee, $duration, $start, $end, $type);
}
foreach ([1, 3, 4, 5] as $type) {
    Workdays::leave($db, 17, 'MiddleShift', '2025-12-15 09:00:00', '2025-12-15 10:00:00', $type);
}
Fixture::overtime($db, 3, '2025-12-15');
Fixture::overtime($db, 3, '2025-12-25');
Fixture::overtime($db, 8, '2025-12-11', [
    'approved_hours' => '5.75', 'register_hours3' => 2, 'register_hours4' => 2,
    'overtime_type_id3' => 103, 'overtime_type_id4' => 104,
]);
Fixture::overtime($db, 8, '2025-12-11', ['status' => 'Pending']);
Fixture::overtime($db, 8, '2025-12-11', ['work_date' => '2025-12-11 00:00:01']);
Fixture::overtime($db, 13, '2025-12-12');
$db->insert('business_trips', [
    'employee_id' => 15, 'date_start_actual' => '2025-12-13 00:00:00',
    'date_end_actual' => '2025-12-14 23:59:59', 'status' => 'Approved',
]);
$db->insert('maternities', [
    'employee_id' => 15, 'date_start' => '2025-12-14 00:00:00', 'date_end' => '2025-12-14 23:59:59',
]);
Fixture::rest($db, 11, '2025-11-30', '2025-12-01');
Fixture::rest($db, 12, '2025-12-11', '2025-12-12', 2);
Fixture::rest($db, 13, '2025-12-11', '2025-12-12');
Fixture::rest($db, 14, '2025-12-11', '2025-12-12');
Fixture::rest($db, 14, '2025-12-11', '2025-12-12');
Fixture::rest($db, 24, '2025-12-07', '2025-12-08');

$pipeline = [];
if ($acceptance) {
    Acceptance::seed($db);
    $cases += Acceptance::CASES;
    $pipeline['inputs'] = Acceptance::snapshot($db, [
        'employees', 'work_histories', 'org_structures', 'att_grades', 'att_grade_types',
        'rosters', 'org_rosters', 'shifts', 'attendance_logs', 'holidays', 'leave_types', 'leave_days',
        'overtimes', 'employee_duties', 'duty_rests', 'duty_types', 'duty_policies', 'duty_credit_rules',
    ]);
    $pipeline['original_workday_write'] = $stageOne;
    $acceptanceIds = array_keys(Acceptance::CASES);
    Configure::write('HRM.dutyAnalysisEnabled', true);
    $pipeline['december_workday_preview'] = $workdayRunner->analyse(Fixture::MONTH, $acceptanceIds, 42, true);
    $pipeline['december_workday_write'] = $workdayRunner->analyse(Fixture::MONTH, $acceptanceIds, 42, false);
    $followingScope = [Acceptance::CROSS_MONTH_EMPLOYEE];
    $pipeline['january_workday_write'] = $workdayRunner->analyse(
        Acceptance::FOLLOWING_MONTH,
        $followingScope,
        42,
        false,
    );
    Configure::write('HRM.dutyAnalysisEnabled', false);
    $pipeline['workdays_before_attendance'] = Acceptance::snapshot($db, ['workdays'])['workdays'];
}

// Observe the actual ORM marshalling in both implementations immediately before each INSERT/UPDATE.
$beforeSave = [];
foreach (['Attendances', 'AttendanceItems', 'DutyDailyAdjustments'] as $alias) {
    $tables->get($alias)->getEventManager()->on('Model.beforeSave', function ($event, $entity) use (&$beforeSave, $alias): void {
        $fields = $entity->toArray();
        foreach ($fields as &$value) {
            if ($value instanceof DateTimeInterface) {
                $value = $value->format('Y-m-d H:i:s');
            } elseif ($value instanceof Date) {
                $value = $value->format('Y-m-d');
            }
        }
        unset($value, $fields['created'], $fields['modified'], $fields['calculated_at']);
        ksort($fields);
        $beforeSave[$alias][] = $fields;
    });
}

$service = new AttendanceCalculationService();
$preview = $service->calculate(Fixture::MONTH, [], 42, true);
if ($beforeSave !== [] || $db->execute('SELECT COUNT(*) FROM attendances')->fetchColumn(0) !== 0) {
    throw new RuntimeException('Preview executed a write.');
}
$write = $service->calculate(Fixture::MONTH, [], 42, false);
Workdays::logs($db, 20, '2025-12-31', ['17:00:00']);
$stalePreview = $service->calculate(Fixture::MONTH, [20], 42, true);
$workdayRunner->analyse(Fixture::MONTH, [20], 42, false);
$recalculate = $service->calculate(Fixture::MONTH, [20], 43, false);
$repeatDuty = $service->calculate(Fixture::MONTH, [11], 43, false);

if ($acceptance) {
    $pipeline['january_preview'] = $service->calculate(Acceptance::FOLLOWING_MONTH, $followingScope, 42, true);
    $pipeline['january_write'] = $service->calculate(Acceptance::FOLLOWING_MONTH, $followingScope, 42, false);
    $pipeline['workdays_after_replay'] = Acceptance::snapshot($db, ['workdays'])['workdays'];
}

$rows = [];
foreach (['attendances', 'attendance_items', 'duty_daily_adjustments'] as $table) {
    $rows[$table] = $db->execute("SELECT * FROM $table ORDER BY id")->fetchAll('assoc');
    foreach ($rows[$table] as &$row) {
        unset($row['created'], $row['modified'], $row['calculated_at']);
    }
    unset($row);
}

$output = [
    'cases' => $cases,
    'preview' => $preview,
    'write' => $write,
    'stale_preview' => $stalePreview,
    'recalculate' => $recalculate,
    'repeat_duty' => $repeatDuty,
    'before_save' => $beforeSave,
    'persisted' => $rows,
];
if ($acceptance) {
    $output['pipeline'] = $pipeline;
}

echo json_encode($output, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
