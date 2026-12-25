<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Report\AttendanceTimesheetExcelExporter;
use App\Service\Report\AttendanceTimesheetReportService as Report;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\Http\CallbackStream;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class AttendanceTimesheetTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private const DATA = '/reports/get-attendance-timesheet?attendance_month=2025-12';
    private const EXPORT = '/reports/export-attendance-timesheet?attendance_month=2025-12';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = TimesheetFixture::environment();
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $action): void
    {
        $code = 'reports.attendance_timesheet.' . $action;
        $id = $action === 'view' ? 1 : 2;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'reports']);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(string $url): array
    {
        $this->get($url);
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    public function testHistoricalUnitsAndWholeReportTotals(): void
    {
        TimesheetFixture::populate($this->db, 51);
        $this->grant('view');
        $report = $this->data(self::DATA . '&page=2');
        self::assertSame(51, $report['metadata']['total']);
        self::assertSame(2, $report['metadata']['units']);
        self::assertSame(1581, $report['grand_total']['total_work_days']);
        self::assertSame(-51, $report['grand_total']['leave_remaining']);
        self::assertSame(0, $report['grand_total']['leave_added']);
        self::assertNull($report['grand_total']['leave_previous']);
        self::assertNull($report['grand_total']['deducted_work_days']);
        self::assertCount(1, $report['groups'][0]['rows']);
        $unit = $this->data(self::DATA . '&org_structure_ids[]=11');
        self::assertSame(26, $unit['metadata']['total']);
        self::assertSame(806, $unit['groups'][0]['summary']['total_work_days']);
        self::assertSame('00001', $unit['groups'][0]['rows'][0]['employee_code']);
        $all = $this->data(self::DATA . '&org_structure_ids[]=10');
        self::assertSame(51, $all['metadata']['total']);
        self::assertSame($report['metadata']['version'], $all['metadata']['version']);
        $day = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=1&date=2025-12-01');
        self::assertSame('X', $day['cell']['symbol']);
        self::assertSame(8, $day['items'][0]['work_hours']);
    }

    public function testRightsValidationAndOptions(): void
    {
        foreach (
            [
            self::DATA, self::EXPORT, '/reports/get-attendance-timesheet-options',
            '/reports/get-attendance-timesheet-legend', '/reports/get-attendance-day-detail',
            '/reports/timesheet-employees',
            ] as $url
        ) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->grant('export');
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/reports/attendance-timesheet');
        $this->assertResponseOk();
        $this->assertResponseContains('tsExcel');
        $this->assertResponseContains('BÁO CÁO');
        self::assertCount(48, $this->data('/reports/get-attendance-timesheet-legend'));
        self::assertNotEmpty($this->data('/reports/get-attendance-timesheet-options')['orgs']);
        $this->get('/reports/get-attendance-timesheet?attendance_month=2025-13');
        $this->assertResponseCode(422);
        $this->get(self::DATA . '&employee_id=-1');
        $this->assertResponseCode(400);
        $this->get(self::DATA . '&org_structure_ids[]=999');
        $this->assertResponseCode(422);
        $this->post(self::DATA, []);
        $this->assertResponseCode(405);
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'name' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 42]);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 2]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->get('/reports/attendance-timesheet');
        $this->assertResponseNotContains('id="tsExcel"');
        $this->db->update('roles', ['code' => 'ADMIN'], ['id' => 1]);
        $this->get('/reports/attendance-timesheet');
        $this->assertResponseContains('id="tsExcel"');
    }

    public function testAllTimesheetActionsWorkOnReadOnlyConnection(): void
    {
        TimesheetFixture::populate($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        $this->grant('view');
        $this->grant('export');
        $this->db->update('attendances', [
            'paid_work_day' => 29.75,
            'anl_day_using' => null,
            'anl_day_remain' => null,
        ], ['id' => 1]);
        $before = $this->db->execute('SELECT total_changes()')->fetchColumn(0);
        $this->db->execute('PRAGMA query_only = ON');
        $this->get('/reports/attendance-timesheet');
        $this->assertResponseOk();
        $this->data('/reports/get-attendance-timesheet-options');
        $this->data('/reports/get-attendance-timesheet-legend');
        $this->data('/reports/timesheet-employees?keyword=00001');
        $view = $this->data(self::DATA);
        $row = $view['groups'][0]['rows'][0];
        self::assertSame(31, $row['reference']['work_days']);
        self::assertSame(29.75, $row['summary']['total_work_days']);
        self::assertSame(29.75, $view['grand_total']['total_work_days']);
        self::assertNull($view['grand_total']['leave_days']);
        self::assertNull($view['grand_total']['leave_remaining']);
        $detail = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=1&date=2025-12-10');
        self::assertSame($row['days']['2025-12-10'], $detail['cell']);
        $this->get(self::EXPORT . '&version=' . $view['metadata']['version']);
        $this->assertResponseOk();
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        self::assertStringStartsWith('PK', $bytes);
        self::assertSame($before, $this->db->execute('SELECT total_changes()')->fetchColumn(0));
    }

    public function testConfirmedNightOnWebDetailWorkbookAndStaleExport(): void
    {
        TimesheetFixture::populate($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        $this->grant('view');
        $this->grant('export');
        $view = $this->data(self::DATA);
        $row = $view['groups'][0]['rows'][0];
        $cell = $row['days']['2025-12-10'];
        self::assertSame('X/T', $cell['symbol']);
        self::assertSame('X', $row['days']['2025-12-11']['symbol']);
        self::assertCount(2, $row['days']['2025-12-11']['warnings']);
        self::assertSame(31, $row['summary']['total_work_days']);
        self::assertSame(1, $row['duty_summary']['nights']);
        self::assertNull($row['duty_summary']['hours']);
        $detail = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=1&date=2025-12-10');
        self::assertSame($cell, $detail['cell']);
        self::assertSame('approved_rest', $detail['turns'][0]['evidence']);
        $book = (new AttendanceTimesheetExcelExporter())->create($view);
        try {
            self::assertSame($cell['symbol'], $book->getSheet(0)->getCell('N8')->getValue());
            self::assertContains('X/T', array_column($book->getSheet(1)->toArray(), 2));
            $warning = $row['days']['2025-12-11']['warnings'][0];
            self::assertContains('2025-12-11 · ' . $warning, array_column($book->getSheet(2)->toArray(), 2));
            $sheet = $book->getSheetByName('Tổng hợp trực');
            self::assertSame(1, $sheet->getCell('E2')->getValue());
            self::assertNull($sheet->getCell('G2')->getValue());
            self::assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        } finally {
            $book->disconnectWorksheets();
        }
        $this->db->update('duty_rests', ['status' => 'Pending'], ['employee_id' => 1]);
        $this->get(self::EXPORT . '&version=' . $view['metadata']['version']);
        $this->assertResponseCode(409);
        $pending = $this->data(self::DATA)['groups'][0]['rows'][0]['days']['2025-12-10'];
        self::assertSame('X', $pending['symbol']);
        self::assertNotEmpty($pending['warnings']);
    }

    public function testNonCalendarPeriodUsesOnlyOfficialHoursAndFlagsOutsideOvertimeWindow(): void
    {
        WorkdayFixture::employee($this->db, 1, grade: 4);
        $this->db->insert('attendances', [
            'id' => 1, 'employee_id' => 1, 'attendance_month' => '2026-01-01 00:00:00',
            'overtime_hours1' => 2, 'overtime_hours2' => 1.25,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 1, 'attendance_date' => '2025-12-31 00:00:00',
            'overtime_hours1' => 2, 'overtime_hours2' => 1.25,
        ]);
        AttendanceFixture::overtime($this->db, 1, '2025-12-31');
        AttendanceFixture::overtime($this->db, 1, '2026-01-16');
        $view = (new Report($this->db))->build([
            'attendance_month' => '2026-01', 'period' => '2025-12-26_2026-01-25',
        ]);
        $days = $view['groups'][0]['rows'][0]['days'];
        self::assertSame(3.25, $days['2025-12-31']['total_overtime_hours']);
        self::assertSame(3.25, $view['grand_total']['total_overtime_hours']);
        self::assertStringContainsString('ngoài kỳ OT', implode(' ', $days['2026-01-16']['warnings']));
    }

    public function testOvertimeReconciliationAndVersion(): void
    {
        TimesheetFixture::populate($this->db, 1, '2026-12');
        $this->grant('view');
        $url = '/reports/get-attendance-day-detail?attendance_month=2026-12'
            . '&period=2026-12-01_2026-12-31&employee_id=1&date=2026-12-15';
        $this->db->insert('overtimes', [
            'employee_id' => 1, 'work_date' => '2026-12-15 18:00:00',
            'in_time' => '2026-12-15 18:00:00', 'out_time' => '2026-12-15 20:00:00',
        ]);
        $day = $this->data($url);
        self::assertSame('X', $day['cell']['symbol']);
        self::assertNull($day['overtime']['registrations'][0]['registered_hours']);
        self::assertNull($day['overtime']['actual_hours']);
        self::assertSame(0, $day['overtime']['total_overtime_hours']);
        $list = '/reports/get-attendance-timesheet?attendance_month=2026-12';
        $before = $this->data($list);
        self::assertSame(0, $before['grand_total']['total_overtime_hours']);
        AttendanceFixture::overtime($this->db, 1, '2026-12-15');
        self::assertNotSame($before['metadata']['version'], $this->data($list)['metadata']['version']);
        $detail = $this->data($url);
        self::assertStringContainsString('chưa khớp giờ đã tính', implode(' ', $detail['cell']['warnings']));
        $this->db->insert('overtime_types', [
            'id' => 101, 'code' => 'T', 'overtime_type_name' => 'Đêm', 'overtime_rate' => 1.5, 'is_deleted' => 1,
        ]);
        $this->db->update('attendance_items', [
            'overtime_type_id1' => 101, 'overtime_hours1' => 2, 'overtime_type_id4' => 102, 'overtime_hours4' => 1.25,
        ], ['attendance_id' => 1, 'attendance_date' => '2026-12-15 00:00:00']);
        $detail = $this->data($url);
        self::assertCount(2, $detail['overtime']['registrations']);
        self::assertSame(4, $detail['overtime']['registrations'][1]['registered_hours']);
        self::assertSame('Đêm', $detail['overtime']['counted'][0]['type']['overtime_type_name']);
        self::assertSame(3.25, $detail['cell']['total_overtime_hours']);
        $fallback = $this->data($list);
        self::assertSame(3.25, $fallback['grand_total']['total_overtime_hours']);
        $this->db->update('attendances', ['overtime_hours8' => 3], ['id' => 1]);
        $stored = $this->data($list);
        self::assertSame(3, $stored['grand_total']['total_overtime_hours']);
        self::assertNotEmpty($stored['groups'][0]['rows'][0]['differences']);
        $this->db->update('overtime_types', ['overtime_rate' => 2], ['id' => 101]);
        self::assertNotSame($stored['metadata']['version'], $this->data($list)['metadata']['version']);
    }

    public function testPaidLeaveUsesStoredTotalEvenWhenCompanyRateChanges(): void
    {
        TimesheetFixture::populate($this->db, 1);
        $this->db->update('attendances', ['paid_work_day' => 30.5, 'paid_leave_hours' => 8], ['id' => 1]);
        $this->db->update('attendance_items', [
            'work_hours' => null, 'work_paid_hours' => 0, 'paid_leave_hours' => 8,
            'leave_type_id1' => 1, 'leave_hours1' => 8, 'first_time_in' => null, 'last_time_out' => null,
        ], ['attendance_date' => '2025-12-23 00:00:00']);
        $this->grant('view');
        foreach ([0.5, 1.0, 0.0] as $rate) {
            $this->db->update('leave_types', ['company_rate' => $rate], ['id' => 1]);
            $view = $this->data(self::DATA);
            $row = $view['groups'][0]['rows'][0];
            self::assertSame(30.5, $row['summary']['total_work_days']);
            self::assertSame(30.5, $view['grand_total']['total_work_days']);
            self::assertNotContains('Công hưởng và chi tiết Addition', array_column($row['differences'], 'label'));
        }
    }

    public function testStoredDailyFormulaResultsReconcileWithoutReadingCurrentFormula(): void
    {
        TimesheetFixture::populate($this->db, 1);
        $this->db->execute('ALTER TABLE attendance_items ADD COLUMN paid_work_day_formula_result NUMERIC');
        $this->db->execute('ALTER TABLE att_grade_types ADD COLUMN paid_work_day_formula TEXT');
        $this->db->update('att_grade_types', ['paid_work_day_formula' => '1 / 0'], ['id' => 1]);
        $this->db->update('attendances', ['paid_work_day' => 29.95], ['id' => 1]);
        foreach ([1 => 0, 2 => 0.947917] as $day => $credit) {
            $this->db->update('attendance_items', ['paid_work_day_formula_result' => $credit], [
                'attendance_date' => "2025-12-0$day 00:00:00",
            ]);
        }
        $this->grant('view');
        $this->grant('export');
        $view = $this->data(self::DATA);
        $row = $view['groups'][0]['rows'][0];
        self::assertSame(29.95, $row['summary']['total_work_days']);
        self::assertNotContains('Công hưởng và chi tiết Addition', array_column($row['differences'], 'label'));
        $day = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=1&date=2025-12-01');
        self::assertEquals(0, $day['items'][0]['paid_work_day_formula_result']);
        self::assertEquals(8, $day['items'][0]['work_paid_hours']);
        $this->get(self::EXPORT . '&version=' . $view['metadata']['version']);
        $this->assertResponseOk();
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'ts-');
        try {
            file_put_contents($file, $bytes);
            self::assertSame(29.95, IOFactory::load($file)->getSheet(0)->getCell('AS8')->getValue());
        } finally {
            unlink($file);
        }
    }

    public function testWorkbookAndStaleData(): void
    {
        TimesheetFixture::populate($this->db, 51);
        $this->grant('view');
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant('export');
        foreach ([[1, 1, 1.5], [2, 3, 2]] as [$id, $mask, $target]) {
            $this->db->insert('duty_daily_adjustments', [
                'employee_id' => 1, 'duty_rest_id' => $id, 'duty_policy_id' => 9, 'attendance_id' => 1,
                'work_date' => "2025-12-0$id", 'worked_mask' => $mask, 'base_paid_days' => 1,
                'target_paid_days' => $target, 'adjustment_paid_days' => $target - 1,
                'calculated_at' => '2026-01-01 00:00:00',
            ]);
        }
        $this->db->update('attendances', ['paid_work_day' => 32.5], ['id' => 1]);
        foreach ([1 => 1.25, 2 => 2.5, 50 => 0.75, 51 => 3] as $id => $hours) {
            $this->db->update('attendances', ['overtime_hours8' => $hours], ['id' => $id]);
            $this->db->update('attendance_items', ['overtime_hours4' => $hours], [
                'attendance_id' => $id, 'attendance_date' => '2025-12-15 00:00:00',
            ]);
        }
        $this->db->update('leave_types', ['code' => '=NEW', 'name' => 'Nghỉ <mới>'], ['id' => 7]);
        $this->db->update('attendance_items', [
            'work_hours' => null, 'first_time_in' => null, 'last_time_out' => null,
        ], ['attendance_id' => 3, 'attendance_date' => '2025-12-17 00:00:00']);
        $this->db->insert('leave_days', [
            'employee_id' => 3, 'leave_type_id' => 7, 'date_start' => '2025-12-17 00:00:00',
            'date_end' => '2025-12-17 00:00:00', 'status' => 'Approved', 'duration_type' => 'Full',
        ]);
        $view = $this->data(self::DATA);
        $cell = $view['groups'][0]['rows'][1]['days']['2025-12-17'];
        $detail = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=3&date=2025-12-17');
        self::assertSame('=NEW', $cell['symbol']);
        self::assertSame($cell, $detail['cell']);
        self::assertSame('leave_days', $cell['source']);
        $this->db->insert('duty_credit_rules', [
            'duty_policy_id' => 9, 'rest_type' => 2, 'worked_mask' => 1, 'target_paid_days' => 0,
        ]);
        self::assertSame($view['metadata']['version'], $this->data(self::DATA)['metadata']['version']);
        $first = $view['groups'][0]['rows'][0];
        self::assertSame(32.5, $first['summary']['total_work_days']);
        self::assertSame(1.25, $first['summary']['total_overtime_hours']);
        self::assertSame(4.25, $view['groups'][0]['summary']['total_overtime_hours']);
        self::assertSame(7.5, $view['grand_total']['total_overtime_hours']);
        $pageTwo = $this->data(self::DATA . '&page=2');
        self::assertSame(7.5, $pageTwo['grand_total']['total_overtime_hours']);
        self::assertSame(3.25, $pageTwo['groups'][0]['summary']['total_overtime_hours']);
        $filtered = $this->data(self::DATA . '&org_structure_ids[]=11');
        self::assertSame(4.25, $filtered['grand_total']['total_overtime_hours']);
        self::assertSame($filtered['metadata']['queries'], $view['metadata']['queries']);
        self::assertSame(32.5, $first['reference']['work_days']);
        self::assertNotEmpty($first['differences']);
        $query = self::EXPORT . '&page=2&version=' . $view['metadata']['version'];
        $this->get($query);
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $this->assertHeaderContains('Content-Disposition', 'Bang_cham_cong_2025-12.xlsx');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $body = $this->_response->getBody();
        self::assertInstanceOf(CallbackStream::class, $body);
        ob_start();
        try {
            $body->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        self::assertStringStartsWith('PK', $bytes);
        $file = tempnam(sys_get_temp_dir(), 'ts-');
        try {
            file_put_contents($file, $bytes);
            $book = IOFactory::load($file);
            $sheet = $book->getSheet(0);
            self::assertSame('Bảng chấm công', $sheet->getTitle());
            self::assertSame('Ký hiệu công', $book->getSheet(1)->getTitle());
            self::assertSame('Đối soát', $book->getSheet(2)->getTitle());
            self::assertSame('TL/L', $book->getSheet(1)->getCell('C49')->getValue());
            self::assertSame('Nghỉ <mới>', $book->getSheet(1)->getCell('B50')->getValue());
            self::assertSame($cell['symbol'], $book->getSheet(1)->getCell('C50')->getValue());
            self::assertNull($book->getSheet(1)->getCell('D50')->getValue());
            self::assertSame($cell['symbol'], $sheet->getCell('U9')->getValue());
            self::assertSame(DataType::TYPE_STRING, $sheet->getCell('U9')->getDataType());
            $messages = array_column($book->getSheet(2)->toArray(), 2);
            self::assertContains('2025-12-17 · ' . $cell['warnings'][0], $messages);
            self::assertSame('E7', $sheet->getFreezePane());
            self::assertContains('AJ5:AN5', $sheet->getMergeCells());
            self::assertSame('31/12', $sheet->getCell('AI5')->getValue());
            self::assertSame('00001', $sheet->getCell('B8')->getValue());
            self::assertSame('=1+1', $sheet->getCell('C8')->getValue());
            self::assertSame(DataType::TYPE_STRING, $sheet->getCell('C8')->getDataType());
            self::assertSame('X/RT', $sheet->getCell('E8')->getValue());
            self::assertSame('RT/X', $sheet->getCell('F8')->getValue());
            self::assertNull($sheet->getCell('AN8')->getValue());
            self::assertSame('Tổng giờ tăng ca (OT)', $sheet->getCell('AR5')->getValue());
            self::assertContains('AR5:AR6', $sheet->getMergeCells());
            self::assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('AR8')->getDataType());
            self::assertSame('0.00', $sheet->getStyle('AR8')->getNumberFormat()->getFormatCode());
            self::assertSame(1.25, $sheet->getCell('AR8')->getValue());
            self::assertSame(4.25, $sheet->getCell('AR7')->getValue());
            self::assertSame(7.5, $sheet->getCell('AR60')->getValue());
            self::assertSame(32.5, $sheet->getCell('AS8')->getValue());
            self::assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('AS8')->getDataType());
            self::assertSame($view['groups'][0]['summary']['total_work_days'], $sheet->getCell('AS7')->getValue());
            self::assertSame($view['grand_total']['total_work_days'], $sheet->getCell('AS60')->getValue());
            self::assertSame('A1:AW60', $sheet->getPageSetup()->getPrintArea());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
        $this->db->update('leave_types', ['name' => 'Tên khác'], ['id' => 7]);
        $this->get($query);
        $this->assertResponseCode(409);
        $this->db->update('leave_types', ['name' => 'Nghỉ <mới>'], ['id' => 7]);
        $this->db->update('leave_days', ['modified' => '2025-12-19 12:00:00'], ['employee_id' => 3]);
        $this->get($query);
        $this->assertResponseCode(409);
        $this->db->update('leave_days', ['modified' => null], ['employee_id' => 3]);
        $this->db->update('attendances', ['paid_work_day' => 30], ['id' => 1]);
        $this->get($query);
        $this->assertResponseCode(409);
    }

    public function testSavedHistoryAndPriorBalanceRemainAuthoritative(): void
    {
        TimesheetFixture::populate($this->db, 1);
        $this->grant('view');
        $this->db->insert('attendances', [
            'employee_id' => 1, 'attendance_month' => '2025-11-01 00:00:00', 'anl_day_remain' => 0,
        ]);
        $this->db->insert('contracts', [
            'employee_id' => 1, 'date_start' => '2025-12-05', 'date_end' => '2025-12-31',
        ]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-15',
        ]);
        $this->db->insert('workdays', [
            'employee_id' => 1, 'work_date' => '2025-12-03 00:00:00', 'status' => 'Manual',
        ]);
        $this->db->update('employees', ['date_quit' => '2026-01-02'], ['id' => 1]);
        $before = $this->db->execute('SELECT * FROM attendances')->fetchAll('assoc');
        $report = $this->data(self::DATA . '&contract_status=covered&org_structure_ids[]=11&state=difference');
        $row = $report['groups'][0]['rows'][0];
        self::assertSame(11, $report['groups'][0]['org_structure_id']);
        self::assertSame(0, $row['summary']['leave_previous']);
        self::assertSame(-1, $row['summary']['leave_remaining']);
        self::assertSame(-1, $row['differences'][0]['delta']);
        self::assertSame($before, $this->db->execute('SELECT * FROM attendances')->fetchAll('assoc'));
        self::assertSame('Manual', $this->db->execute('SELECT status FROM workdays')->fetchColumn(0));
    }

    public function testDatesAndMultipleItemsWithoutGuessing(): void
    {
        TimesheetFixture::populate($this->db, 1);
        $this->db->update('employees', [
            'date_employment' => '2025-12-03', 'date_quit' => '2025-12-30',
        ], ['id' => 1]);
        $this->db->update('attendance_items', ['is_deleted' => 1], ['id IN' => [1, 2, 30, 31]]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 1, 'attendance_date' => '2025-12-04 18:00:00', 'workday_type' => 'Workday',
            'work_hours' => 4, 'shift_id' => 1,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 1, 'attendance_date' => '2025-12-05 18:00:00', 'is_deleted' => 1,
        ]);
        $report = (new Report($this->db))->build(['attendance_month' => '2025-12']);
        $row = $report['groups'][0]['rows'][0];
        self::assertSame('outside', $row['days']['2025-12-01']['resolution_status']);
        self::assertSame('outside', $row['days']['2025-12-30']['resolution_status']);
        self::assertSame('unresolved', $row['days']['2025-12-04']['resolution_status']);
        self::assertSame('X', $row['days']['2025-12-05']['symbol']);
        self::assertSame(31.0, $row['summary']['total_work_days']);
        self::assertNull($row['summary']['holiday_days']);
        $this->db->update('employees', ['date_quit' => null], ['id' => 1]);
        $future = (new Report($this->db))->build(['attendance_month' => '2099-01']);
        self::assertSame('future', $future['groups'][0]['rows'][0]['days']['2099-01-01']['resolution_status']);
    }

    public function testFilteredLeapYearWorkbook(): void
    {
        TimesheetFixture::populate($this->db, 3, '2028-02');
        $report = (new Report($this->db))->build(['attendance_month' => '2028-02', 'org_structure_ids' => [11]]);
        $book = (new AttendanceTimesheetExcelExporter())->create($report);
        $sheet = $book->getActiveSheet();
        self::assertSame('29/02', $sheet->getCell('AG5')->getValue());
        self::assertSame('A1:AU10', $sheet->getPageSetup()->getPrintArea());
        self::assertSame(58.0, $sheet->getCell('AQ10')->getValue());
        self::assertSame('00003', $sheet->getCell('B9')->getValue());
        self::assertSame(2, $book->getSheetCount());
        self::assertSame(0, $sheet->getPageSetup()->getFitToHeight());
        $book->disconnectWorksheets();
    }

    public function testPeriodsAndUncalculated(): void
    {
        WorkdayFixture::employee($this->db, 1);
        $service = new Report($this->db);
        foreach (['2026-02' => 28, '2028-02' => 29, '2026-04' => 30, '2026-01' => 31] as $month => $days) {
            $report = $service->build(['attendance_month' => $month]);
            self::assertCount($days, $report['dates']);
            self::assertSame('uncalculated', $report['groups'][0]['rows'][0]['status']);
            self::assertNull($report['grand_total']['total_work_days']);
            self::assertNull($report['grand_total']['total_overtime_hours']);
        }
        WorkdayFixture::employee($this->db, 2, grade: 4);
        $input = ['attendance_month' => '2026-01'];
        self::assertTrue($service->build($input)['choose_period']);
        $report = $service->build($input + ['period' => '2025-12-26_2026-01-25']);
        self::assertSame(1, $report['metadata']['total']);
        self::assertSame('2025-12-26', $report['dates'][0]['date']);
        self::assertSame('2026-01-25', $report['dates'][30]['date']);
    }

    public function testMultipleVersionsInOnePeriodAndStaleExport(): void
    {
        TimesheetFixture::populate($this->db, 2);
        $this->grant('view');
        $this->grant('export');
        $initial = $this->data(self::DATA);
        $this->db->update('attendance_symbols', ['date_expiry' => '2025-12-10'], ['rule_key' => 'Work']);
        foreach ([11 => 'X', 21 => 'W'] as $day => $code) {
            $this->db->insert('attendance_symbols', [
                'rule_key' => 'Work', 'code' => $code, 'label' => "Work $day", 'category' => 'Test',
                'sort_order' => 9, 'work_days' => '1.123456', 'holiday_days' => '0.000001',
                'date_effective' => "2025-12-$day", 'date_expiry' => $day === 11 ? '2025-12-20' : null,
            ]);
        }
        $view = $this->data(self::DATA);
        self::assertNotSame($initial['metadata']['version'], $view['metadata']['version']);
        $path = '/reports/get-attendance-timesheet-legend?period=2025-12-01_2025-12-31';
        self::assertSame($view['legend'], $this->data($path));
        self::assertCount(50, $view['legend']);
        $first = $view['groups'][0]['rows'][0];
        $days = $first['days'];
        self::assertSame('X', $days['2025-12-10']['symbol']);
        self::assertSame('X', $days['2025-12-11']['symbol']);
        self::assertNotSame($days['2025-12-10']['symbol_version_id'], $days['2025-12-11']['symbol_version_id']);
        self::assertSame('W', $days['2025-12-21']['symbol']);
        self::assertSame(31, $first['summary']['total_work_days']);
        self::assertSame(31, $first['summary']['real_work_days']);
        self::assertEqualsWithDelta(33.592576, $first['reference']['work_days'], 0.0000001);
        self::assertEqualsWithDelta(0.000042, $view['grand_total']['holiday_days'], 0.0000001);
        $detail = $this->data('/reports/get-attendance-day-detail?attendance_month=2025-12'
            . '&period=2025-12-01_2025-12-31&employee_id=1&date=2025-12-11');
        self::assertSame('Work 11', $detail['reference']['label']);
        $report = (new Report($this->db))->build(['attendance_month' => '2025-12']);
        $book = (new AttendanceTimesheetExcelExporter())->create($report);
        self::assertSame('W', $book->getSheet(0)->getCell('Y8')->getValue());
        self::assertSame('Work 11', $book->getSheet(1)->getCell('B11')->getValue());
        self::assertSame('2025-12-11', $book->getSheet(1)->getCell('H11')->getValue());
        self::assertSame('2025-12-20', $book->getSheet(1)->getCell('I11')->getValue());
        self::assertSame(DataType::TYPE_NUMERIC, $book->getSheet(1)->getCell('D11')->getDataType());
        self::assertEqualsWithDelta(1.123456, $book->getSheet(1)->getCell('D11')->getValue(), 0.0000001);
        self::assertEqualsWithDelta(0.000001, $book->getSheet(1)->getCell('F11')->getValue(), 0.0000001);
        self::assertSame('0.00####', $book->getSheet(1)->getStyle('F11')->getNumberFormat()->getFormatCode());
        $book->disconnectWorksheets();
        $this->db->update('attendance_symbols', ['label' => 'Different'], ['code' => 'W']);
        $this->get(self::EXPORT . '&version=' . $view['metadata']['version']);
        $this->assertResponseCode(409);
    }

    public function testMissingAndAmbiguousVersions(): void
    {
        TimesheetFixture::populate($this->db, 1);
        $this->grant('view');
        $this->db->update('attendance_symbols', ['date_effective' => '2025-12-02'], ['rule_key' => 'Work']);
        $row = $this->data(self::DATA)['groups'][0]['rows'][0];
        self::assertNull($row['days']['2025-12-01']['symbol']);
        self::assertSame('unresolved', $row['days']['2025-12-01']['resolution_status']);
        self::assertSame(31, $row['summary']['total_work_days']);
        self::assertFalse($row['reference_complete']);
        $this->db->update('attendance_symbols', ['code' => 'X'], ['rule_key' => 'Annual']);
        $this->get(self::DATA);
        $this->assertResponseCode(409);
        $this->db->update('attendance_symbols', ['code' => 'P'], ['rule_key' => 'Annual']);
        $this->db->insert('attendance_symbols', [
            'rule_key' => 'Work', 'code' => 'W', 'label' => 'Overlap', 'category' => 'Test',
            'date_effective' => '2025-12-31',
        ]);
        $this->get(self::DATA);
        $this->assertResponseCode(409);
    }

    public function testMissingAndDuplicateHeaders(): void
    {
        TimesheetFixture::populate($this->db, 2);
        $this->grant('view');
        $this->db->update('attendance_items', ['is_deleted' => 1], ['attendance_id' => 1]);
        $this->db->insert('attendances', ['employee_id' => 2, 'attendance_month' => '2025-12-02', 'paid_work_day' => 20]);
        $report = $this->data(self::DATA);
        self::assertSame(31, $report['grand_total']['total_work_days']);
        self::assertSame(2, $report['metadata']['warned']);
        self::assertSame(1, $this->data(self::DATA . '&state=missing')['metadata']['total']);
        self::assertSame('duplicate', $this->data(self::DATA . '&employee_id=2')['groups'][0]['rows'][0]['status']);
    }
}
