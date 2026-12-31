<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use App\Test\Support\AttendanceFixture;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkdayFixture;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PortalAttendanceTest extends TestCase
{
    use IntegrationTestTrait;

    private \Cake\Database\Connection $db;

    private const PAGES = [
        2 => ['work-schedules', 'work_schedule'],
        3 => ['attendance-logs', 'attendance_logs'],
        4 => ['attendance', 'attendance'],
        5 => ['duties', 'duties'],
        6 => ['overtimes', 'overtime'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = TimesheetFixture::environment(direct: true);
        AttendanceFixture::createSchema($this->db, ['positions', 'job_titles', 'employee_groups']);
        foreach (['Positions', 'JobTitles', 'EmployeeGroups'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        if (!$this->db->getSchemaCollection()->describe('users')->hasColumn('employee_id')) {
            $this->db->execute('ALTER TABLE users ADD COLUMN employee_id INTEGER');
        }
        if (!$this->db->getSchemaCollection()->describe('attendance_items')->hasColumn('paid_work_day_formula_result')) {
            $this->db->execute('ALTER TABLE attendance_items ADD COLUMN paid_work_day_formula_result DECIMAL(10,2)');
        }
        $this->configApplication(PortalFixtureApplication::class, [CONFIG, $tables]);
        WorkdayFixture::employee($this->db, 1, ['employee_name' => 'Nguyễn Minh Anh', 'code' => 'NV001', 'is_deleted' => 0]);
        WorkdayFixture::employee($this->db, 2, ['employee_name' => 'SECRET'], org: 12);
        $this->db->insert('users', [
            'id' => 9, 'username' => 'pilot', 'full_name' => 'Test User', 'password' => 'fixture',
            'is_active' => 1, 'employee_id' => 1,
        ]);
        $this->db->insert('roles', ['id' => 1, 'code' => 'EMPLOYEE', 'name' => 'Nhân viên', 'is_active' => 1]);
        $this->db->insert('user_roles', ['user_id' => 9, 'role_id' => 1]);
        $this->db->insert('permissions', ['id' => 1, 'code' => 'portal.access', 'name' => 'Portal', 'module' => 'portal']);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 1]);
        foreach (self::PAGES as $id => [$path, $permission]) {
            $this->db->insert('permissions', [
                'id' => $id, 'code' => "portal.$permission.view", 'name' => $path, 'module' => 'portal',
            ]);
        }
        $this->session(['Auth' => ['id' => 9, 'employee_id' => 2]]);
        $this->db->insert('overtime_types', ['id' => 101, 'code' => 'OT1', 'overtime_type_name' => 'Tăng ca ngày thường']);
        $this->db->insert('overtime_types', ['id' => 102, 'code' => 'OT2', 'overtime_type_name' => 'Tăng ca đêm']);
        $this->db->insert('attendances', [
            'id' => 10, 'employee_id' => 1, 'attendance_month' => '2025-12-01 00:00:00', 'work_history_id' => 1,
            'std_work_day' => 27, 'real_work_day' => 12, 'paid_work_day' => 6, 'late_hours' => 0.5, 'early_hours' => 0.75,
            'late_early_count' => 2, 'paid_leave_hours' => 4, 'un_paid_leave_hours' => 8, 'night_shift_hours' => 7.5,
            'weekend_hours' => 2, 'holiday_hours' => 3, 'overtime_type_id1' => 101, 'overtime_hours1' => 1.25,
            'modified' => '2026-01-02 12:00:00',
        ]);
        $this->db->insert('attendances', [
            'id' => 20, 'employee_id' => 2, 'attendance_month' => '2025-12-01 00:00:00', 'paid_work_day' => 999,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 20, 'attendance_date' => '2025-12-01', 'work_hours' => 999,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 10, 'attendance_date' => '2025-12-01', 'shift_id' => 1, 'workday_type' => 'Workday',
            'work_hours' => 8, 'work_paid_hours' => 8, 'first_time_in' => '2025-12-01 08:00:00',
            'last_time_out' => '2025-12-01 17:00:00', 'overtime_type_id1' => 101, 'overtime_hours1' => 1.25,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 10, 'attendance_date' => '2025-12-02', 'shift_id' => 1, 'workday_type' => 'Workday',
            'work_hours' => 4, 'work_paid_hours' => 4, 'paid_work_day_formula_result' => 0, 'paid_leave_hours' => 4,
            'late_min' => 25, 'early_min' => 45, 'late_min_round' => 30, 'early_min_round' => 45,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 10, 'attendance_date' => '2025-12-03', 'workday_type' => 'Workday',
            'un_paid_leave_hours' => 8,
        ]);
        AttendanceFixture::workday($this->db, 1, '2025-12-01', ['data_type' => 'Valid']);
        AttendanceFixture::workday($this->db, 1, '2025-12-02', ['late_min' => 25, 'early_min' => 45, 'work_hours' => 4]);
        AttendanceFixture::workday($this->db, 1, '2025-12-03', ['in_time' => null, 'data_type' => 'MissIn']);
        AttendanceFixture::workday($this->db, 1, '2025-12-04', ['out_time' => null, 'data_type' => 'MissOut']);
        AttendanceFixture::workday($this->db, 1, '2025-12-05', ['in_time' => null, 'out_time' => null, 'data_type' => 'MissInOut']);
        AttendanceFixture::workday($this->db, 1, '2025-12-06', ['shift_id' => 2, 'out_time' => '2025-12-07 06:00:00']);
        AttendanceFixture::workday($this->db, 1, '2025-12-06');
        AttendanceFixture::workday($this->db, 2, '2025-12-01', ['work_hours' => 999]);
        AttendanceFixture::dutyConfiguration($this->db);
        AttendanceFixture::rest($this->db, 1, '2025-12-31', '2026-01-01');
        $this->db->insert('employee_duties', [
            'employee_id' => 1, 'duty_date' => '2025-12-29', 'duty_policy_id' => 1, 'duty_type_id' => 1, 'status' => 'Pending',
        ]);
        $this->db->insert('employee_duties', [
            'employee_id' => 2, 'duty_date' => '2025-12-28', 'duty_policy_id' => 1, 'duty_type_id' => 1, 'status' => 'Approved',
        ]);
        $this->db->insert('attendances', ['id' => 11, 'employee_id' => 1, 'attendance_month' => '2026-01-01 00:00:00']);
        $this->db->insert('duty_daily_adjustments', [
            'attendance_id' => 11, 'employee_id' => 1, 'duty_rest_id' => 1, 'work_date' => '2026-01-01',
            'duty_policy_id' => 1, 'worked_mask' => 0, 'base_paid_days' => 0, 'target_paid_days' => 1,
            'adjustment_paid_days' => 1, 'calculated_at' => '2026-01-02 00:00:00',
        ]);
        AttendanceFixture::overtime($this->db, 1, '2025-12-01');
        AttendanceFixture::overtime($this->db, 1, '2025-12-03', ['status' => 'Pending', 'approved_hours' => null]);
        AttendanceFixture::overtime($this->db, 1, '2025-12-05');
        AttendanceFixture::overtime($this->db, 2, '2025-12-07', ['register_hours1' => 999]);
        foreach ([[1, 'In', 'SQL:1'], [1, 'Out', 'MAN:2'], [2, 'In', 'SQL:3']] as [$owner, $type, $code]) {
            $this->db->insert('attendance_logs', [
                'employee_id' => $owner, 'log_type' => $type, 'code' => $code, 'time_log' => '2025-12-01 07:45:00',
                'machine_no' => 'SECRET', 'card_code' => 'SECRET',
            ]);
        }
    }

    private function grant(int $id): void
    {
        $this->db->insert('user_permissions', ['user_id' => 9, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function page(string $url): void
    {
        $this->get('/portal/' . $url);
        $this->assertResponseOk();
        $this->assertHeaderContains('Cache-Control', 'private, no-store');
        $this->assertResponseNotContains('SECRET');
        $this->assertResponseNotContains('>999<');
    }

    public function testAttendanceMatchesAdminAndDoesNotRecalculate(): void
    {
        $this->grant(4);
        $this->db->insert('permissions', ['id' => 7, 'code' => 'attendances.view', 'name' => 'Admin', 'module' => 'attendance']);
        $this->grant(7);
        $this->get('/attendances/view/10');
        $this->assertResponseOk();
        $admin = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        $this->page('attendance?month=2025-12');
        foreach (['std_work_day', 'real_work_day', 'paid_work_day', 'paid_leave_hours', 'late_early_count', 'early_hours'] as $key) {
            $this->assertResponseContains('<dd>' . $admin['data'][$key] . '</dd>');
        }
        $this->assertResponseContains('Công sau công thức ngày');
        $this->assertResponseRegExp('/Công sau công thức ngày<\/dt>\s*<dd>0<\/dd>/');
        $this->assertResponseRegExp('/Giờ hưởng lương<\/dt>\s*<dd>4<\/dd>/');
        foreach (['Hợp lệ', 'Thiếu giờ vào', 'Thiếu giờ ra', 'Thiếu giờ vào và giờ ra', 'Chưa phân tích ngày công'] as $label) {
            $this->assertResponseContains($label);
        }
        $this->assertResponseContains('2025-12-01 08:00:00');
        $this->assertResponseContains('2025-12-07 06:00:00');
        $this->assertResponseContains('2026-01-02 12:00:00');
        $this->assertResponseContains('Chưa có kết quả phân tích ngày công');
        $this->assertResponseNotContains('07:45:00');
        $this->assertResponseNotContains('<dd>999</dd>');
        $this->page('attendance?month=2025-11');
        $this->assertResponseContains('Chưa tính bảng công');
        $this->db->insert('attendances', ['employee_id' => 1, 'attendance_month' => '2025-12-02', 'paid_work_day' => 999]);
        $this->page('attendance?month=2025-12');
        $this->assertResponseContains('Nhiều bảng công cùng kỳ');
        $this->assertResponseNotContains('Công hưởng lương');
    }

    public function testScheduleAndOrganizationalChange(): void
    {
        $this->grant(2);
        $this->db->update('work_histories', ['date_expiry' => '2025-12-14'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-15 00:00:00',
        ]);
        $this->db->insert('rosters', ['employee_id' => 1, 'date_start' => '2025-12-07', 'date_end' => '2025-12-07', 'roster_type' => 'Off']);
        $this->db->insert('rosters', ['employee_id' => 1, 'date_start' => '2025-12-08', 'date_end' => '2025-12-08', 'roster_type' => 'Daily', 'mon_shift_id' => 3]);
        $this->page('work-schedules?date=2025-12-01');
        foreach (['Ngày nghỉ theo lịch', 'Ngày lễ', 'Ca fixture 3', 'Đơn vị B', '2025-12-16 06:00:00', '2026-01-01', 'Trực đêm'] as $value) {
            $this->assertResponseContains($value);
        }
        $this->page('work-schedules?date=2025-12-15&view=week');
        $this->assertResponseContains('21/12/2025');
        $this->assertResponseNotContains('22/12/2025');
    }

    public function testDefaultShiftIsInformationalAndRespectsOff(): void
    {
        $this->grant(2);
        $this->db->update('org_rosters', ['is_deleted' => 1], ['org_structure_id' => 11]);
        $this->db->update('att_grade_types', ['shift_monday_id' => 3], ['id' => 1]);
        $this->db->insert('rosters', [
            'employee_id' => 1, 'date_start' => '2025-12-08 00:00:00', 'date_end' => '2025-12-08 00:00:00',
            'roster_type' => 'Off',
        ]);
        $this->page('work-schedules?date=2025-12-08&view=week');
        $this->assertResponseContains('Ngày nghỉ theo lịch');
        $this->assertResponseNotContains('Mặc định theo phương thức công');
        $this->page('work-schedules?date=2025-12-15&view=week');
        $this->assertResponseContains('Ca fixture 3 · Mặc định theo phương thức công');
        $this->assertResponseContains('Chưa xác định lịch');
    }

    public function testLogsAndOvertime(): void
    {
        $this->grant(3);
        $this->grant(6);
        $this->page('attendance-logs?from=2025-12-01&to=2025-12-01&type=In');
        $this->assertResponseContains('07:45:00');
        $this->assertResponseContains('Máy chấm công');
        $this->assertResponseNotContains('Thủ công');
        $this->page('overtimes?month=2025-12');
        $this->assertResponseContains('Chờ duyệt');
        $this->assertResponseContains('Giờ duyệt toàn đơn');
        $this->assertResponseContains('<dd>3.25</dd>');
        $this->assertResponseContains('Chưa tính công');
        $this->assertResponseContains('1.25');
        $this->assertResponseNotContains('2025-12-07');
    }

    public function testDutyAndRestAcrossMonths(): void
    {
        $this->grant(5);
        $this->page('duties?month=2025-12');
        $this->assertResponseContains('2026-01-01 06:00:00');
        $this->assertResponseContains('Ra trực 2026-01-01');
        $this->assertResponseNotContains('2025-12-29');
        $this->assertResponseNotContains('2025-12-28');
        $this->page('duties?month=2026-01');
        $this->assertResponseContains('Ngày trực 2025-12-31');
        $this->assertResponseContains('Sau điều chỉnh');
        $this->assertResponseContains('2026-01-02 00:00:00');
    }

    public function testAllScreensRunOnReadOnlyConnection(): void
    {
        foreach (array_keys(self::PAGES) as $id) {
            $this->grant($id);
        }
        $this->db->execute('PRAGMA query_only = ON');
        $this->page('work-schedules?date=2025-12-01');
        $this->page('attendance-logs?from=2025-12-01&to=2025-12-31');
        foreach (['attendance', 'duties', 'overtimes'] as $path) {
            $this->page($path . '?month=2025-12');
        }
    }

    public function testUnfinishedShiftAndReadOnly(): void
    {
        $this->grant(4);
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        AttendanceFixture::workday($this->db, 1, $tomorrow, ['out_time' => null, 'data_type' => 'MissOut']);
        $this->db->execute('PRAGMA query_only = ON');
        $this->page('attendance?month=' . substr($tomorrow, 0, 7));
        $this->assertResponseContains('Chưa đến thời điểm kiểm tra');
        $this->assertResponseNotContains('Thiếu giờ ra');
    }

    public function testWrongRestOwnerAndDuplicatePeriod(): void
    {
        $this->grant(5);
        $this->db->update('duty_rests', ['employee_id' => 2], ['id' => 1]);
        $this->page('duties?month=2026-01');
        $this->assertResponseNotContains('Sau điều chỉnh');
        $this->assertResponseNotContains('Ngày trực 2025-12-31');
        $this->db->update('duty_rests', ['employee_id' => 1], ['id' => 1]);
        $this->db->insert('attendances', ['employee_id' => 1, 'attendance_month' => '2026-01-02 00:00:00']);
        $this->page('duties?month=2026-01');
        $this->assertResponseContains('HR đối soát');
        $this->assertResponseNotContains('Sau điều chỉnh');
    }

    public function testAdminCannotBypassPortalOrEmployeeScope(): void
    {
        $this->db->update('roles', ['code' => 'ADMIN'], ['id' => 1]);
        $this->grant(1);
        $this->get('/portal/attendance');
        $this->assertResponseCode(403);
        $this->grant(4);
        $this->page('attendance?month=2025-12');
        $this->assertResponseContains('Công hưởng lương');
        $this->assertResponseNotContains('<dd>999</dd>');
        $this->assertResponseNotContains('href="/portal/duties"');
        $this->enableCsrfToken();
        $this->post('/portal/attendance', ['employee_id' => 2]);
        $this->assertResponseCode(404);
        foreach (['month[]=2025-12', 'month=2025-13', 'month=2025-12&employee_id=2'] as $query) {
            $this->get('/portal/attendance?' . $query);
            $this->assertResponseCode(400);
        }
    }

    public function testScopeAndPermissionChanges(): void
    {
        foreach (self::PAGES as $id => [$path]) {
            $this->get("/portal/$path");
            $this->assertResponseCode(403);
            $this->grant($id);
            $this->get("/portal/$path?employee_id=2");
            $this->assertResponseCode(400);
            $this->get("/portal/$path/2");
            $this->assertResponseCode(404);
        }
        $this->page('attendance?month=2025-12');
        $this->assertResponseContains('href="/portal/duties"');
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 4]);
        $this->get('/portal/attendance');
        $this->assertResponseCode(403);
        $this->db->update('users', ['is_active' => 0], ['id' => 9]);
        $this->get('/portal/duties');
        $this->assertSessionNotHasKey('Auth');
    }
}
