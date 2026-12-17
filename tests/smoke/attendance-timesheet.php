<?php
declare(strict_types=1);

use App\Service\Excel\ExcelResponseService;
use App\Service\Report\AttendanceTimesheetExcelExporter;
use App\Service\Report\AttendanceTimesheetReportService;
use App\Test\Support\TimesheetFixture;
use Cake\Http\Response;

if (PHP_SAPI !== 'cli' || !in_array($argv[1] ?? '', ['100', '500', '1000'], true)) {
    throw new InvalidArgumentException('Usage: php tests/smoke/attendance-timesheet.php 100|500|1000');
}

require dirname(__DIR__) . '/bootstrap.php';

$count = (int)$argv[1];
[$db] = TimesheetFixture::environment();
TimesheetFixture::populate($db, $count);
$service = new AttendanceTimesheetReportService($db);
$filters = ['attendance_month' => '2025-12'];
memory_reset_peak_usage();
$web = $service->build($filters, 1);
$peak = memory_get_peak_usage(true);
$info = $web['metadata'];
unset($web);
memory_reset_peak_usage();
$start = microtime(true);
$report = $service->build($filters);
if ($report['metadata']['version'] !== $info['version'] || $report['grand_total']['total_work_days'] != 31 * $count) {
    throw new RuntimeException('Report mismatch.');
}
$book = (new AttendanceTimesheetExcelExporter())->create($report);
$response = (new ExcelResponseService())->download(new Response(), $book, 'benchmark.xlsx');
$size = 0;
ob_start(static function (string $chunk) use (&$size): string {
    $size += strlen($chunk);

    return '';
}, 65536);
try {
    $response->getBody()->getContents();
} finally {
    ob_end_clean();
}
printf(
    "%d employees, %d data queries per report, web %d ms / %.1f MiB, XLSX incl. query %.0f ms / %.1f MiB, %d bytes\n",
    $count,
    $info['queries'],
    $info['elapsed_ms'],
    $peak / 1048576,
    (microtime(true) - $start) * 1000,
    memory_get_peak_usage(true) / 1048576,
    $size,
);
