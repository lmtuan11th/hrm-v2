<?php
declare(strict_types=1);

namespace App\Test\Support;

use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Locator\TableLocator;
use Cake\Utility\Inflector;

final class WorkdayFixture
{
    public const MONTH = '2025-12';

    public const CASES = [
        1 => 'Ca qua năm, log đúng biên và ngày nghỉ việc',
        2 => 'Ngày vào làm, giờ cùng timestamp từ hai máy, ngày quit exclusive',
        3 => 'Chuyển đơn vị giữa ngày, grade đổi đầu ngày và không dùng đơn vị hiện tại',
        4 => 'Manual active NULL và Machine cũ cùng ngày',
        5 => 'Cá nhân Off chặn lịch đơn vị, có cặp log ngày nghỉ',
        6 => 'Không có WorkHistory và roster',
        7 => 'Một log Out trước giữa ca',
        8 => 'Một log từ giữa ca, thiếu IN',
        9 => 'Không có log, ngày lễ có lịch',
        10 => 'Nửa ngày phép kèm phút trễ và công thức số học',
        11 => 'Nghỉ theo giờ MiddleShift trừ khoảng giao, Thai kỳ',
        12 => 'Hai nửa ngày Approved thành nghỉ Full và vẫn có log',
        13 => 'NoInOut, phép không Approved không áp dụng',
        14 => 'WDeposit điền mốc thiếu sau khi gán root',
        15 => 'Ngày lễ không ca, loại phép remove_holiday',
        16 => 'Ca lưu trữ hoặc thiếu tham chiếu trả skipped',
        17 => 'Không có assignment grade nào trả skipped',
        18 => 'Grade type đã xóa, không có phương thức fallback',
        19 => 'Duty/Rest approved chỉ đóng góp metadata',
        20 => 'Đơn công tác Approved và thai sản qua ngày',
        21 => 'Roster Switch thắng Daily, dùng ca rồi phát hiện log ngoài lịch',
        22 => 'Assignment trùng mốc hiệu lực giữ thứ tự nguồn',
        23 => 'Hai ca khớp giờ không phân biệt được, skipped',
        24 => 'Ngày bắt đầu tháng, cửa truy vấn chặn log từ tháng trước',
        25 => 'Off ngày sau ca đêm, phân bổ giờ ngày nghỉ',
    ];

    public static function environment(bool $v1Fallback = false): array
    {
        $db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $tables = (new TableLocator())->allowFallbackClass($v1Fallback);
        $days = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
        $shiftColumns = implode(', ', array_map(static fn(string $day): string => "{$day}_shift_id INTEGER", $days));
        $orgColumns = implode(', ', array_map(static fn(string $day): string => "{$day}_shift_id1 INTEGER, {$day}_shift_id2 INTEGER", $days));
        foreach ([
            'Employees' => 'code TEXT, employee_name TEXT, date_employment DATETIME, date_quit DATETIME, org_structure_id INTEGER, att_grade_type_id INTEGER',
            'WorkHistories' => 'employee_id INTEGER, org_structure_id INTEGER, date_effective DATETIME, date_expiry DATETIME',
            'OrgStructures' => 'parent_id INTEGER, code TEXT, org_structure_name TEXT, order_number INTEGER, date_start DATETIME, date_end DATETIME',
            'AttGrades' => 'employee_id INTEGER, att_grade_type_id INTEGER, date_effective DATETIME',
            'AttGradeTypes' => 'tracking_method_type TEXT, w_from INTEGER, w_end INTEGER, w_deposit INTEGER,
                l_from INTEGER, l_end INTEGER, ot_from INTEGER, ot_end INTEGER, late_min_formular TEXT,
                early_min_formular TEXT, holiday_leave_id INTEGER, business_leave_id INTEGER, pregnant_leave_id INTEGER',
            'Shifts' => 'shift_name TEXT, time_start DATETIME, time_end DATETIME, before_hours DECIMAL(10,2),
                after_hours DECIMAL(10,2), break_time_start DATETIME, break_time_end DATETIME, night_shift_start DATETIME,
                night_shift_end DATETIME, work_hours DECIMAL(10,2), first_half_as_full BOOLEAN, pregnancy_type TEXT,
                pregnancy_priority BOOLEAN',
            'Rosters' => "employee_id INTEGER, date_start DATETIME, date_end DATETIME, roster_type TEXT, $shiftColumns",
            'OrgRosters' => "org_structure_id INTEGER, date_effective DATETIME, $orgColumns",
            'AttendanceLogs' => 'employee_id INTEGER, time_log DATETIME, log_type TEXT, card_code TEXT, machine_no TEXT',
            'LeaveTypes' => 'name TEXT, remove_holiday BOOLEAN',
            'LeaveDays' => 'employee_id INTEGER, status TEXT, date_start DATETIME, date_end DATETIME, duration_type TEXT, leave_type_id INTEGER',
            'Holidays' => 'holiday_date DATETIME',
            'Pregnancies' => 'employee_id INTEGER, date_start DATETIME, date_end DATETIME, early_type TEXT',
            'Maternities' => 'employee_id INTEGER, date_start DATETIME, date_end DATETIME, date_end_real DATETIME',
            'BusinessTrips' => 'employee_id INTEGER, status TEXT, date_start_actual DATETIME, date_end_actual DATETIME',
            'DutyTypes' => 'code TEXT, is_active BOOLEAN DEFAULT 1, period_mask INTEGER, duty_type_name TEXT, modified DATETIME',
            'DutyPolicies' => 'org_structure_id INTEGER, att_grade_type_id INTEGER, requires_attendance_log BOOLEAN DEFAULT 1, is_active BOOLEAN DEFAULT 1, policy_name TEXT, date_effective DATE, morning_start TIME, morning_end TIME,
                afternoon_start TIME, afternoon_end TIME, night_start TIME, night_end TIME, night_end_next_day BOOLEAN,
                modified DATETIME',
            'EmployeeDuties' => 'employee_id INTEGER, status TEXT, duty_date DATE, duty_type_id INTEGER,
                approved_at DATETIME, duty_policy_id INTEGER, night_shift_id INTEGER',
            'DutyRests' => 'employee_id INTEGER, status TEXT, rest_date DATE, employee_duty_id INTEGER,
                rest_type INTEGER, approved_at DATETIME',
            'Workdays' => 'employee_id INTEGER, work_date DATETIME, status TEXT, shift_id INTEGER, workday_type TEXT, data_type TEXT,
                in_time DATETIME, out_time DATETIME, in_time_root DATETIME, out_time_root DATETIME, leave_type_id INTEGER,
                late_min DECIMAL(10,2), early_min DECIMAL(10,2), late_min_round DECIMAL(10,2), early_min_round DECIMAL(10,2),
                work_hours DECIMAL(10,2), pregnancy_hours DECIMAL(10,2), weekend_hours DECIMAL(10,2),
                weekend_night_hours DECIMAL(10,2), holiday_hours DECIMAL(10,2), holiday_night_hours DECIMAL(10,2),
                created DATETIME, modified DATETIME, created_by TEXT, modified_by TEXT',
            'Users' => 'is_active BOOLEAN, employee_id INTEGER',
            'Roles' => 'code TEXT, is_active BOOLEAN',
            'Permissions' => 'code TEXT',
            'UserRoles' => 'user_id INTEGER, role_id INTEGER',
            'RolePermissions' => 'role_id INTEGER, permission_id INTEGER',
            'UserPermissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'Overtimes' => 'employee_id INTEGER, status TEXT, work_date DATETIME',
        ] as $alias => $fields) {
            $table = Inflector::underscore($alias);
            $db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, $fields, is_deleted BOOLEAN)");
            $tables->setConfig($alias, ['connection' => $db]);
        }
        $db->execute('CREATE INDEX idx_attendance_logs_1 ON attendance_logs(employee_id, time_log)');
        $db->execute('CREATE INDEX idx_workdays_emp_date ON workdays(employee_id, work_date)');
        $db->execute('CREATE INDEX idx_workdays_date_status ON workdays(work_date, status, is_deleted)');

        return [$db, $tables];
    }

    public static function calendars(Connection $db): void
    {
        foreach ([10 => 'Đơn vị gốc', 11 => 'Đơn vị A', 12 => 'Đơn vị B'] as $id => $name) {
            $db->insert('org_structures', ['id' => $id, 'org_structure_name' => $name, 'parent_id' => $id === 10 ? null : 10]);
        }
        foreach ([1 => ['08:00:00', '17:00:00', '12:00:00', '13:00:00'], 2 => ['22:00:00', '06:00:00', '02:00:00', '03:00:00']] as $id => [$in, $out, $start, $end]) {
            $db->insert('shifts', [
                'id' => $id, 'shift_name' => $id === 2 ? 'Ca đêm' : 'Ca ngày',
                'time_start' => '2000-01-01 ' . $in, 'time_end' => '2000-01-01 ' . $out,
                'break_time_start' => '2000-01-01 ' . $start, 'break_time_end' => '2000-01-01 ' . $end,
                'before_hours' => 1, 'after_hours' => 1, 'work_hours' => 8,
                'night_shift_start' => '2000-01-01 22:00:00', 'night_shift_end' => '2000-01-01 06:00:00',
            ]);
        }
        foreach (['InOut', 'NoInOut', 'InOut'] as $index => $method) {
            $db->insert('att_grade_types', [
                'id' => $index + 1, 'tracking_method_type' => $method, 'holiday_leave_id' => 1,
                'business_leave_id' => 2, 'pregnant_leave_id' => 3, 'late_min_formular' => 'LateMin * 2',
                'w_from' => 1, 'w_end' => 31, 'w_deposit' => $index === 2 ? 29 : null,
            ]);
        }
        $db->insert('leave_types', ['id' => 1, 'name' => 'Nghỉ lễ']);
        $db->insert('leave_types', ['id' => 2, 'name' => 'Công tác']);
        $db->insert('leave_types', ['id' => 3, 'name' => 'Thai sản']);
        $db->insert('leave_types', ['id' => 4, 'name' => 'Nghỉ thay lễ', 'remove_holiday' => true]);
        $db->insert('holidays', ['holiday_date' => '2025-12-25 00:00:00']);
        $db->insert('holidays', ['holiday_date' => '2025-12-26 00:00:01']);
        $db->insert('holidays', ['holiday_date' => '2026-01-01 00:00:00']);
        foreach ([11 => 1, 12 => 2] as $org => $shift) {
            $db->insert('org_rosters', ['org_structure_id' => $org, 'date_effective' => '2025-11-01 00:00:00'] + self::week($shift, true));
        }
    }

    public static function employee(Connection $db, int $id, array $fields = [], ?int $grade = 1, ?int $org = 11): void
    {
        $db->insert('employees', $fields + [
            'id' => $id, 'code' => 'WD-' . $id, 'employee_name' => 'Nhân viên mẫu ' . $id,
            'date_employment' => '2025-12-01 00:00:00', 'org_structure_id' => 11,
        ]);
        if ($org !== null) {
            $db->insert('work_histories', [
                'employee_id' => $id, 'org_structure_id' => $org, 'date_effective' => '2025-11-01 00:00:00',
            ]);
        }
        if ($grade !== null) {
            $db->insert('att_grades', [
                'employee_id' => $id, 'att_grade_type_id' => $grade, 'date_effective' => '2025-11-01 00:00:00',
            ]);
        }
    }

    public static function logs(Connection $db, int $employeeId, string $date, array $events): void
    {
        foreach ($events as $event) {
            [$time, $type, $device, $deleted] = is_array($event) ? $event + [null, null, null, null] : [$event, null, null, null];
            $db->insert('attendance_logs', [
                'employee_id' => $employeeId, 'time_log' => "$date $time", 'log_type' => $type,
                'machine_no' => $device, 'is_deleted' => $deleted,
            ]);
        }
    }

    public static function roster(Connection $db, int $employeeId, int $shift, string $type, string $start, ?string $end = null): void
    {
        $db->insert('rosters', [
            'employee_id' => $employeeId, 'date_start' => $start, 'date_end' => $end, 'roster_type' => $type,
        ] + self::week($shift, false));
    }

    public static function leave(Connection $db, int $employeeId, string $duration, string $start, string $end, int $type = 4, string $status = 'Approved'): void
    {
        $db->insert('leave_days', [
            'employee_id' => $employeeId, 'duration_type' => $duration, 'date_start' => $start,
            'date_end' => $end, 'leave_type_id' => $type, 'status' => $status,
        ]);
    }

    private static function week(int $shift, bool $organization): array
    {
        $fields = [];
        foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day) {
            $field = $day . '_shift_id';
            if ($organization) {
                $fields[$field . '1'] = $fields[$field . '2'] = $shift;
            } else {
                $fields[$field] = $shift;
            }
        }

        return $fields;
    }
}
