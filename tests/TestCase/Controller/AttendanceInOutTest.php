<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class AttendanceInOutTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private const PERIOD = '?date_from=2025-12-01&date_to=2025-12-31';
    private const DATA = '/reports/get-attendance-in-out' . self::PERIOD;
    private const EXPORT = '/reports/export-attendance-in-out' . self::PERIOD;
    private const OPTIONS = '/reports/get-attendance-in-out-options';
    private const LOOKUP = '/reports/in-out-employees?keyword=00001';
    private const PAGE = '/reports/attendance-in-out';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = AttendanceFixture::environment(extraAliases: ['Positions', 'JobTitles', 'Locations']);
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
        $code = 'reports.attendance_in_out.' . $action;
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

    public function testSavedResultsAndEvidence(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        WorkdayFixture::employee($this->db, 2, grade: 3);
        $empty = ['in_time' => null, 'out_time' => null];
        $root = ['in_time_root' => '2025-12-01 07:55:00', 'out_time_root' => '2025-12-01 17:01:00'];
        AttendanceFixture::workday($this->db, 1, '2025-12-01', ['data_type' => 'Valid', 'work_hours' => 9.58] + $root);
        AttendanceFixture::workday($this->db, 1, '2025-12-02', [
            'in_time' => null, 'out_time_root' => '2025-12-02 17:00:00', 'data_type' => 'MissIn', 'work_hours' => 0,
        ]);
        AttendanceFixture::workday($this->db, 1, '2025-12-03', ['out_time' => null, 'data_type' => 'MissOut']);
        AttendanceFixture::workday($this->db, 1, '2025-12-04', $empty + ['data_type' => 'MissInOut']);
        AttendanceFixture::workday($this->db, 1, '2025-12-05', $empty + ['leave_type_id' => 4, 'data_type' => 'Valid']);
        AttendanceFixture::workday($this->db, 1, '2025-12-06', $empty + ['workday_type' => 'Weekend']);
        AttendanceFixture::workday($this->db, 1, '2025-12-07', $empty + ['workday_type' => 'Holiday']);
        AttendanceFixture::workday($this->db, 1, '2025-12-08', [
            'status' => 'Manual', 'in_time' => '2025-12-08 08:41:00', 'data_type' => 'MissIn',
        ]);
        AttendanceFixture::workday($this->db, 2, '2025-12-01', $root + ['data_type' => 'Valid']);
        AttendanceFixture::workday($this->db, 1, '2025-12-09', ['is_deleted' => 1]);
        AttendanceFixture::workday($this->db, 1, '2026-01-01');
        $report = $this->data();
        self::assertSame([
            'employees' => 2, 'rows' => 9, 'work_hours' => 9.58, 'valid' => 2, 'missing' => 3, 'manual' => 1,
        ], $report['summary']);
        $rows = $report['rows'];
        self::assertSame('Đơn vị A', $rows[0]['org_structure_name']);
        self::assertSame('2025-12-01 08:00:00', $rows[0]['in_time']);
        self::assertSame('2025-12-01 17:00:00', $rows[0]['out_time']);
        self::assertSame(9.58, $rows[0]['work_hours']);
        self::assertSame(0, $rows[1]['work_hours']);
        self::assertNull($rows[2]['work_hours']);
        self::assertSame('LV-4', $rows[4]['leave_code']);
        self::assertSame('Nghỉ theo lịch', $rows[5]['day_label']);
        self::assertSame('Ngày lễ', $rows[6]['day_label']);
        self::assertSame('2025-12-08 08:41:00', $rows[7]['in_time']);
        self::assertSame([
            'valid', 'missing_in', 'missing_out', 'missing_both', 'valid', 'exempt', 'exempt', 'manual', 'exempt',
        ], array_column($rows, 'attendance_status'));
        self::assertFalse($rows[8]['attended']);
        $actual = $this->data(self::DATA . '&attended_only=1')['rows'];
        self::assertSame(['valid', 'missing_in'], array_column($actual, 'attendance_status'));
        self::assertNull($actual[1]['in_time']);
        self::assertCount(1, $this->data(self::DATA . '&attendance_status=manual&attended_only=0')['rows']);
    }

    public function testPermissionsOptionsAndValidation(): void
    {
        foreach ([self::DATA, self::OPTIONS, self::LOOKUP, self::EXPORT] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->grant('export');
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant();
        $this->get(self::PAGE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="ioExcel"');
        $this->assertResponseContains('Báo cáo giờ vào/ra');
        $this->assertResponseContains('get-attendance-in-out-options');
        self::assertNotEmpty($this->data(self::OPTIONS)['orgs']);
        self::assertSame([], $this->data()['rows']);
        self::assertNull($this->data()['summary']['work_hours']);
        $invalid = [
            self::EXPORT,
            self::EXPORT . '&layout=other',
            self::DATA . '&attendance_status=absent',
            self::DATA . '&attended_only=2',
            self::DATA . '&sort=password',
            self::DATA . '&location_id=999',
            '/reports/get-attendance-in-out?date_from=2025-12-01&date_to=2026-01-01',
            '/reports/get-attendance-in-out?date_from=2025-12-02&date_to=2025-12-01',
        ];
        foreach ($invalid as $url) {
            $this->get($url);
            $this->assertResponseCode(422);
        }
        foreach (['page=0', 'employee_id=-1', 'org_structure_ids[]=bad', 'position_id[]=1'] as $arg) {
            $this->get(self::DATA . '&' . $arg);
            $this->assertResponseCode(400);
        }
        $this->post(self::DATA, []);
        $this->assertResponseCode(405);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->get(self::PAGE);
        $this->assertResponseNotContains('id="ioExcel"');
    }

    private function transfer(): void
    {
        WorkdayFixture::employee($this->db, 1, ['code' => '00001', 'employee_name' => '=1+1']);
        $this->db->insert('positions', ['id' => 1, 'position_name' => 'Trưởng nhóm']);
        $this->db->insert('job_titles', ['id' => 2, 'job_title_name' => 'Kỹ sư']);
        $this->db->insert('locations', ['id' => 3, 'location_name' => 'Địa điểm']);
        $this->db->update('work_histories', ['date_expiry' => '2025-12-15 00:00:00'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-16 10:30:00',
            'position_id' => 1, 'job_title_id' => 2, 'location_id' => 3, 'date_quit' => '2026-01-01 00:00:00',
        ]);
        $this->db->update('shifts', ['code' => 'N2'], ['id' => 2]);
        AttendanceFixture::workday($this->db, 1, '2025-12-15', ['work_hours' => 8, 'data_type' => 'Valid']);
        AttendanceFixture::workday($this->db, 1, '2025-12-15', [
            'in_time' => '2025-12-15 22:00:00', 'out_time' => '2025-12-16 06:00:00',
            'shift_id' => 2, 'work_hours' => 7.25, 'data_type' => 'Valid',
        ]);
        AttendanceFixture::workday($this->db, 1, '2025-12-16', ['work_hours' => 0, 'data_type' => 'Valid']);
    }

    public function testHistoricalFiltersAndAmbiguity(): void
    {
        $this->grant();
        $this->transfer();
        self::assertSame('Kỹ sư', $this->data(self::OPTIONS)['job_titles'][0]['name']);
        self::assertCount(3, $this->data(self::DATA . '&org_structure_ids[]=10&employee_id=1')['rows']);
        self::assertCount(2, $this->data(self::DATA . '&org_structure_ids[]=11')['rows']);
        foreach (['org_structure_ids[]=12', 'job_title_id=2', 'location_id=3', 'position_id=1'] as $arg) {
            $rows = $this->data(self::DATA . '&' . $arg)['rows'];
            self::assertCount(1, $rows);
            self::assertSame('2025-12-16', $rows[0]['work_date']);
            self::assertSame('Đơn vị B', $rows[0]['org_structure_name']);
            self::assertSame('Trưởng nhóm', $rows[0]['position_name']);
            self::assertSame('Địa điểm', $rows[0]['location_name']);
        }
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'date_effective' => '2025-12-16 11:00:00', 'org_structure_id' => 11,
            'date_expiry' => '2025-12-16 23:59:59',
        ]);
        AttendanceFixture::workday($this->db, 1, '2026-01-01');
        $report = $this->data('/reports/get-attendance-in-out?date_from=2025-12-15&date_to=2026-01-01');
        self::assertCount(4, $report['rows']);
        self::assertSame([null, null, 'overlap', 'gap'], array_column($report['rows'], 'history_issue'));
        self::assertCount(2, $report['warnings']);
        self::assertNull($report['rows'][2]['org_structure_name']);
        self::assertSame(15.25, $report['summary']['work_hours']);
        self::assertCount(0, $this->data(self::DATA . '&org_structure_ids[]=12')['rows']);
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
        $file = tempnam(sys_get_temp_dir(), 'in-out-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    public function testReadOnlyWebAndBothExcelLayouts(): void
    {
        $this->grant();
        $this->grant('export');
        $this->transfer();
        $this->db->execute('PRAGMA query_only = ON');
        $before = $this->db->execute('SELECT total_changes()')->fetchColumn(0);
        $this->get(self::PAGE);
        $this->assertResponseOk();
        $this->data(self::OPTIONS);
        self::assertNotEmpty($this->data(self::LOOKUP));
        $report = $this->data();
        self::assertSame('2025-12-16 06:00:00', $report['rows'][1]['out_time']);
        $book = $this->workbook(self::EXPORT . '&version=' . $report['version']);
        $sheet = $book->getActiveSheet();
        self::assertSame('00001', $sheet->getCell('B6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('C6')->getDataType());
        self::assertSame('=1+1', $sheet->getCell('C6')->getValue());
        self::assertSame('D6', $sheet->getFreezePane());
        self::assertSame('15/12/2025', $sheet->getCell('H7')->getFormattedValue());
        self::assertSame('22:00', $sheet->getCell('I7')->getFormattedValue());
        self::assertSame('06:00 (+1)', $sheet->getCell('J7')->getFormattedValue());
        self::assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('J7')->getDataType());
        self::assertSame(7.25, $sheet->getCell('K7')->getValue());
        self::assertSame(0.0, $sheet->getCell('K8')->getValue());
        self::assertSame(7.5, $sheet->getCell('P7')->getValue());
        self::assertSame('N2', $sheet->getCell('O7')->getValue());
        $book->disconnectWorksheets();
        $book = $this->workbook('/reports/export-attendance-in-out?date_from=2025-12-15&date_to=2026-01-01&layout=horizontal');
        $sheet = $book->getActiveSheet();
        self::assertSame('H7', $sheet->getFreezePane());
        self::assertContains('H5:O5', $sheet->getMergeCells());
        self::assertSame('15/12/2025', $sheet->getCell('H5')->getFormattedValue());
        self::assertSame('01/01/2026', $sheet->getCell('EN5')->getFormattedValue());
        self::assertSame('Đơn vị A', $sheet->getCell('D7')->getValue());
        self::assertSame('Đơn vị A', $sheet->getCell('D8')->getValue());
        self::assertSame('Đơn vị B', $sheet->getCell('D9')->getValue());
        self::assertSame(8.0, $sheet->getCell('J7')->getValue());
        self::assertSame(7.25, $sheet->getCell('J8')->getValue());
        self::assertNull($sheet->getCell('J9')->getValue());
        self::assertSame(0.0, $sheet->getCell('R9')->getValue());
        $book->disconnectWorksheets();
        self::assertSame($before, $this->db->execute('SELECT total_changes()')->fetchColumn(0));
    }

    public function testMultipleBatchesPagingStableSortAndExportBeyondFirstPage(): void
    {
        $this->grant();
        $this->grant('export');
        for ($id = 1; $id <= 17; $id++) {
            WorkdayFixture::employee($this->db, $id, ['code' => sprintf('%05d', $id)]);
            for ($d = 1; $d <= 31; $d++) {
                $day = sprintf('2025-12-%02d', $d);
                AttendanceFixture::workday($this->db, $id, $day, [
                    'work_date' => "$day 23:59:59", 'data_type' => 'Valid', 'work_hours' => 0.1,
                ]);
            }
        }
        $report = $this->data(self::DATA . '&sort=employee_code&direction=desc&page=11');
        self::assertCount(27, $report['rows']);
        self::assertSame('00001', $report['rows'][0]['employee_code']);
        self::assertSame(501, $report['rows'][0]['number']);
        self::assertSame('Đơn vị A', $report['rows'][0]['org_structure_name']);
        self::assertSame('2025-12-31', $report['rows'][26]['work_date']);
        self::assertSame(17, $report['summary']['employees']);
        self::assertSame(52.7, $report['summary']['work_hours']);
        self::assertSame(527, $report['summary']['valid']);
        self::assertSame(11, $report['pagination']['pages']);
        $args = '&sort=employee_code&direction=desc&version=' . $report['version'];
        $book = $this->workbook(self::EXPORT . '&page=11' . $args);
        self::assertSame('00017', $book->getActiveSheet()->getCell('B6')->getValue());
        self::assertSame('00001', $book->getActiveSheet()->getCell('B532')->getValue());
        $book->disconnectWorksheets();
        $this->db->update('workdays', ['work_hours' => 0.2], ['id' => 1]);
        $this->get(self::EXPORT . $args);
        $this->assertResponseCode(409);
    }

    public function testDutyWithoutLogsDoesNotAddWorkdaysTimesOrHours(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        AttendanceFixture::rest($this->db, 1, '2025-12-01', '2025-12-02');
        self::assertSame([], $this->data()['rows']);
        AttendanceFixture::workday($this->db, 1, '2025-12-01', [
            'in_time' => null, 'out_time' => null, 'workday_type' => 'Weekend',
        ]);
        WorkdayFixture::logs($this->db, 1, '2025-12-01', ['08:00:00', '16:00:00']);
        $rows = $this->data()['rows'];
        self::assertCount(1, $rows);
        self::assertNull($rows[0]['in_time']);
        self::assertNull($rows[0]['out_time']);
        self::assertNull($rows[0]['work_hours']);
        self::assertSame([], $this->data(self::DATA . '&attended_only=1')['rows']);
    }

    public function testGradeChangeAndFilledTimesWithoutEvidence(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1, grade: 3);
        $this->db->insert('att_grades', [
            'employee_id' => 1, 'att_grade_type_id' => 1, 'date_effective' => '2025-12-02 00:00:00',
        ]);
        foreach (['2025-12-01', '2025-12-02'] as $date) {
            AttendanceFixture::workday($this->db, 1, $date, [
                'in_time_root' => "$date 08:00:00", 'out_time_root' => "$date 17:00:00",
                'data_type' => 'Valid', 'work_hours' => 8,
            ]);
        }
        AttendanceFixture::workday($this->db, 1, '2025-12-03', ['data_type' => 'Valid', 'work_hours' => 8]);
        $all = $this->data();
        self::assertSame([false, true, false], array_column($all['rows'], 'attended'));
        self::assertSame(24, $all['summary']['work_hours']);
        $filtered = $this->data(self::DATA . '&attended_only=1');
        self::assertSame(['2025-12-02'], array_column($filtered['rows'], 'work_date'));
        self::assertSame(8, $filtered['summary']['work_hours']);
    }

    public function testRoleAccessAndSparseHorizontalExportLimit(): void
    {
        $this->grant();
        $this->grant('export');
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'name' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 42]);
        foreach ([1, 2] as $id) {
            $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => $id]);
        }
        $this->db->delete('user_permissions', ['user_id' => 42]);
        for ($id = 1; $id <= 710; $id++) {
            WorkdayFixture::employee($this->db, $id);
            AttendanceFixture::workday($this->db, $id, '2025-12-01');
        }
        self::assertSame(710, $this->data()['summary']['employees']);
        $this->get(self::EXPORT . '&layout=horizontal');
        $this->assertResponseCode(422);
        $this->get(self::EXPORT . '&layout=horizontal&employee_id=2');
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
    }
}
