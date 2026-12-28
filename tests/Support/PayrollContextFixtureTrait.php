<?php
declare(strict_types=1);

namespace App\Test\Support;

use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Database\Query;
use Cake\Database\StatementInterface;
use Cake\ORM\Locator\TableLocator;

/** Shared isolated payroll source data for the input report and monthly calculations. */
trait PayrollContextFixtureTrait
{
    private Connection $db;
    private TableLocator $tables;
    private const MONTH = '2026-12';
    private const SALARY = ['employee_id' => 2, 'date_effective' => '2026-11-01', 'basic_salary' => '15000000'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = new class (['driver' => new Sqlite(['database' => ':memory:'])]) extends Connection {
            public int $queries = 0;

            public function run(Query $query): StatementInterface
            {
                $this->queries++;

                return parent::run($query);
            }
        };
        $this->tables = new TableLocator();
        AttendanceFixture::createSchema($this->db, [
            'users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
            'employees', 'org_structures', 'work_histories', 'job_titles', 'positions', 'labor_forms', 'locations',
            'payroll_groups', 'payroll_tables', 'currencies', 'leave_types', 'overtime_types', 'shifts',
            'attendances', 'attendance_items', 'duty_daily_adjustments', 'employee_duties', 'duty_types',
        ], direct: true);
        AttendanceFixture::createSchema($this->db, [
            'sal_grades', 'basic_salaries', 'insurance_salaries', 'employee_usual_allowances',
            'employee_unusual_allowances', 'payroll_formulas', 'payrolls', 'payroll_details', 'payroll_detail_items',
        ], dirname(__DIR__, 2) . '/docs/payroll/HRM_V2_Payroll_Business.sql');
        $this->db->execute('ALTER TABLE attendance_items ADD COLUMN paid_work_day_formula_result DECIMAL(10,6)');
        foreach (
            ['sal_grade_types' => 'sal_grade_type', 'usual_allowances' => 'usual_allowance',
            'unusual_allowances' => 'unusual_allowance'] as $table => $name
        ) {
            $this->db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, code TEXT, {$name}_name TEXT,
                formula TEXT, method_payroll_type TEXT, is_deleted BOOLEAN NOT NULL DEFAULT 0)");
            $this->db->insert($table, ['id' => 1, 'code' => 'A', $name . '_name' => 'Loại A']);
        }
        foreach (
            ['Users', 'Roles', 'Permissions', 'UserRoles', 'RolePermissions', 'UserPermissions', 'Employees',
            'OrgStructures', 'Payrolls', 'PayrollFormulas', 'PayrollGroups', 'SalGradeTypes', 'SalGrades', 'BasicSalaries',
            'InsuranceSalaries', 'Currencies', 'EmployeeUsualAllowances', 'EmployeeUnusualAllowances',
            'UsualAllowances', 'UnusualAllowances'] as $alias
        ) {
            $this->tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->db->insert('users', [
            'id' => 42, 'employee_id' => 1, 'username' => 'tester', 'password' => 'fixture',
            'full_name' => 'Test', 'is_active' => 1,
        ]);
        foreach ([1 => null, 2 => 1, 3 => null] as $id => $parent) {
            $this->db->insert('org_structures', [
                'id' => $id, 'code' => "O$id", 'org_structure_name' => "Đơn vị $id", 'parent_id' => $parent,
            ]);
            $this->db->insert('employees', [
                'id' => $id, 'code' => "E$id", 'employee_name' => "Nhân viên $id", 'org_structure_id' => $id,
                'date_employment' => '2025-01-01', 'gender' => 'M', 'dob' => '1990-01-01',
            ]);
            $this->db->insert('work_histories', [
                'id' => $id, 'employee_id' => $id, 'org_structure_id' => $id, 'date_effective' => '2025-01-01',
                'payroll_group_id' => 1, 'payroll_table_id' => 1,
            ]);
        }
        foreach ([1, 2] as $id) {
            $this->db->insert('payroll_groups', [
                'id' => $id, 'code' => "G$id", 'payroll_group_name' => "Nhóm $id",
            ]);
            $this->db->insert('payroll_tables', [
                'id' => $id, 'code' => "T$id", 'payroll_table_name' => "Mẫu $id",
            ]);
            $this->db->insert('currencies', ['id' => $id, 'code' => "C$id", 'currency_name' => "Tiền $id"]);
            $this->db->insert('leave_types', [
                'id' => $id, 'code' => "P$id", 'name' => "Nghỉ $id", 'is_deleted' => 0,
            ]);
            $this->db->insert('overtime_types', [
                'id' => $id, 'code' => "OT$id", 'overtime_type_name' => "OT $id", 'is_deleted' => 0,
            ]);
        }
        $this->db->insert('sal_grades', [
            'employee_id' => 2, 'date_effective' => '2026-01-01', 'sal_grade_type_id' => 1,
        ]);
        $this->db->insert('basic_salaries', ['allowance_value1' => '1200.25', 'personal_rate' => '1.25'] + self::SALARY);
        $this->db->insert('insurance_salaries', [
            'employee_id' => 2, 'date_effective' => '2026-12-15', 'insurance_salary' => '8000000',
            'insurance_rate' => '0.125',
        ]);
        $this->db->insert('attendances', [
            'id' => 9, 'employee_id' => 2, 'work_history_id' => 2, 'attendance_month' => '2026-12-01',
            'std_work_day' => 27, 'real_work_day' => 12, 'paid_work_day' => 7, 'late_hours' => '0.5',
            'early_hours' => '0.25', 'late_early_count' => 2, 'paid_leave_hours' => 8, 'un_paid_leave_hours' => 4,
            'leave_type_id1' => 1, 'leave_hours1' => 8, 'leave_type_id2' => 2, 'leave_hours2' => 4,
            'overtime_type_id1' => 1, 'overtime_hours1' => '2.5',
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 9, 'attendance_date' => '2026-12-05', 'work_hours' => 4, 'work_paid_hours' => 3,
            'late_min_round' => 30, 'early_min_round' => 15, 'paid_work_day_formula_result' => 0,
            'overtime_type_id1' => 1, 'overtime_hours1' => '2.5',
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 9, 'attendance_date' => '2026-12-16', 'work_hours' => 0, 'work_paid_hours' => 0,
            'leave_type_id1' => 1, 'leave_hours1' => 8, 'paid_leave_hours' => 8,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 9, 'attendance_date' => '2026-12-26', 'work_hours' => 6, 'work_paid_hours' => 6,
            'leave_type_id1' => 2, 'leave_hours1' => 4, 'un_paid_leave_hours' => 4,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 9, 'attendance_date' => '2026-12-27', 'work_hours' => 100, 'is_deleted' => 1,
        ]);
        $duty = [
            'attendance_id' => 9, 'employee_id' => 2, 'duty_policy_id' => 1, 'work_date' => '2026-12-05',
            'base_paid_days' => 0, 'target_paid_days' => 1, 'adjustment_paid_days' => 1,
            'calculated_at' => '2026-12-31',
        ];
        $this->db->insert('duty_daily_adjustments', ['duty_rest_id' => 1, 'worked_mask' => 1] + $duty);
        $this->db->insert('duty_daily_adjustments', [
            'employee_duty_id' => 1, 'source_duty_ids' => '1,2', 'verified_mask' => 3, 'duty_credit_rule_id' => 1,
            'base_paid_days' => 1, 'adjustment_paid_days' => 0, 'verification_snapshot' => '{"turns":[{"id":1},{"id":2}]}',
        ] + $duty);
        $this->formula('BasicSalaryNew + PaidWorkDay + OvertimeHours_OT2');
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function formula(string $expression): void
    {
        $this->db->insert('payroll_formulas', [
            'code' => 'F', 'formula_type' => 'Number', 'formula' => $expression, 'order_no' => 10,
            'payroll_group_id' => 1, 'is_all_payroll_group' => 0,
        ]);
    }

    private function grant(string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = self::PERMISSION . ".$action";
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => self::PERMISSION]);
            $id = (int)$this->db->execute('SELECT MAX(id) FROM permissions')->fetchColumn(0);
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}
