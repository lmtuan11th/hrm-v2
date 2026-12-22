<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\OrgStructureHierarchyService;
use App\Service\Report\AttendanceMissingLogsReportService;
use App\Service\Report\AttendanceMissingLogsSource;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class AttendanceMissingLogsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private AttendanceMissingLogsSource $source;
    private const DETAIL = '/reports/get-attendance-missing-log-detail' . self::PERIOD
        . '&person=1&day=2025-12-01&shift=1';
    private const ABSENT = ['in_time' => null, 'out_time' => null];
    private const PERIOD = '?date_from=2025-12-01&date_to=2025-12-31';
    private const DATA = '/reports/get-attendance-missing-logs' . self::PERIOD;
    private const EXPORT = '/reports/export-attendance-missing-logs' . self::PERIOD;
    private const OPTIONS = '/reports/get-attendance-missing-logs-options';
    private const LOOKUP = '/reports/missing-logs-employees?keyword=00001';
    private const PAGE = '/reports/attendance-missing-logs';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = AttendanceFixture::environment(extraAliases: [
            'Positions', 'JobTitles', 'Locations', 'EmployeeTypes', 'EmployeeGroups',
        ], direct: true);
        $this->source = new AttendanceMissingLogsSource(
            $tables->get('WorkHistories'),
            new OrgStructureHierarchyService($tables->get('OrgStructures')),
        );
        AttendanceFixture::calendars($this->db);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $action = 'view'): void
    {
        $code = 'reports.attendance_missing_logs.' . $action;
        $id = $action === 'view' ? 1 : 2;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'reports']);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(string $url = self::DATA): array
    {
        $this->get($url);
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    private function workbook(string $url): Spreadsheet
    {
        $this->get($url);
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'missing-logs-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    private function day(int $day, array $fields = [], int $id = 1): void
    {
        AttendanceFixture::workday($this->db, $id, sprintf('2025-12-%02d', $day), $fields);
    }

    public function testMissingCountsMultipleShiftsAnomaliesAndLogWindow(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        $this->day(1, ['in_time' => null]);
        $this->day(1, ['shift_id' => 2, 'in_time' => '2025-12-01 22:01:00', 'out_time' => null]);
        $this->day(2, self::ABSENT);
        $this->day(3);
        $this->day(4, ['out_time' => '2025-12-04 07:30:00']);
        $this->day(5, ['work_hours' => 2] + self::ABSENT);
        $this->day(6, ['out_time' => '2025-12-06 23:59:00']);
        $this->day(7, self::ABSENT);
        $this->day(7);
        WorkdayFixture::logs($this->db, 1, '2025-12-01', ['08:05:00', '17:00:00', '22:01:00', ['09:00:00', 1, 1, 1]]);
        $this->db->execute('PRAGMA query_only=ON');
        $report = $this->data();
        self::assertSame([
            'MissingIn', 'MissingOut', 'MissingBoth', 'InvalidTime', 'NeedsReview', 'InvalidTime', 'NeedsReview',
        ], array_column($report['rows'], 'status'));
        self::assertSame([
            'days' => 2, 'missing_in' => 1, 'missing_out' => 1, 'missing_both' => 1,
            'missing_count' => 4, 'review' => 4, 'not_analyzed' => 0, 'employees' => 1,
        ], $report['summary']);
        self::assertCount(3, $this->data(self::DATA . '&review=0')['rows']);
        self::assertCount(4, $this->data(self::DATA . '&review=1')['rows']);
        self::assertSame('2025-12-03', $this->data(self::DATA . '&status=Valid')['rows'][0]['work_date']);
        $detail = $this->data(self::DETAIL);
        self::assertCount(2, $detail['logs']['items']);
        self::assertNull($detail['row']['in_time']);
        self::assertNull($detail['row']['in_time_root']);
        self::assertCount(2, $this->data(str_replace('day=2025-12-01', 'day=2025-12-07', self::DETAIL))['records']);
    }

    public function testApprovedLeaveTripOffAndUnapprovedLeave(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        foreach (['Full', 'FirstHalfShift', 'LastHalfShift', 'Full'] as $i => $type) {
            $date = '2025-12-0' . ($i + 1) . ' 00:00:00';
            WorkdayFixture::leave($this->db, 1, $type, $date, $date, status: $i === 3 ? 'Pending' : 'Approved');
        }
        $this->day(1, self::ABSENT);
        $this->day(2, ['in_time' => '2025-12-02 13:00:00', 'out_time' => null]);
        $this->day(3, ['in_time' => null, 'out_time' => '2025-12-03 12:00:00']);
        $this->day(4, self::ABSENT);
        $this->day(5, ['workday_type' => 'Weekend', 'shift_id' => null] + self::ABSENT);
        $this->day(6, ['workday_type' => 'Holiday', 'shift_id' => null] + self::ABSENT);
        $this->day(7, self::ABSENT);
        $this->day(8, self::ABSENT);
        $this->db->insert('business_trips', [
            'employee_id' => 1, 'status' => 'Approved',
            'date_start_actual' => '2025-12-07 07:00:00', 'date_end_actual' => '2025-12-08 10:00:00',
        ]);
        $rows = $this->data(self::DATA . '&include_not_required=1')['rows'];
        self::assertSame([
            'NotRequired', 'MissingOut', 'MissingIn', 'MissingBoth', 'NotRequired', 'NotRequired',
            'NotRequired', 'NeedsReview',
        ], array_slice(array_column($rows, 'status'), 0, 8));
        self::assertSame('LV-4', $rows[0]['leave_code']);
        self::assertSame(4, $this->data()['summary']['missing_count']);
        $off = str_replace(['day=2025-12-01', 'shift=1'], ['day=2025-12-05', 'shift=0'], self::DETAIL);
        self::assertNull($this->data($off . '&status=NotRequired')['logs']);
    }

    public function testDutyRequirementIsIndependentFromRegularShiftAndRest(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        AttendanceFixture::rest($this->db, 1, '2025-12-01', '2025-12-02', 1);
        AttendanceFixture::rest($this->db, 1, '2025-12-04', '2025-12-05');
        $this->db->insert('employee_duties', [
            'employee_id' => 1, 'duty_type_id' => 1, 'duty_policy_id' => 1, 'duty_date' => '2025-12-03',
            'status' => 'Approved',
        ]);
        $this->day(1, self::ABSENT);
        $this->day(2, ['in_time' => '2025-12-02 13:10:00', 'out_time' => null]);
        $this->day(3, ['workday_type' => 'Weekend', 'shift_id' => null] + self::ABSENT);
        $this->day(4);
        $this->day(5, self::ABSENT);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        $report = $this->data();
        self::assertSame(['MissingBoth', 'MissingOut'], array_column($report['rows'], 'status'));
        self::assertStringContainsString('miễn log trực', $report['rows'][0]['note']);
        self::assertSame(3, $report['summary']['missing_count']);
        $rest = str_replace('day=2025-12-01', 'day=2025-12-02', self::DETAIL);
        self::assertSame('2025-12-02 13:00:00', $this->data($rest)['required_from']);
        $this->db->update('duty_policies', ['requires_attendance_log' => 1], ['id' => 1]);
        $report = $this->data();
        self::assertSame(['MissingBoth', 'MissingOut', 'NeedsReview'], array_column($report['rows'], 'status'));
        self::assertSame(3, $report['summary']['missing_count']);
        self::assertSame(1, $report['summary']['review']);
    }

    public function testPendingNightAndRosterWithoutResults(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        WorkdayFixture::employee($this->db, 2, org: null);
        $this->day(1, ['shift_id' => 2, 'in_time' => '2025-12-01 22:00:00', 'out_time' => '2025-12-02 06:00:00']);
        $this->day(2, ['shift_id' => 2, 'in_time' => '2025-12-02 22:00:00', 'out_time' => null]);
        $this->day(3, self::ABSENT);
        WorkdayFixture::roster($this->db, 1, 1, 'Off', '2025-12-05 00:00:00', '2025-12-05 00:00:00');
        $url = str_replace('12-31', '12-05', self::DATA);
        $filters = $this->data($url . '&status=all')['filters'];
        $at = function (string $instant) use ($filters): array {
            $service = new AttendanceMissingLogsReportService($this->source, new DateTimeImmutable($instant));

            return array_column($service->build($filters, 1)['rows'], 'status');
        };
        self::assertSame(['Valid', 'Pending', 'Pending', 'Pending', 'NotRequired'], $at('2025-12-03 05:59'));
        self::assertSame(['Valid', 'MissingOut', 'Pending', 'Pending', 'NotRequired'], $at('2025-12-03 10:00'));
        self::assertSame(['Valid', 'MissingOut', 'MissingBoth', 'NotAnalyzed', 'NotRequired'], $at('2025-12-04 19:00'));
        self::assertSame(1, $this->data($url . '&include_not_analyzed=1')['summary']['not_analyzed']);
        self::assertSame(3, $this->data($url)['summary']['missing_count']);
    }

    public function testContradictoryAnalysisAndPartialLeaveStayOutOfMissingTotals(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        $this->day(1, ['data_type' => 'MissInOut']);
        $this->day(2, ['in_time_root' => '2025-12-02 18:00:00', 'out_time_root' => '2025-12-02 08:00:00']);
        WorkdayFixture::leave($this->db, 1, 'FirstHalfShift', '2025-12-03 00:00:00', '2025-12-03 00:00:00');
        $this->day(3, ['in_time' => null, 'out_time' => '2025-12-03 12:45:00']);
        $this->day(4, ['shift_id' => null] + self::ABSENT);
        $this->day(5, ['data_type' => 'Valid', 'workday_type' => 'Holiday'] + self::ABSENT);
        $this->day(6, ['data_type' => 'MissIn', 'in_time' => null]);
        $this->day(7, ['data_type' => 'MissOut', 'out_time' => null]);
        $this->day(8, ['data_type' => 'MissInOut'] + self::ABSENT);
        $report = $this->data();
        self::assertSame(4, $report['summary']['review']);
        self::assertSame(4, $report['summary']['missing_count']);
        self::assertSame(7, $report['pagination']['total']);
        self::assertSame('MissInOut', $this->data(self::DETAIL)['records'][0]['data_type']);
    }

    public function testNightEvidenceAndIndependentDayShift(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->db->update('duty_policies', ['requires_attendance_log' => 1], ['id' => 1]);
        $this->db->insert('employee_duties', [
            'employee_id' => 1, 'duty_type_id' => 1, 'duty_policy_id' => 1, 'duty_date' => '2025-12-01',
            'status' => 'Approved', 'night_shift_id' => 2,
        ]);
        $this->day(1, ['out_time' => null]);
        $this->day(1, [
            'shift_id' => 2, 'in_time' => '2025-12-01 22:00:00', 'out_time' => '2025-12-02 06:00:00',
            'in_time_root' => '2025-12-01 21:59:00', 'out_time_root' => '2025-12-02 06:03:00',
        ]);
        $report = $this->data();
        self::assertSame(0, $report['summary']['review']);
        self::assertSame(1, $report['summary']['missing_count']);
        self::assertStringContainsString('bằng chứng trực', $report['rows'][0]['note']);
        $this->db->update('workdays', ['out_time_root' => null], ['shift_id' => 2]);
        $report = $this->data();
        self::assertSame(['MissingOut', 'NeedsReview'], array_column($report['rows'], 'status'));
        self::assertSame(1, $report['summary']['missing_count']);
        self::assertSame(1, $report['summary']['review']);
    }

    private function transfer(): void
    {
        WorkdayFixture::employee($this->db, 1, ['code' => '00001', 'employee_name' => '=1+1']);
        $this->db->insert('employee_types', ['id' => 4, 'employee_type_name' => 'Loại A']);
        $this->db->insert('employee_groups', ['id' => 5, 'employee_group_name' => 'Nhóm B']);
        $this->db->insert('locations', ['id' => 6, 'location_name' => 'Địa điểm']);
        $this->db->insert('positions', ['id' => 7, 'position_name' => 'Trưởng nhóm']);
        $this->db->insert('job_titles', ['id' => 8, 'job_title_name' => 'Kỹ sư']);
        $this->db->update('work_histories', ['date_expiry' => '2025-12-15 00:00:00'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-16 08:00:00',
            'employee_type_id' => 4, 'employee_group_id' => 5, 'location_id' => 6, 'position_id' => 7,
            'job_title_id' => 8, 'date_quit' => '2025-12-17 00:00:00',
        ]);
        $this->db->update('employees', ['date_quit' => '2025-12-17 00:00:00'], ['id' => 1]);
        $this->day(15, self::ABSENT);
        $this->day(16, ['shift_id' => 2, 'in_time' => null, 'out_time' => '2025-12-17 05:45:00']);
    }

    public function testFormerEmployeeWithTransferAndExportHistory(): void
    {
        $this->grant();
        $this->grant('export');
        $this->transfer();
        $filters = '&employee_id=1&org_structure_ids[]=10';
        $rows = $this->data(self::DATA . $filters)['rows'];
        self::assertCount(2, $rows);
        self::assertNotSame($rows[0]['org_structure_name'], $rows[1]['org_structure_name']);
        self::assertSame('Kỹ sư', $rows[1]['job_title_name']);
        self::assertCount(1, $this->data(self::DATA . $filters
            . '&employee_type_id=4&employee_group_id=5&position_id=7&location_id=6&job_title_id=8&shift_id=2')['rows']);
        self::assertNotEmpty($this->data(self::LOOKUP));
        $book = $this->workbook(self::EXPORT . $filters);
        self::assertSame(['Chi tiết thiếu chấm công', 'Tổng hợp theo nhân viên'], $book->getSheetNames());
        $detail = $book->getSheet(0);
        self::assertSame('D6', $detail->getFreezePane());
        self::assertSame('A5:S7', $detail->getAutoFilter()->getRange());
        self::assertSame('00001', $detail->getCell('B6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $detail->getCell('C6')->getDataType());
        self::assertSame('=1+1', $detail->getCell('C6')->getValue());
        self::assertStringContainsString('(+1)', $detail->getCell('M7')->getFormattedValue());
        $sheet = $book->getSheet(1);
        self::assertSame($rows[0]['org_structure_name'], $sheet->getCell('D6')->getValue());
        self::assertSame($rows[1]['org_structure_name'], $sheet->getCell('D7')->getValue());
        self::assertEquals(3, $sheet->getCell('I8')->getValue());
        self::assertSame('Tổng cộng', $sheet->getCell('A8')->getValue());
        $book->disconnectWorksheets();
    }

    public function testManualNoInOutAndOutOfSelection(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        WorkdayFixture::employee($this->db, 2, grade: 3);
        WorkdayFixture::employee($this->db, 3, ['is_deleted' => 1, 'code' => '00001']);
        $this->day(1, ['status' => 'Manual', 'in_time_root' => '2025-12-01 08:23:00']);
        $this->day(2, self::ABSENT);
        $this->day(1, self::ABSENT, 2);
        $this->day(1, self::ABSENT, 3);
        self::assertCount(1, $this->data()['rows']);
        $row = $this->data(self::DATA . '&adjustment=Manual')['rows'][0];
        self::assertSame('Valid', $row['status']);
        self::assertSame('2025-12-01 08:23:00', $row['in_time_root']);
        self::assertNull($row['out_time_root']);
        self::assertSame('NotRequired', $this->data(self::DATA . '&employee_id=2&status=NotRequired')['rows'][0]['status']);
        self::assertEmpty($this->data(self::LOOKUP));
        $this->get(self::DATA . '&employee_id=3');
        $this->assertResponseCode(422);
        foreach (['employee_id=2', 'org_structure_ids[]=12', 'shift_id=2', 'status=MissingIn'] as $params) {
            $this->get(self::DETAIL . '&status=all&' . $params);
            $this->assertResponseCode(404);
        }
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant('export');
        $this->get(self::EXPORT . '&employee_id=3');
        $this->assertResponseCode(422);
    }

    public function testAccessAndValidation(): void
    {
        foreach ([self::DETAIL, self::DATA, self::OPTIONS, self::LOOKUP, self::EXPORT] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->grant('export');
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant();
        $this->get(self::PAGE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="mlExcel"');
        $this->assertResponseContains('Báo cáo thiếu chấm công');
        $this->assertResponseContains('get-attendance-missing-logs-options');
        self::assertNotEmpty($this->data(self::OPTIONS)['orgs']);
        self::assertSame([], $this->data()['rows']);
        $invalid = [
            self::EXPORT,
            self::DATA . '&status=unknown',
            self::DATA . '&review=unknown',
            self::DATA . '&include_pending=2',
            self::DATA . '&adjustment=other',
            self::DATA . '&employee_group_id=555',
            self::DATA . '&org_structure_ids[]=111',
            '/reports/get-attendance-missing-logs?date_from=2025-12-01&date_to=2026-03-05',
            '/reports/get-attendance-missing-logs?date_from=2025-12-02&date_to=2025-12-01',
        ];
        foreach ($invalid as $url) {
            $this->get($url);
            $this->assertResponseCode(422);
        }
        foreach (['page=0', 'org_structure_ids[]=bad', 'employee_type_id[]=1', 'shift_id=-1'] as $arg) {
            $this->get(self::DATA . '&' . $arg);
            $this->assertResponseCode(400);
        }
        $this->post(self::DATA, []);
        $this->assertResponseCode(405);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->get(self::PAGE);
        $this->assertResponseNotContains('id="mlExcel"');
    }

    public function testWholeSelectionPaginationAndVersion(): void
    {
        $this->grant();
        $this->grant('export');
        for ($id = 1; $id <= 51; $id++) {
            WorkdayFixture::employee($this->db, $id, ['code' => sprintf('%05d', $id)]);
            $this->day(1, self::ABSENT, $id);
        }
        $report = $this->data(self::DATA . '&page=2');
        self::assertSame(51, $report['pagination']['total']);
        self::assertCount(1, $report['rows']);
        self::assertSame(51, $report['rows'][0]['number']);
        self::assertSame(51, $report['summary']['employees']);
        self::assertSame(102, $report['summary']['missing_count']);
        self::assertSame($this->data()['version'], $report['version']);
        $url = self::EXPORT . '&version=' . $report['version'];
        $book = $this->workbook($url);
        self::assertSame('00001', $book->getSheet(0)->getCell('B6')->getValue());
        self::assertSame('00051', $book->getSheet(0)->getCell('B56')->getValue());
        self::assertEquals(102, $book->getSheet(0)->getCell('R57')->getValue());
        self::assertEquals(102, $book->getSheet(1)->getCell('I57')->getValue());
        $book->disconnectWorksheets();
        $this->db->update('workdays', ['in_time' => '2025-12-01 08:00:00'], ['id' => 1]);
        $this->get($url);
        $this->assertResponseCode(409);
    }
}
