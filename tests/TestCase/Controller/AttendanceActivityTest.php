<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\Support\AttendanceFixture;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class AttendanceActivityTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private const PERIOD = '?date_from=2025-12-01&date_to=2025-12-31';
    private const OT = '/reports/attendance-overtime';
    private const LEAVE = '/reports/attendance-leaves';
    private const DUTY = '/reports/attendance-duties';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = TimesheetFixture::environment(true);
        foreach (['Positions', 'JobTitles', 'EmployeeGroups'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        AttendanceFixture::createSchema($this->db, ['positions', 'job_titles', 'employee_groups']);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $report, string $action = 'view'): void
    {
        $code = 'reports.attendance_' . $report . '.' . $action;
        $id = (int)$this->db->execute('SELECT COUNT(*) FROM permissions')->fetchColumn(0) + 1;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'reports']);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(string $url): array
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
        $file = tempnam(sys_get_temp_dir(), 'activity-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    private function header(int $id = 1, int $employee = 1): void
    {
        $this->db->insert('attendances', [
            'id' => $id, 'employee_id' => $employee, 'attendance_month' => '2025-12-01 00:00:00',
        ]);
    }

    private function item(int $day, array $fields, int $header = 1): void
    {
        $this->db->insert('attendance_items', $fields + [
            'attendance_id' => $header, 'attendance_date' => sprintf('2025-12-%02d 00:00:00', $day),
            'shift_id' => 1, 'workday_type' => 'Workday',
        ]);
    }

    private function overtimeTypes(): void
    {
        foreach (['Cash', 'Compensation', 'CashAndCompensation'] as $index => $method) {
            $this->db->insert('overtime_types', [
                'id' => 101 + $index, 'code' => '00' . $index, 'overtime_type_name' => 'Type ' . $index,
                'payment_type' => $method, 'overtime_rate' => 1.5 + $index,
                'overtime_type' => ['OTNormal', 'OTWeekend', 'OTHolidayNight'][$index],
            ]);
        }
    }

    public function testOvertimeAllocationManyRequestsAndExport(): void
    {
        $this->grant('overtime');
        $this->grant('overtime', 'export');
        $this->overtimeTypes();
        WorkdayFixture::employee($this->db, 1, ['code' => '00001', 'employee_name' => '=1+1']);
        $this->header();
        AttendanceFixture::overtime($this->db, 1, '2025-12-31', [
            'in_time' => '2025-12-31 20:00:00', 'out_time' => '2026-01-01 00:00:00',
        ]);
        AttendanceFixture::overtime($this->db, 1, '2025-12-31', [
            'register_hours1' => 1, 'register_hours2' => 0.5, 'approved_hours' => 1.5,
            'overtime_type_id2' => 103,
        ]);
        $this->item(31, [
            'overtime_type_id1' => 101, 'overtime_hours1' => 1,
            'overtime_type_id2' => 102, 'overtime_hours2' => 1.25,
            'overtime_type_id3' => 101, 'overtime_hours3' => 1,
            'overtime_type_id4' => 103, 'overtime_hours4' => 0,
        ]);
        $this->get(self::OT);
        $this->assertResponseOk();
        $this->assertResponseContains('attendance-overtime');
        self::assertCount(3, $this->data(self::OT . '/options')['payment']);
        $url = self::OT . '/data' . self::PERIOD;
        $result = $this->data($url);
        self::assertSame(2, $result['summary']['Đơn đăng ký']);
        self::assertEquals(5.5, $result['summary']['Giờ đăng ký']);
        self::assertEquals(4.75, $result['summary']['Giờ duyệt phân bổ']);
        self::assertEquals(3.25, $result['summary']['Giờ đã tính']);
        self::assertEquals(-1.5, $result['summary']['Chênh lệch (giờ)']);
        self::assertNull($result['summary']['Giờ phân tích']);
        self::assertSame(2, $this->data($url . '&difference=1')['sheets']['detail']['total']);
        self::assertSame(1, $this->data($url . '&payment=Compensation')['summary']['Đơn đăng ký']);
        self::assertEquals(0, $this->data($url . '&type_id=103')['summary']['Giờ đã tính']);
        $key = $result['sheets']['detail']['rows'][0]['key'];
        $detail = $this->data(self::OT . '/detail' . self::PERIOD . '&tab=detail&person=1&key=' . $key);
        self::assertCount(3, $detail['sources']);
        self::assertSame('2026-01-01 00:00:00', $detail['sources'][0]['Đến']);
        $book = $this->workbook(self::OT . '/export' . self::PERIOD . '&version=' . $result['version']);
        self::assertSame(3, $book->getSheetCount());
        self::assertSame('00001', $book->getSheet(0)->getCell('B6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $book->getSheet(0)->getCell('C6')->getDataType());
        self::assertEquals(3.25, $book->getSheet(0)->getCell('L9')->getValue());
        self::assertSame('000', $book->getSheet(2)->getCell('B6')->getValue());
        $book->disconnectWorksheets();
    }

    public function testOvertimeOpenOrdersNullAndPeriodConflict(): void
    {
        $this->grant('overtime');
        WorkdayFixture::employee($this->db, 1);
        foreach (['Pending', 'Cancelled', 'Approved'] as $status) {
            AttendanceFixture::overtime($this->db, 1, '2025-12-01', ['status' => $status]);
        }
        $url = self::OT . '/data' . self::PERIOD;
        self::assertSame(3, $this->data($url)['summary']['Đơn đăng ký']);
        self::assertSame(2, $this->data($url . '&only_unpaid=1')['summary']['Nhóm chưa tính']);
        self::assertNull($this->data($url . '&status=Cancelled')['summary']['Giờ duyệt phân bổ']);
        foreach ([1, 2] as $id) {
            $this->header($id);
            $this->item(1, ['overtime_type_id1' => 101, 'overtime_hours1' => 2], $id);
        }
        $result = $this->data($url . '&state=Review');
        self::assertNull($result['summary']['Giờ đã tính']);
        self::assertSame(2, $result['sheets']['detail']['total']);
    }

    public function testCrossMonthLeaveAndDifferentDayLengths(): void
    {
        $this->grant('leaves');
        $this->grant('leaves', 'export');
        WorkdayFixture::employee($this->db, 1, ['date_employment' => '2025-11-01 00:00:00']);
        $this->header();
        WorkdayFixture::leave($this->db, 1, 'Full', '2025-11-28 00:00:00', '2025-12-03 00:00:00');
        $this->item(1, ['leave_type_id1' => 4, 'leave_hours1' => 8]);
        $this->item(2, ['workday_type' => 'Weekend', 'shift_id' => null]);
        $this->item(3, ['leave_type_id1' => 4, 'leave_hours1' => 7.5, 'shift_id' => 3]);
        $this->db->insert('leave_types', ['id' => 88, 'code' => '088', 'name' => 'New']);
        WorkdayFixture::leave($this->db, 1, 'MiddleShift', '2025-12-04 11:00:00', '2025-12-04 14:00:00', 88);
        $this->item(4, ['leave_type_id3' => 88, 'leave_hours3' => 1]);
        WorkdayFixture::leave($this->db, 1, 'Full', '2025-12-25 00:00:00', '2025-12-25 00:00:00');
        $this->db->update('leave_days', ['description' => 'Private-Doctor'], ['employee_id' => 1]);
        $result = $this->data(self::LEAVE . '/data' . self::PERIOD);
        $rows = $result['sheets']['detail']['rows'];
        self::assertCount(3, $rows);
        self::assertEquals(5, $rows[0]['order_days']);
        self::assertEquals(2, $rows[0]['period_days']);
        self::assertEquals(2, $rows[0]['calculated']);
        self::assertEquals(0.25, $rows[1]['period_days']);
        self::assertEquals(0, $rows[2]['period_days']);
        self::assertEquals(2.125, $result['summary']['Ngày đã tính']);
        self::assertEquals(2.25, $result['summary']['Ngày duyệt trong kỳ']);
        self::assertArrayHasKey('type_88', $result['sheets']['employees']['columns']);
        self::assertStringNotContainsString('Private-Doctor', json_encode($result));
        $result = $this->data(self::LEAVE . '/data' . self::PERIOD . '&difference=1');
        self::assertSame(1, $result['summary']['Đơn nghỉ']);
        $book = $this->workbook(self::LEAVE . '/export' . self::PERIOD);
        self::assertSame(['Chi tiết đơn nghỉ', 'Tổng hợp theo nhân viên', 'Tổng hợp theo loại nghỉ'], $book->getSheetNames());
        self::assertEquals(2.125, $book->getSheet(0)->getCell('M9')->getValue());
        $book->disconnectWorksheets();
    }

    public function testLeaveApprovalDurationFilteringAndSharedSlots(): void
    {
        $this->grant('leaves');
        WorkdayFixture::employee($this->db, 1);
        $this->header();
        $date = '2025-12-10 00:00:00';
        WorkdayFixture::leave($this->db, 1, 'FirstHalfShift', $date, $date);
        WorkdayFixture::leave($this->db, 1, 'LastHalfShift', $date, $date);
        $this->item(10, ['leave_type_id1' => 4, 'leave_hours1' => 8]);
        foreach (['Approved', 'Pending', 'Cancelled'] as $status) {
            WorkdayFixture::leave($this->db, 1, 'Full', '2025-12-25 00:00:00', '2025-12-25 00:00:00', 6, $status);
        }
        $date = '2025-12-12 00:00:00';
        WorkdayFixture::leave($this->db, 1, 'FirstHalfShift', $date, $date, 6);
        WorkdayFixture::leave($this->db, 1, 'LastHalfShift', $date, $date, 7);
        $this->item(12, ['leave_type_id1' => 6, 'leave_hours1' => 4, 'leave_type_id2' => 7, 'leave_hours2' => 4]);
        $url = self::LEAVE . '/data' . self::PERIOD;
        $r = $this->data($url);
        self::assertSame(7, $r['summary']['Đơn nghỉ']);
        self::assertEquals(3, $r['summary']['Ngày duyệt trong kỳ']);
        self::assertEquals(2, $r['summary']['Ngày đã tính']);
        self::assertEquals(1, $r['summary']['Ngày chưa ghi nhận']);
        self::assertSame(1, $this->data($url . '&state=Uncalculated')['summary']['Đơn nghỉ']);
        self::assertSame(2, $this->data($url . '&duration=FirstHalfShift')['summary']['Đơn nghỉ']);
        self::assertNull($this->data($url . '&status=Cancelled')['summary']['Ngày duyệt trong kỳ']);
    }

    private function turn(int $id, int $day, string $status = 'Approved'): void
    {
        $this->db->insert('employee_duties', [
            'id' => $id, 'employee_id' => 1, 'duty_date' => sprintf('2025-12-%02d', $day),
            'duty_type_id' => 1, 'duty_policy_id' => 1, 'status' => $status,
        ]);
    }

    private function credit(int $day, array $ids, float $delta, array $extra = [], ?int $rule = 1): void
    {
        $turns = [];
        foreach ($ids as $id) {
            $turns[] = [
                'id' => $id, 'duty_type_id' => 1, 'duty_type_code' => $id === 1 ? 'T' : 'Tn',
                'duty_type_name' => 'Saved', 'policy_name' => 'Historical', 'requires_attendance_log' => false,
                'evidence' => 'approved_schedule', 'verified_mask' => 4, 'has_recorded_pair' => true,
            ];
        }
        $meta = $extra + ['day_type' => 'Workday', 'turns' => $turns, 'tracking_only' => !$rule];
        $this->db->insert('duty_daily_adjustments', [
            'employee_id' => 1, 'attendance_id' => 1, 'duty_policy_id' => 1, 'duty_credit_rule_id' => $rule,
            'work_date' => sprintf('2025-12-%02d', $day), 'calculated_at' => '2026-01-01 10:00:00',
            'employee_duty_id' => $ids[0] ?? null, 'source_duty_ids' => $ids ? implode(',', $ids) : null,
            'duty_rest_id' => $extra['rest_id'] ?? null, 'worked_mask' => $extra['worked_mask'] ?? null,
            'verified_mask' => $ids ? 4 : null, 'verification_snapshot' => json_encode($meta),
            'base_paid_days' => 1 - $delta, 'target_paid_days' => 1, 'adjustment_paid_days' => $delta,
        ]);
    }

    public function testDutySnapshotZeroMergedSourcesAndHistoricalPolicy(): void
    {
        $this->grant('duties');
        $this->grant('duties', 'export');
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->header();
        $this->turn(1, 10);
        $this->turn(2, 13);
        $this->turn(3, 13);
        $this->turn(4, 25);
        $this->turn(5, 26);
        $this->turn(6, 27, 'Pending');
        $this->item(10, [
            'work_hours' => 8, 'first_time_in' => '2025-12-10 08:00:00', 'last_time_out' => '2025-12-10 17:00:00',
        ]);
        $this->item(13, ['workday_type' => 'Weekend']);
        $this->item(25, ['workday_type' => 'Holiday']);
        $this->credit(10, [1], 0);
        $this->credit(13, [2, 3], 1, ['day_type' => 'Weekend']);
        $this->credit(25, [4], 0, ['day_type' => 'Holiday'], null);
        $this->db->execute('PRAGMA query_only=ON');
        $url = self::DUTY . '/data' . self::PERIOD;
        $report = $this->data($url);
        $summary = $report['summary'];
        self::assertEquals(5, $summary['Lịch đã duyệt']);
        self::assertEquals(4, $summary['Trực xác nhận']);
        self::assertEquals(1, $summary['Tổng điều chỉnh']);
        self::assertEquals(1, $summary['Lượt chưa tính']);
        self::assertEquals(3, $summary['Lượt đã tính']);
        $rows = $report['sheets']['detail']['rows'];
        self::assertSame('Historical (#1)', $rows[0]['policy']);
        self::assertSame('Không', $rows[0]['requires']);
        self::assertEquals(0, $rows[0]['adjustment']);
        self::assertNull($rows[1]['adjustment']);
        self::assertNull($rows[2]['adjustment']);
        $credits = $this->data($url . '&tab=credits')['sheets']['credits'];
        self::assertSame(3, $credits['total']);
        self::assertSame('X/T', $credits['rows'][0]['symbol']);
        self::assertSame('Tn', $credits['rows'][1]['symbol']);
        self::assertSame('Chưa có quy tắc', $credits['rows'][2]['state']);
        self::assertSame(1, $this->data($url . '&state=NoRule')['sheets']['detail']['total']);
        self::assertSame(4, $this->data($url . '&requires_log=0')['sheets']['detail']['total']);
        self::assertSame(2, $this->data($url . '&requires_log=1')['sheets']['detail']['total']);
        self::assertSame(2, $this->data($url . '&adjusted=0')['sheets']['detail']['total']);
        self::assertSame(1, $this->data($url . '&only_unpaid=1')['sheets']['detail']['total']);
        self::assertSame(1, $this->data($url . '&day_type=Holiday')['sheets']['detail']['total']);
        $key = $credits['rows'][1]['key'];
        $detail = $this->data(self::DUTY . '/detail' . self::PERIOD . '&person=1&tab=credits&key=' . $key);
        self::assertSame('2,3', $detail['sources'][1]['source_duty_ids']);
        self::assertCount(2, $detail['sources'][1]['verification_snapshot']['turns']);
        $book = $this->workbook(self::DUTY . '/export' . self::PERIOD);
        self::assertSame(4, $book->getSheetCount());
        self::assertSame('X/T', $book->getSheet(2)->getCell('H6')->getValue());
        self::assertEquals(1, $book->getSheet(2)->getCell('M9')->getValue());
        self::assertNull($book->getSheet(2)->getCell('K9')->getValue());
        $book->disconnectWorksheets();
    }

    public function testRestNegativeAndDirectSameDay(): void
    {
        $this->grant('duties');
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->header();
        foreach ([3, 1, 2, 0] as $i => $type) {
            $day = 11 + $i;
            AttendanceFixture::rest($this->db, 1, '2025-12-' . ($day - 1), '2025-12-' . $day, $type);
            $this->item($day, []);
            $this->credit($day, [], $i === 1 ? -0.5 : 0, [
                'rest_id' => $i + 1, 'rest_type' => $type, 'worked_mask' => [0, 2, 1, 3][$i],
            ]);
        }
        $this->credit(11, [2], 1);
        $url = self::DUTY . '/data' . self::PERIOD;
        $report = $this->data($url . '&tab=credits');
        self::assertEquals(4, $report['summary']['Lượt ra trực']);
        self::assertEquals(-0.5, $report['summary']['Điều chỉnh ra trực']);
        self::assertEquals(0.5, $report['summary']['Tổng điều chỉnh']);
        self::assertSame(5, $report['sheets']['credits']['total']);
        self::assertSame('RT/Tn', $report['sheets']['credits']['rows'][0]['symbol']);
        $rests = $this->data($url . '&kind=Rest&tab=rests');
        self::assertEquals(-0.5, $rests['summary']['Tổng điều chỉnh']);
        self::assertSame(['Cả ngày', 'Nửa ngày', 'Nửa ngày', 'Ở lại làm'], array_column(
            $rests['sheets']['rests']['rows'],
            'duration',
        ));
    }

    public function testIndependentAuthorizationAndScopedDetailAcrossReports(): void
    {
        WorkdayFixture::employee($this->db, 1, ['code' => '00001']);
        WorkdayFixture::employee($this->db, 2, ['code' => 'Hidden', 'is_deleted' => 1]);
        foreach (['overtime', 'leaves', 'duties'] as $kind) {
            $base = '/reports/attendance-' . $kind;
            foreach (['options', 'employees', 'data', 'detail', 'export'] as $endpoint) {
                $this->get($base . '/' . $endpoint . self::PERIOD);
                $this->assertResponseCode(403);
            }
            $this->grant($kind);
            $this->get($base);
            $this->assertResponseOk();
            $this->assertResponseNotContains('id="arExcel"');
            preg_match('/id="arConfig">(.+?)<\/script>/s', (string)$this->_response->getBody(), $matches);
            $config = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($base . '/data', $config['api']['data']);
            self::assertNotEmpty($this->data($base . '/options')['orgs']);
            self::assertEmpty($this->data($base . '/employees?keyword=Hidden'));
            self::assertCount(1, $this->data($base . '/employees?keyword=00001'));
            self::assertSame(0, $this->data($base . '/data' . self::PERIOD)['sheets']['detail']['total']);
            $this->get($base . '/export' . self::PERIOD);
            $this->assertResponseCode(403);
            $this->grant($kind, 'export');
            $this->get($base . '/export' . self::PERIOD);
            $this->assertResponseCode(422);
            $this->get($base . '/detail' . self::PERIOD . '&person=2&tab=detail&key=1&employee_id=1');
            $this->assertResponseCode(404);
            foreach (['data', 'export', 'detail'] as $endpoint) {
                $this->get($base . '/' . $endpoint . self::PERIOD . '&employee_id=2&person=2&tab=detail&key=1');
                $this->assertResponseCode(422);
            }
            foreach (['&org_structure_ids[]=12345', '&state=Fake', '&type_id=99999'] as $query) {
                $this->get($base . '/data' . self::PERIOD . $query);
                $this->assertResponseCode(422);
            }
            $this->get($base . '/data?date_from=2025-12-01&date_to=2026-03-04');
            $this->assertResponseCode(422);
            $this->get($base . '/data' . self::PERIOD . '&page=0');
            $this->assertResponseCode(400);
        }
    }

    public function testFullSelectionPagingHistoryFormerStaffAndStaleExport(): void
    {
        $this->grant('overtime');
        $this->grant('overtime', 'export');
        $this->overtimeTypes();
        for ($id = 1; $id <= 67; $id++) {
            WorkdayFixture::employee($this->db, $id, [
                'code' => sprintf('%05d', $id), 'date_quit' => '2026-01-02 00:00:00',
            ]);
            AttendanceFixture::overtime($this->db, $id, '2025-12-01');
        }
        $this->db->update('work_histories', ['date_expiry' => '2025-12-15 00:00:00'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-16 08:00:00',
        ]);
        AttendanceFixture::overtime($this->db, 1, '2025-12-16');
        $url = self::OT . '/data' . self::PERIOD;
        $r = $this->data($url . '&page=3');
        self::assertSame(136, $r['sheets']['detail']['total']);
        self::assertSame(101, $r['sheets']['detail']['rows'][0]['number']);
        self::assertCount(36, $r['sheets']['detail']['rows']);
        self::assertSame(67, $r['summary']['Nhân viên']);
        self::assertSame(68, $r['summary']['Đơn đăng ký']);
        self::assertSame($r['version'], $this->data($url . '&tab=employees')['version']);
        $rows = $this->data($url . '&org_structure_ids[]=10&employee_id=1')['sheets']['detail']['rows'];
        self::assertNotSame($rows[0]['department'], $rows[2]['department']);
        self::assertSame(2, $this->data($url . '&org_structure_ids[]=12')['sheets']['detail']['total']);
        $this->get(self::OT . '/detail' . self::PERIOD
            . '&person=1&tab=detail&org_structure_ids[]=12&key=' . $rows[0]['key']);
        $this->assertResponseCode(404);
        $export = self::OT . '/export' . self::PERIOD . '&version=' . $r['version'];
        $book = $this->workbook($export);
        self::assertSame('00067', $book->getSheet(0)->getCell('B141')->getValue());
        self::assertEquals(272, $book->getSheet(0)->getCell('I142')->getValue());
        $book->disconnectWorksheets();
        $this->db->update('overtimes', ['approved_hours' => 0], ['employee_id' => 1]);
        $this->get($export);
        $this->assertResponseCode(409);
    }

    public function testExportGrantAloneAndInvalidSelection(): void
    {
        foreach (['overtime', 'leaves', 'duties'] as $kind) {
            $url = '/reports/attendance-' . $kind;
            $this->grant($kind, 'export');
            $this->get($url . '/export' . self::PERIOD);
            $this->assertResponseCode(403);
            $this->get($url . '/data' . self::PERIOD);
            $this->assertResponseCode(403);
            $this->grant($kind);
            $this->get($url . '/data' . self::PERIOD . '&employee_id[]=1');
            $this->assertResponseCode(400);
            $this->get($url . '/data' . self::PERIOD . '&tab=unknown');
            $this->assertResponseCode(400);
            $this->get($url . '/data?date_from=2025-12-02&date_to=2025-12-01');
            $this->assertResponseCode(422);
        }
    }

    public function testLeaveCannotAllocateSharedHoursToPartialSelectionOrRepeatedBucket(): void
    {
        $this->grant('leaves');
        WorkdayFixture::employee($this->db, 1);
        $this->header();
        $date = '2025-12-02 00:00:00';
        WorkdayFixture::leave($this->db, 1, 'FirstHalfShift', $date, $date);
        WorkdayFixture::leave($this->db, 1, 'LastHalfShift', $date, $date);
        $this->item(2, ['leave_type_id1' => 4, 'leave_hours1' => 8]);
        $url = self::LEAVE . '/data' . self::PERIOD;
        self::assertNull($this->data($url . '&duration=FirstHalfShift')['summary']['Ngày đã tính']);
        self::assertEquals(1, $this->data($url)['summary']['Ngày đã tính']);
        $this->db->update('attendance_items', ['leave_type_id2' => 4, 'leave_hours2' => 8], ['attendance_id' => 1]);
        self::assertNull($this->data($url)['summary']['Ngày đã tính']);
        $this->db->execute('PRAGMA query_only=ON');
        $this->data(self::LEAVE . '/detail' . self::PERIOD . '&person=1&key=leave-1&tab=detail');
    }

    public function testOvertimeApprovalLimitAndWholeOrderAreSeparate(): void
    {
        $this->grant('overtime');
        WorkdayFixture::employee($this->db, 1);
        $this->overtimeTypes();
        AttendanceFixture::overtime($this->db, 1, '2025-12-01', ['approved_hours' => 5]);
        $url = self::OT . '/data' . self::PERIOD;
        $this->db->execute('PRAGMA query_only=ON');
        $r = $this->data($url . '&type_id=102');
        self::assertEquals(5, $r['summary']['Giờ duyệt toàn đơn']);
        self::assertEquals(2, $r['summary']['Giờ duyệt phân bổ']);
        self::assertNull($r['summary']['Giờ đã tính']);
        self::assertEquals(4, $this->data($url)['summary']['Giờ duyệt phân bổ']);
    }

    public function testDutyTypeFilterDoesNotAssignAnEntireMergedCreditToOneTurn(): void
    {
        $this->grant('duties');
        WorkdayFixture::employee($this->db, 1);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->db->insert('duty_types', [
            'id' => 2, 'code' => 'DAY', 'duty_type_name' => 'Day', 'legacy_value' => 3, 'period_mask' => 3,
        ]);
        $this->header();
        $this->turn(1, 12);
        $this->turn(2, 12);
        $this->db->update('employee_duties', ['duty_type_id' => 2], ['id' => 2]);
        $this->item(12, ['workday_type' => 'Weekend']);
        $this->credit(12, [1, 2], 1, ['day_type' => 'Weekend', 'turns' => [
            ['id' => 1, 'duty_type_id' => 1, 'duty_type_code' => 'N', 'verified_mask' => 4],
            ['id' => 2, 'duty_type_id' => 2, 'duty_type_code' => 'D', 'verified_mask' => 3],
        ]]);
        $url = self::DUTY . '/data' . self::PERIOD . '&tab=credits';
        self::assertEquals(1, $this->data($url)['summary']['Tổng điều chỉnh']);
        $filtered = $this->data($url . '&type_id=2');
        self::assertSame(1, $filtered['sheets']['credits']['total']);
        self::assertNull($filtered['summary']['Tổng điều chỉnh']);
        self::assertNotEmpty($filtered['warnings']);
    }
}
