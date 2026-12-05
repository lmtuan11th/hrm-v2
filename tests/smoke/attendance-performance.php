<?php
declare(strict_types=1);

use App\Service\AttendanceCalculationService;
use App\Test\Support\AttendanceFixture as Fixture;
use App\Test\Support\WorkdayFixture as Workdays;
use Cake\Core\Configure;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\ConnectionManager;
use Psr\Log\AbstractLogger;

$employees = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT);
$days = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
$mode = $argv[3] ?? '';
if (PHP_SAPI !== 'cli' || $employees < 1 || $employees > 1000 || $days < 1 || $days > 31 || !in_array($mode, ['preview', 'write'], true)) {
    fwrite(STDERR, "Usage: php tests/smoke/attendance-performance.php employees days preview|write\n");
    exit(2);
}

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/Support/AttendanceFixture.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (ConnectionManager::configured() !== []) {
    throw new RuntimeException('No configured datasource is allowed in this benchmark.');
}
[$db, $tables] = Fixture::environment();
if (!$db->getDriver() instanceof Sqlite || $db->getDriver()->config()['database'] !== ':memory:') {
    throw new RuntimeException('This benchmark requires private SQLite memory.');
}
Fixture::calendars($db);
for ($employee = 1; $employee <= $employees; $employee++) {
    Workdays::employee($db, $employee);
    for ($day = 1; $day <= $days; $day++) {
        Fixture::workday($db, $employee, sprintf('2025-12-%02d', $day));
    }
}
Configure::write('HRM.attendanceWriteEnabled', $mode === 'write');
$logger = new class extends AbstractLogger {
    public int $statements = 0;
    public float $readMs = 0;
    public float $writeMs = 0;

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $query = $context['query']->getContext();
        $this->statements++;
        if (preg_match('/^\s*(INSERT|UPDATE|DELETE)\b/i', $query['query'])) {
            $this->writeMs += $query['took'];
        } else {
            $this->readMs += $query['took'];
        }
    }
};
$db->getDriver()->setLogger($logger);
$service = new AttendanceCalculationService($tables);
memory_reset_peak_usage();
$firstResult = null;
$start = hrtime(true);
$result = $service->calculate(Fixture::MONTH, [], 42, $mode === 'preview', static function () use ($start, &$firstResult): void {
    $firstResult ??= (hrtime(true) - $start) / 1e6;
});
$total = (hrtime(true) - $start) / 1e6;
$peak = memory_get_peak_usage();
$response = json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
$stats = [
    'employees' => $employees, 'days' => $days, 'mode' => $mode,
    'time_ms' => round($total, 2), 'first_result_ms' => round($firstResult ?? 0.0, 2),
    'queries' => $logger->statements, 'read_execute_ms' => round($logger->readMs, 1),
    'write_execute_ms' => round($logger->writeMs, 1), 'peak_bytes' => $peak,
    'php_ms' => round($total - $logger->readMs - $logger->writeMs, 2),
    'response_bytes' => strlen($response), 'response_sha256' => hash('sha256', $response),
    'calculated' => $result['calculated'], 'skipped' => $result['skipped'],
    'headers' => (int)$db->execute('SELECT COUNT(*) FROM attendances')->fetchColumn(0),
    'items' => (int)$db->execute('SELECT COUNT(*) FROM attendance_items')->fetchColumn(0),
];
echo json_encode($stats, JSON_THROW_ON_ERROR), PHP_EOL;
exit($stats['calculated'] === $employees && $stats['items'] === ($mode === 'write' ? $employees * $days : 0) ? 0 : 1);
