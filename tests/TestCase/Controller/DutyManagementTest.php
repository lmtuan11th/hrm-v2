<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Test\Support\AttendanceFixture;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class DutyManagementTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        foreach ([
            'duty_types' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                "code TEXT NOT NULL UNIQUE",
                "duty_type_name TEXT NOT NULL",
                "legacy_value INTEGER NOT NULL UNIQUE",
                "period_mask INTEGER NOT NULL",
                "description TEXT",
                "is_active BOOLEAN NOT NULL DEFAULT 1",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
            ]),
            'duty_policies' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                "code TEXT NOT NULL UNIQUE",
                "policy_name TEXT NOT NULL",
                "org_structure_id INTEGER",
                "att_grade_type_id INTEGER",
                "date_effective DATE NOT NULL",
                "morning_start TIME",
                "morning_end TIME",
                "afternoon_start TIME",
                "afternoon_end TIME",
                "night_start TIME",
                "night_end TIME",
                "night_end_next_day BOOLEAN NOT NULL DEFAULT 1",
                "requires_attendance_log BOOLEAN NOT NULL DEFAULT 1",
                "auto_suggest_rest BOOLEAN NOT NULL DEFAULT 1",
                "default_rest_type INTEGER DEFAULT 3",
                "overtime_handling TEXT NOT NULL DEFAULT 'SEPARATE'",
                "description TEXT",
                "is_active BOOLEAN NOT NULL DEFAULT 1",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
            ]),
            'duty_credit_rules' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                "duty_policy_id INTEGER NOT NULL",
                'rest_type INTEGER',
                'worked_mask INTEGER',
                'day_type TEXT',
                'duty_mask INTEGER',
                'date_effective DATE',
                "target_paid_days DECIMAL(7, 2) NOT NULL",
                "description TEXT",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
                "UNIQUE (duty_policy_id, rest_type, worked_mask)",
                'UNIQUE (duty_policy_id, day_type, duty_mask, date_effective)',
            ]),
            'employee_duties' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                "code TEXT",
                "employee_id INTEGER NOT NULL",
                "duty_date DATE NOT NULL",
                "duty_type_id INTEGER NOT NULL",
                "duty_policy_id INTEGER NOT NULL",
                "night_shift_id INTEGER",
                "status TEXT NOT NULL DEFAULT 'Draft'",
                "approved_by INTEGER",
                "approved_at DATETIME",
                "description TEXT",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
            ]),
            'duty_rests' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                "employee_duty_id INTEGER NOT NULL",
                "employee_id INTEGER NOT NULL",
                "rest_date DATE NOT NULL",
                "rest_type INTEGER NOT NULL",
                "status TEXT NOT NULL DEFAULT 'Draft'",
                "is_suggested BOOLEAN NOT NULL DEFAULT 0",
                "approved_by INTEGER",
                "approved_at DATETIME",
                "description TEXT",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
            ]),
            'duty_daily_adjustments' => implode(', ', [
                "id INTEGER PRIMARY KEY",
                'duty_rest_id INTEGER UNIQUE',
                'employee_duty_id INTEGER UNIQUE',
                'source_duty_ids TEXT',
                'verified_mask INTEGER',
                'duty_credit_rule_id INTEGER',
                "employee_id INTEGER NOT NULL",
                "work_date DATE NOT NULL",
                "attendance_id INTEGER",
                "duty_policy_id INTEGER NOT NULL",
                'worked_mask INTEGER',
                "base_paid_days DECIMAL(7, 2) NOT NULL",
                "target_paid_days DECIMAL(7, 2) NOT NULL",
                "adjustment_paid_days DECIMAL(7, 2) NOT NULL",
                "calculated_at DATETIME NOT NULL",
                "created_by TEXT",
                "modified_by TEXT",
                "created DATETIME",
                "modified DATETIME",
                "is_deleted BOOLEAN NOT NULL DEFAULT 0",
            ]),
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'org_structures' => 'id INTEGER PRIMARY KEY, parent_id INTEGER, code TEXT, org_structure_name TEXT, order_number INTEGER, date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'shifts' => 'id INTEGER PRIMARY KEY, code TEXT, shift_name TEXT, is_deleted BOOLEAN',
            'att_grade_types' => 'id INTEGER PRIMARY KEY, code TEXT, att_grade_name TEXT, is_deleted BOOLEAN',
            'work_histories' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, org_structure_id INTEGER, date_effective DATETIME, date_expiry DATETIME, is_deleted BOOLEAN',
            'att_grades' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, att_grade_type_id INTEGER, date_effective DATETIME, is_deleted BOOLEAN',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $name => $columns) {
            $this->db->execute("CREATE TABLE $name ($columns)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', ['id' => 4, 'code' => 'NV04', 'employee_name' => 'Nhân viên thử', 'date_quit' => '2026-01-31 00:00:00']);
        $this->db->insert('employees', ['id' => 5, 'code' => 'NV05', 'employee_name' => 'Nhân viên thử khác']);
        $this->db->insert('shifts', ['id' => 10, 'code' => 'NIGHT', 'shift_name' => 'Ca đêm mẫu']);
        $this->db->insert('org_structures', ['id' => 20, 'code' => 'ROOT', 'org_structure_name' => 'Khối mẫu']);
        $this->db->insert('org_structures', ['id' => 21, 'parent_id' => 20, 'code' => 'CHILD', 'org_structure_name' => 'Đơn vị mẫu']);
        $this->db->insert('att_grade_types', ['id' => 30, 'code' => 'GRADE', 'att_grade_name' => 'Phương thức mẫu']);
        $this->db->insert('duty_types', ['id' => 2, 'code' => 'N', 'duty_type_name' => 'Trực đêm', 'legacy_value' => 4, 'period_mask' => 4]);
        $this->db->insert('duty_types', ['id' => 3, 'code' => 'D', 'duty_type_name' => 'Trực sáng', 'legacy_value' => 1, 'period_mask' => 1]);
        $this->db->insert('duty_policies', [
            'id' => 11, 'code' => 'NIGHT', 'policy_name' => 'Chính sách mẫu', 'date_effective' => '2024-01-01',
            'night_start' => '19:03:21', 'night_end' => '00:00:00', 'night_end_next_day' => 1,
        ]);
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'DutyTypes', 'DutyPolicies', 'DutyCreditRules', 'EmployeeDuties', 'DutyRests', 'DutyDailyAdjustments',
            'Employees', 'OrgStructures', 'Shifts', 'AttGradeTypes', 'Users', 'UserRoles', 'UserPermissions',
        ] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(DutyTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testDutyCatalogsHonorPermissionsAndProtectedFields(): void
    {
        foreach ([
            'duty-types' => 'duty_types', 'duty-policies' => 'duty_policies', 'duty-credit-rules' => 'duty_credit_rules',
            'employee-duties' => 'employee_duties', 'duty-rests' => 'duty_rests', 'duty-daily-adjustments' => 'duty_daily_adjustments',
        ] as $url => $prefix) {
            $this->get('/' . $url . '/get-list');
            $this->assertResponseCode(403);
            $this->grant($prefix, 'view');
            $this->get('/' . $url);
            $this->assertResponseOk();
            $this->assertResponseNotContains('data-crud-action="add"');
            if ($url === 'duty-policies') {
                $this->assertResponseContains('name="requires_attendance_log"');
            }
            if ($url === 'duty-credit-rules') {
                $this->assertResponseContains('data-field="credit_kind"');
                $this->assertResponseContains('data-field="duty_mask"');
            }
            $this->get('/' . $url . '/get-list');
            $this->assertResponseOk();
            $this->get('/' . $url . '/get-options');
            $this->assertResponseOk();
        }
        $this->post('/employee-duties/approve/1');
        $this->assertResponseCode(403);
        $this->post('/duty-rests/submit/1');
        $this->assertResponseCode(403);
        $this->get('/employees/lookup?context=employee-duties&keyword=NV04');
        $this->assertResponseOk();
        self::assertSame([4], array_column($this->body()['data'], 'id'));

        $this->grant('duty_types', 'create', 'edit', 'delete');
        $input = ['code' => 'COMBINED', 'duty_type_name' => 'Tổ hợp thử', 'legacy_value' => 5];
        foreach (['=SUM(1)', '<b>', 'A/B', str_repeat('A', 33)] as $code) {
            $this->post('/duty-types/add', ['code' => $code] + $input);
            $this->assertResponseCode(422);
        }
        $this->post('/duty-types/add', $input + ['period_mask' => 2, 'id' => 900, 'created_by' => 'spoof', 'is_deleted' => 1]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $row = $this->row('duty_types', $id);
        self::assertNotSame(900, $id);
        self::assertSame(7, $row['period_mask']);
        self::assertSame('19', $row['created_by']);
        self::assertSame(0, $row['is_deleted']);
        $this->post('/duty-types/add', $input);
        $this->assertResponseCode(409);
        $this->delete('/duty-types/delete/' . $id);
        $this->assertResponseOk();
        $this->post('/duty-types/add', $input);
        $this->assertResponseOk();
        self::assertSame($id, $this->body()['data']['id']);
    }

    public function testCreditRulesBeforeDirectExtension(): void
    {
        // Reuse the original DDL in this test's private SQLite database.
        $this->db->execute('ALTER TABLE duty_credit_rules RENAME TO extended_rules');
        AttendanceFixture::createSchema($this->db, ['duty_credit_rules']);
        $this->grant('duty_credit_rules', 'view', 'create', 'edit', 'delete');
        $this->get('/duty-credit-rules');
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-field="credit_kind"');
        $this->assertResponseContains('id="DutyCreditRule-rest_type"');
        $this->assertResponseContains('id="DutyCreditRule-worked_mask"');
        $this->post('/duty-credit-rules/add', [
            'duty_policy_id' => 11,
            'rest_type' => 0,
            'worked_mask' => 3,
            'target_paid_days' => '2',
            'description' => 'Legacy rule',
        ]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->put('/duty-credit-rules/edit/' . $id, ['target_paid_days' => '1.5']);
        $this->assertResponseOk();
        foreach (['Legacy', 'NIGHT', 'Chính sách mẫu', '11'] as $term) {
            $this->get('/duty-credit-rules/get-list?keyword=' . rawurlencode($term) . '&duty_policy_id=11');
            $this->assertResponseOk();
            self::assertSame([$id], array_column($this->body()['data'], 'id'));
        }
        $this->get('/duty-credit-rules/get-list?keyword=missing');
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']);
        $this->get('/duty-credit-rules/view/' . $id);
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['data']['rest_type']);
        self::assertEquals(1.5, $this->body()['data']['target_paid_days']);
        $this->delete('/duty-credit-rules/delete/' . $id);
        $this->assertResponseOk();
        self::assertEquals(1, $this->row('duty_credit_rules', $id)['is_deleted']);
    }

    public function testPolicyClockAndMatrix(): void
    {
        $this->grant('duty_policies', 'view', 'create', 'edit');
        $this->grant('duty_credit_rules', 'view', 'create', 'edit', 'delete');
        $base = [
            'code' => 'P1', 'policy_name' => 'Phạm vi mẫu', 'date_effective' => '2024-01-01',
            'org_structure_id' => 21, 'att_grade_type_id' => 30, 'night_start' => '23:59:59', 'night_end' => '00:00',
        ];
        foreach ([
            ['date_effective' => '2024-02-30'], ['morning_start' => '08:00:00'], ['night_end_next_day' => 0],
            ['night_end' => '25:01:00'], ['org_structure_id' => 99], ['overtime_handling' => 'MERGE'], ['requires_attendance_log' => 2],
        ] as $invalid) {
            $this->post('/duty-policies/add', array_replace($base, $invalid));
            $this->assertResponseCode(422);
        }
        $this->post('/duty-policies/add', $base);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->get('/duty-policies/view/' . $id);
        $this->assertResponseOk();
        self::assertTrue((bool)$this->body()['data']['requires_attendance_log']);
        foreach ([0, 1] as $value) {
            $this->put('/duty-policies/edit/' . $id, ['requires_attendance_log' => $value]);
            $this->assertResponseOk();
            self::assertSame($value, $this->row('duty_policies', $id)['requires_attendance_log']);
            $this->get('/duty-policies/view/' . $id);
            self::assertSame($value, (int)$this->body()['data']['requires_attendance_log']);
        }
        self::assertSame('00:00:00', $this->body()['data']['night_end']);
        self::assertSame('2024-01-01', $this->body()['data']['date_effective']);
        $this->post('/duty-policies/add', ['code' => 'SCHEDULE', 'date_effective' => '2024-02-01',
            'requires_attendance_log' => 0] + $base);
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['data']['requires_attendance_log']);
        $this->get('/duty-policies/get-list?keyword=SCHEDULE');
        self::assertSame(0, (int)$this->body()['data'][0]['requires_attendance_log']);
        $this->get('/duty-policies/get-list?org_structure_id=20');
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']);
        $this->get('/duty-policies/get-options');
        $this->assertResponseOk();
        self::assertSame([20, 21], array_column($this->body()['data']['org_structures'], 'id'));
        $this->post('/duty-policies/add', array_replace($base, ['code' => 'P2']));
        $this->assertResponseCode(422);
        $direct = [
            'duty_policy_id' => $id,
            'day_type' => 'Weekend',
            'duty_mask' => 3,
            'date_effective' => '2026-12-01',
            'target_paid_days' => '1',
        ];
        $cases = [
            ['day_type' => 'Sunday'], ['date_effective' => '2026-02-30'], ['duty_mask' => 8],
            ['rest_type' => 0], ['worked_mask' => 0], ['date_effective' => null],
        ];
        foreach ($cases as $invalid) {
            $this->post('/duty-credit-rules/add', $invalid + $direct);
            $this->assertResponseCode(422);
        }
        $this->post('/duty-credit-rules/add', $direct);
        $this->assertResponseOk();
        $directId = $this->body()['data']['id'];
        $this->post('/duty-credit-rules/add', $direct);
        $this->assertResponseCode(422);
        $this->put('/duty-credit-rules/edit/' . $directId, ['target_paid_days' => '2']);
        $this->assertResponseOk();
        $this->get('/duty-credit-rules/view/' . $directId);
        $this->assertResponseOk();
        self::assertSame('2026-12-01', $this->body()['data']['date_effective']);
        self::assertNull($this->body()['data']['worked_mask']);
        $this->db->insert('duty_daily_adjustments', [
            'employee_id' => 4,
            'work_date' => '2026-12-13',
            'duty_policy_id' => $id,
            'employee_duty_id' => 1,
            'source_duty_ids' => '1',
            'verified_mask' => 3,
            'duty_credit_rule_id' => $directId,
            'base_paid_days' => 0,
            'target_paid_days' => 2,
            'adjustment_paid_days' => 2,
            'calculated_at' => '2026-12-14 08:00:00',
        ]);
        $this->delete('/duty-credit-rules/delete/' . $directId);
        $this->assertResponseCode(422);
        $this->put('/duty-credit-rules/edit/' . $directId, ['target_paid_days' => '1']);
        $this->assertResponseCode(422);
        $this->post('/duty-credit-rules/add', ['date_effective' => '2027-01-01'] + $direct);
        $this->assertResponseOk();
        $rule = ['duty_policy_id' => $id, 'rest_type' => 0, 'worked_mask' => 0, 'target_paid_days' => '1.25'];
        foreach (['3.01', '0.001', '-0.1'] as $invalid) {
            $this->post('/duty-credit-rules/add', array_replace($rule, ['target_paid_days' => $invalid]));
            $this->assertResponseCode(422);
        }
        $this->post('/duty-credit-rules/add', $rule);
        $this->assertResponseOk();
        $ruleId = $this->body()['data']['id'];
        $this->get('/duty-credit-rules/view/' . $ruleId);
        $this->assertResponseOk();
        self::assertSame('1.25', (string)$this->body()['data']['target_paid_days']);
        self::assertSame(0, $this->body()['data']['worked_mask']);
        $this->delete('/duty-credit-rules/delete/' . $ruleId);
        $this->assertResponseOk();
        $this->post('/duty-credit-rules/add', $rule);
        $this->assertResponseOk();
        self::assertSame($ruleId, $this->body()['data']['id']);
    }

    public function testAssignmentScopeAndNonNightRules(): void
    {
        $this->grant('employee_duties', 'view', 'create', 'edit', 'delete');
        $this->db->update('duty_policies', ['org_structure_id' => 21, 'att_grade_type_id' => 30], ['id' => 11]);
        $base = [
            'employee_id' => 4, 'duty_type_id' => 2, 'duty_policy_id' => 11, 'night_shift_id' => 10,
            'duty_date' => '2025-01-31',
        ];
        $this->post('/employee-duties/add', $base);
        $this->assertResponseCode(422);
        $this->db->insert('work_histories', [
            'employee_id' => 4, 'org_structure_id' => 20, 'date_effective' => '2024-01-01 00:00:00',
            'date_expiry' => '2025-01-30 23:59:59',
        ]);
        $this->db->insert('work_histories', [
            'employee_id' => 4, 'org_structure_id' => 21, 'date_effective' => '2025-01-30 00:00:00',
        ]);
        $this->db->insert('att_grades', ['employee_id' => 4, 'att_grade_type_id' => 30, 'date_effective' => '2024-01-01 00:00:00']);
        foreach ([
            ['employee_id' => 900], ['duty_type_id' => 3], ['night_shift_id' => 99], ['duty_policy_id' => 99],
            ['duty_date' => '2023-01-01'],
        ] as $invalid) {
            $this->post('/employee-duties/add', array_replace($base, $invalid));
            $this->assertResponseCode(422);
        }
        $id = $this->addDuty($base + ['status' => 'Approved', 'approved_by' => 999, 'approved_at' => '2025-01-01 00:00:00']);
        self::assertSame('Draft', $this->row('employee_duties', $id)['status']);
        self::assertNull($this->row('employee_duties', $id)['approved_by']);
        $this->post('/employee-duties/add', $base);
        $this->assertResponseCode(422);
        $this->put('/employee-duties/edit/' . $id, ['description' => 'Đổi ghi chú', 'created_by' => 'spoof']);
        $this->assertResponseOk();
        self::assertSame($base['duty_date'], $this->row('employee_duties', $id)['duty_date']);
        self::assertSame('19', $this->row('employee_duties', $id)['created_by']);
        $this->get('/employee-duties/get-calendar?month=2025-01&employee_id=4');
        $this->assertResponseOk();
        self::assertSame(31, $this->body()['days']);
        self::assertSame([$id], array_column($this->body()['data'], 'id'));
        $this->delete('/employee-duties/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, $this->row('employee_duties', $id)['is_deleted']);
    }

    public function testWorkflowSuggestsDraftAcrossMonthAndProtectsHistory(): void
    {
        $this->grant('employee_duties', 'view', 'create', 'edit', 'delete', 'submit', 'approve', 'reject', 'cancel');
        $this->grant('duty_rests', 'view', 'create', 'edit', 'delete', 'submit', 'approve', 'reject', 'cancel');
        $id = $this->addDuty(['employee_id' => 4, 'duty_type_id' => 2, 'duty_policy_id' => 11, 'duty_date' => '2025-01-31']);
        $this->post('/duty-rests/add', ['employee_duty_id' => $id, 'rest_type' => 0]);
        $this->assertResponseCode(422);
        $this->post('/employee-duties/approve/' . $id);
        $this->assertResponseCode(422);
        foreach (['submit', 'reject', 'submit', 'approve'] as $action) {
            $this->post('/employee-duties/' . $action . '/' . $id);
            $this->assertResponseOk();
        }
        $row = $this->row('employee_duties', $id);
        self::assertSame('Approved', $row['status']);
        self::assertSame(19, $row['approved_by']);
        self::assertNotEmpty($row['approved_at']);
        $rest = $this->db->selectQuery()->from('duty_rests')->select('*')->execute()->fetch('assoc');
        self::assertSame('Draft', $rest['status']);
        self::assertSame('2025-02-01', $rest['rest_date']);
        self::assertSame(4, $rest['employee_id']);
        self::assertSame(1, $rest['is_suggested']);
        self::assertSame(3, $rest['rest_type']);
        $restId = $rest['id'];
        $this->post('/employee-duties/cancel/' . $id);
        $this->assertResponseCode(422);
        $this->put('/employee-duties/edit/' . $id, ['description' => 'Không đổi']);
        $this->assertResponseCode(422);
        $this->post('/duty-rests/add', ['employee_duty_id' => $id, 'rest_type' => 0]);
        $this->assertResponseCode(422);
        $this->get('/duty-rests/get-options');
        $this->assertResponseOk();
        self::assertSame([$id], array_column($this->body()['data']['approved_night_duties'], 'id'));
        $this->put('/duty-rests/edit/' . $restId, ['rest_type' => 0, 'employee_id' => 5, 'rest_date' => '2025-09-10']);
        $this->assertResponseOk();
        $this->get('/duty-rests/view/' . $restId);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame(4, $data['employee_id']);
        self::assertSame('2025-02-01', $data['rest_date']);
        self::assertSame(0, $data['rest_type']);
        foreach (['submit', 'approve'] as $action) {
            $this->post('/duty-rests/' . $action . '/' . $restId);
            $this->assertResponseOk();
        }
        $this->delete('/duty-rests/delete/' . $restId);
        $this->assertResponseCode(422);
    }

    public function testApprovalAndSuggestionRollBackTogether(): void
    {
        $this->grant('employee_duties', 'create', 'submit', 'approve');
        $id = $this->addDuty(['employee_id' => 4, 'duty_type_id' => 2, 'duty_policy_id' => 11, 'duty_date' => '2025-02-28']);
        $this->post('/employee-duties/submit/' . $id);
        $this->assertResponseOk();
        $this->db->execute("CREATE TRIGGER reject_suggestion BEFORE INSERT ON duty_rests
            BEGIN SELECT RAISE(ABORT, 'isolated test rollback'); END");
        $this->post('/employee-duties/approve/' . $id);
        $this->assertResponseCode(500);
        self::assertSame('Pending', $this->row('employee_duties', $id)['status']);
        self::assertNull($this->row('employee_duties', $id)['approved_by']);
        self::assertFalse($this->db->selectQuery()->from('duty_rests')->select('id')->execute()->fetch('assoc'));
    }

    public function testManualRestAndReadOnlySnapshot(): void
    {
        $this->grant('employee_duties', 'create', 'submit', 'approve');
        $this->grant('duty_rests', 'view', 'create', 'delete');
        $this->grant('duty_types', 'edit', 'delete');
        $this->grant('duty_policies', 'edit', 'delete');
        $this->grant('duty_daily_adjustments', 'view');
        $this->db->update('duty_policies', ['auto_suggest_rest' => 0], ['id' => 11]);
        $duty = $this->addDuty(['employee_id' => 4, 'duty_type_id' => 2, 'duty_policy_id' => 11, 'duty_date' => '2024-12-31']);
        foreach (['submit', 'approve'] as $action) {
            $this->post('/employee-duties/' . $action . '/' . $duty);
            $this->assertResponseOk();
        }
        self::assertFalse($this->db->selectQuery()->from('duty_rests')->select('id')->execute()->fetch('assoc'));
        $this->post('/duty-rests/add', ['employee_duty_id' => $duty, 'rest_type' => 1, 'is_suggested' => 1]);
        $this->assertResponseOk();
        $rest = $this->body()['data']['id'];
        self::assertSame(0, $this->row('duty_rests', $rest)['is_suggested']);
        self::assertSame('2025-01-01', $this->row('duty_rests', $rest)['rest_date']);
        $this->put('/duty-types/edit/2', ['description' => 'Đã được dùng']);
        $this->assertResponseCode(422);
        $this->delete('/duty-policies/delete/11');
        $this->assertResponseCode(422);

        $this->db->insert('duty_daily_adjustments', [
            'id' => 23, 'duty_rest_id' => $rest, 'employee_id' => 4, 'work_date' => '2025-01-01',
            'duty_policy_id' => 11, 'worked_mask' => 2, 'base_paid_days' => '0.50',
            'target_paid_days' => '1.25', 'adjustment_paid_days' => '0.75', 'calculated_at' => '2025-01-02 07:08:09',
        ]);
        $this->delete('/duty-rests/delete/' . $rest);
        $this->assertResponseCode(422);
        $this->get('/duty-daily-adjustments/get-list?date_from=2025-01-01&date_to=2025-01-01&employee_id=4');
        $this->assertResponseOk();
        self::assertSame([23], array_column($this->body()['data'], 'id'));
        $this->get('/duty-daily-adjustments/view/23');
        $this->assertResponseOk();
        $row = $this->body()['data'];
        self::assertSame('2025-01-01', $row['work_date']);
        self::assertSame('0.75', (string)$row['adjustment_paid_days']);
        self::assertSame('2025-01-02 07:08:09', $row['calculated_at']);
        $this->post('/duty-daily-adjustments/add', ['id' => 999]);
        $this->assertResponseCode(404);
    }

    private function addDuty(array $data): int
    {
        $this->post('/employee-duties/add', $data);
        $this->assertResponseOk();

        return $this->body()['data']['id'];
    }

    private function grant(string $prefix, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = $prefix . '.' . $action;
            $this->db->insert('permissions', ['code' => $code]);
            $permission = $this->db->selectQuery()->from('permissions')->select('id')
                ->where(['code' => $code])->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $permission['id'], 'is_allowed' => 1]);
        }
    }

    private function row(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class DutyTestApplication extends Application
{
    public function __construct(string $configDir, private readonly TableLocator $tables)
    {
        parent::__construct($configDir);
    }

    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }
}
