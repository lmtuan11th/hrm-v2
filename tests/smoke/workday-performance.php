<?php
declare(strict_types=1);

use App\Service\WorkdayAnalysisService;
use App\Test\Support\WorkdayFixture as Fixture;
use Psr\Log\AbstractLogger;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$employees = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT);
$days = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
if ($employees < 1 || $employees > 1000 || $days < 1 || $days > 31) {
    fwrite(STDERR, "Usage: php tests/smoke/workday-performance.php employees days\n");
    exit(2);
}

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__) . '/Support/WorkdayFixture.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');
[$db, $tables] = Fixture::environment();
Fixture::calendars($db);
$first = 32 - $days;
for ($employee = 1; $employee <= $employees; $employee++) {
    Fixture::employee($db, $employee, ['date_employment' => sprintf('2025-12-%02d 00:00:00', $first)]);
    for ($day = $first; $day <= 31; $day++) {
        Fixture::logs($db, $employee, sprintf('2025-12-%02d', $day), ['08:02:03', '16:59:58']);
    }
}

$logger = new class extends AbstractLogger {
    public int $queries = 0;
    public float $sqlMilliseconds = 0.0;

    public function log($level, string|Stringable $message, array $context = []): void
    {
        $this->queries++;
        $this->sqlMilliseconds += (float)($context['query']->getContext()['took'] ?? 0.0);
    }
};
$db->getDriver()->setLogger($logger);
memory_reset_peak_usage();
$before = memory_get_usage();
$start = hrtime(true);
$result = (new WorkdayAnalysisService($tables))->analyse(Fixture::MONTH, [], 42, true);
$time = (hrtime(true) - $start) / 1e6;
$benchmark = [
    'employees' => $employees,
    'days_per_employee' => $days,
    'sql_statements_including_schema' => $logger->queries,
    'elapsed_ms' => round($time, 2),
    'sql_ms' => round($logger->sqlMilliseconds, 2),
    'php_including_hydration_and_analysis_ms' => round($time - $logger->sqlMilliseconds, 2),
    'peak_bytes' => memory_get_peak_usage(),
    'incremental_peak_bytes' => memory_get_peak_usage() - $before,
    'preview_json_bytes' => strlen(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
    'calculated' => $result['calculated'],
    'skipped' => $result['skipped'],
];
$plan = $db->execute("EXPLAIN QUERY PLAN
    SELECT employee_id, time_log, log_type FROM attendance_logs
    WHERE employee_id IN (1,2,3) AND time_log >= '2025-12-01 00:00:00' AND time_log < '2026-01-02 00:00:00'
        AND (is_deleted = 0 OR is_deleted IS NULL)")->fetchAll('assoc');
$benchmark['plan'] = array_column($plan, 'detail');
echo json_encode($benchmark, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), PHP_EOL;
exit($result['calculated'] === $employees && $result['skipped'] === 0 ? 0 : 1);
