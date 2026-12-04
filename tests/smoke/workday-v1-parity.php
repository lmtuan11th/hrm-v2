<?php
declare(strict_types=1);

use App\Service\WorkdayAnalysisService;
use App\Test\Support\WorkdayFixture as Fixture;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;

// Separate PHP processes let the original V1 namespace load without rewriting its classes.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$mode = $argv[1] ?? '';
if (!in_array($mode, ['v1', 'v2'], true)) {
    fwrite(STDERR, "Usage: php tests/smoke/workday-v1-parity.php v1|v2 [v1-root]\n");
    exit(2);
}

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/Support/WorkdayFixture.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

if ($mode === 'v1') {
    $source = $argv[2] ?? dirname(__DIR__, 3) . '/hrm';
    foreach ([
        'Service/AttendanceLegacyRoster', 'Service/AttendanceLegacyFormula', 'Service/AttendanceLegacyPeriod',
        'Service/AttendanceLegacyWorkday', 'Service/WorkdayAnalysisService',
        'Model/Table/AttendanceLogsTable', 'Model/Table/WorkdaysTable', 'Model/Entity/Workday',
    ] as $file) {
        require $source . '/src/' . $file . '.php';
    }
}

[$db, $tables] = Fixture::environment(v1Fallback: $mode === 'v1');
FactoryLocator::add('Table', $tables);
Fixture::calendars($db);
foreach (Fixture::CASES as $id => $description) {
    $employment = match ($id) {
        1 => ['date_employment' => '2025-12-31 15:00:00', 'date_quit' => '2026-01-01 00:00:00'],
        2 => ['date_employment' => '2025-12-15 11:00:00', 'date_quit' => '2025-12-16 23:59:59'],
        24 => ['date_quit' => '2025-12-02 00:00:00'],
        default => [],
    };
    $grade = match ($id) {
        13 => 2,
        14 => 3,
        17 => null,
        18 => 90,
        default => 1,
    };
    Fixture::employee($db, $id, $employment, $grade, match ($id) { 1, 25 => 12, 6 => null, default => 11 });
}
Fixture::employee($db, 99, ['is_deleted' => true]);
$db->insert('att_grade_types', ['id' => 90, 'tracking_method_type' => 'NoInOut', 'is_deleted' => true]);
$db->insert('work_histories', ['employee_id' => 3, 'org_structure_id' => 12, 'date_effective' => '2025-12-15 13:30:00']);
$db->insert('att_grades', ['employee_id' => 3, 'att_grade_type_id' => 2, 'date_effective' => '2025-12-16 00:00:00']);
$db->insert('att_grades', ['employee_id' => 22, 'att_grade_type_id' => 2, 'date_effective' => '2025-11-01 00:00:00']);
$db->insert('workdays', ['id' => 900, 'employee_id' => 4, 'work_date' => '2025-12-03 14:00:00', 'status' => 'Manual']);
$db->insert('workdays', ['id' => 901, 'employee_id' => 4, 'work_date' => '2025-12-03 00:00:00', 'status' => 'Machine']);
$db->insert('workdays', ['id' => 902, 'employee_id' => 4, 'work_date' => '2025-11-30 00:00:00', 'status' => 'Machine']);
Fixture::roster($db, 5, 0, 'Off', '2025-12-13 00:00:00', '2025-12-13 00:00:00');
Fixture::roster($db, 15, 0, 'Daily', '2025-12-25 00:00:00', '2025-12-25 00:00:00');
Fixture::roster($db, 16, 987, 'Daily', '2025-12-01 00:00:00');
Fixture::roster($db, 21, 1, 'Daily', '2025-12-20 00:00:00');
Fixture::roster($db, 21, 2, 'Switch', '2025-12-20 00:00:00');
Fixture::roster($db, 23, 0, 'Off', '2025-12-14 00:00:00', '2025-12-14 00:00:00');
Fixture::roster($db, 24, 5, 'Daily', '2025-12-01 00:00:00');
Fixture::roster($db, 25, 0, 'Off', '2025-12-07 00:00:00', '2025-12-07 00:00:00');
$db->insert('shifts', ['id' => 987, 'time_start' => '2000-01-01 08:00:00', 'time_end' => '2000-01-01 17:00:00', 'is_deleted' => 1]);
$db->insert('shifts', [
    'id' => 5, 'time_start' => '2000-01-01 00:00:00', 'time_end' => '2000-01-01 01:00:00', 'before_hours' => 1,
]);

foreach ([3, 4] as $id) {
    $db->insert('shifts', [
        'id' => $id, 'time_start' => '2000-01-01 03:00:00', 'time_end' => '2000-01-01 05:30:00',
    ]);
}
Fixture::logs($db, 1, '2025-12-31', ['20:59:59', '21:00:00', ['23:59:59', 'In', 'D1', true]]);
Fixture::logs($db, 1, '2026-01-01', ['07:00:00', '07:00:01']);
Fixture::logs($db, 2, '2025-12-15', [['08:00:01', 'In', 'A'], ['08:00:01', 'Out', 'B']]);
Fixture::logs($db, 5, '2025-12-13', ['08:00:00', '17:00:00']);
Fixture::logs($db, 7, '2025-12-06', [['08:30:00', 'Out']]);
Fixture::logs($db, 8, '2025-12-06', [['12:30:00', 'In']]);
Fixture::logs($db, 10, '2025-12-06', ['13:06:03', '16:50:02']);
Fixture::logs($db, 11, '2025-12-06', ['10:31:00', '17:00:00']);
Fixture::logs($db, 12, '2025-12-06', ['08:00:00', '17:00:00']);
Fixture::logs($db, 14, '2025-12-30', ['08:01:00']);
Fixture::logs($db, 19, '2025-12-04', ['08:01:00', '16:55:00']);
Fixture::logs($db, 21, '2025-12-20', ['22:02:23']);
Fixture::logs($db, 21, '2025-12-21', ['06:00:01']);
Fixture::logs($db, 23, '2025-12-14', ['03:10:00', '05:00:00']);
Fixture::logs($db, 24, '2025-11-30', ['23:59:59']);
Fixture::logs($db, 24, '2025-12-01', ['00:00:00', '00:00:01']);
Fixture::logs($db, 25, '2025-12-06', ['22:00:00']);
Fixture::logs($db, 25, '2025-12-07', ['06:00:00']);
Fixture::leave($db, 10, 'FirstHalfShift', '2025-12-06 00:00:00', '2025-12-06 23:59:59');
Fixture::leave($db, 11, 'MiddleShift', '2025-12-06 09:15:00', '2025-12-06 10:00:00');
Fixture::leave($db, 12, 'FirstHalfShift', '2025-12-06 00:00:00', '2025-12-06 23:59:59');
Fixture::leave($db, 12, 'LastHalfShift', '2025-12-06 00:00:00', '2025-12-06 23:59:59');
Fixture::leave($db, 13, 'Full', '2025-12-06 00:00:00', '2025-12-06 23:59:59', status: 'Pending');
Fixture::leave($db, 15, 'Full', '2025-12-24 00:00:00', '2025-12-26 23:59:59');
$db->insert('pregnancies', ['employee_id' => 11, 'date_start' => '2025-12-01 00:00:00', 'date_end' => '2025-12-10 00:00:00', 'early_type' => 'Late']);
$db->insert('business_trips', ['employee_id' => 20, 'status' => 'Approved', 'date_start_actual' => '2025-12-25 10:00:00', 'date_end_actual' => '2025-12-28 10:00:00']);
$db->insert('maternities', ['employee_id' => 20, 'date_start' => '2025-12-27 00:00:00', 'date_end' => '2025-12-28 00:00:00', 'date_end_real' => '2025-12-30 00:00:00']);
$db->insert('duty_types', ['id' => 1, 'period_mask' => 4]);
$db->insert('employee_duties', ['employee_id' => 19, 'duty_date' => '2025-12-04', 'status' => 'Approved', 'duty_type_id' => 1]);
$db->insert('employee_duties', ['employee_id' => 19, 'duty_date' => '2025-12-05', 'status' => 'Draft', 'duty_type_id' => 1]);
$db->insert('duty_rests', ['employee_id' => 19, 'rest_date' => '2025-12-05', 'status' => 'Approved']);
$db->insert('overtimes', ['employee_id' => 19, 'work_date' => '2025-12-04 00:00:00', 'status' => 'Approved']);

$service = new WorkdayAnalysisService();
$window = ['start' => '2025-12-01 00:00:00', 'stop' => '2026-01-02 00:00:00'];
$ids = array_keys(Fixture::CASES);
if ($mode === 'v1') {
    $raw = (new ReflectionMethod($service, 'load'))->invoke($service, 'AttendanceLogs', [
        'employee_id IN' => $ids, 'time_log >=' => $window['start'], 'time_log <' => $window['stop'],
    ]);
} else {
    $raw = $tables->get('AttendanceLogs')->find('forAnalysis', employeeIds: $ids, start: $window['start'], stop: $window['stop'])
        ->enableHydration(false)->all()->toList();
}
$selectedLogs = array_map(static fn(array $row): array => [
    'employee_id' => (int)$row['employee_id'],
    'time_log' => $row['time_log'] instanceof DateTimeInterface ? $row['time_log']->format('Y-m-d H:i:s') : $row['time_log'],
    'log_type' => $row['log_type'],
], $raw);
sort($selectedLogs);
Configure::write('HRM.workdayWriteEnabled', true);
$preview = $service->analyse(Fixture::MONTH, [], 42, true);
Configure::write('HRM.dutyAnalysisEnabled', true);
$run = $service->analyse(Fixture::MONTH, [], 42, false);
$rows = $db->execute('SELECT * FROM workdays ORDER BY employee_id, work_date, id')->fetchAll('assoc');
foreach ($rows as &$row) {
    unset($row['created'], $row['modified']);
}
unset($row);
echo json_encode([
    'cases' => Fixture::CASES,
    'selected_logs' => $selectedLogs,
    'preview' => $preview,
    'write' => $run,
    'rows' => $rows,
], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
