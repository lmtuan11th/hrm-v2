<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkHistoriesTable;
use App\Service\WorkHistoryService;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class WorkHistoriesTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private WorkHistoriesTable $table;
    private WorkHistoryService $service;
    private const FIRST = ['employee_id' => 1, 'date_effective' => '2026-01-01', 'code' => 'H1'];

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $fields = [
            'id INTEGER PRIMARY KEY', 'code TEXT', 'employee_code TEXT', 'job_rotation_type INTEGER',
            'date_effective DATETIME', 'date_expiry DATETIME', 'date_quit DATETIME', 'other_reason_resign TEXT',
            'description TEXT', 'created_by TEXT', 'modified_by TEXT', 'created DATETIME', 'modified DATETIME',
            'is_deleted BOOLEAN',
        ];
        foreach (array_keys(WorkHistoriesTable::REFERENCES) as $field) {
            $fields[] = "$field INTEGER";
        }
        foreach (
            [
            'work_histories' => implode(', ', $fields),
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, is_deleted BOOLEAN',
            'locations' => 'id INTEGER PRIMARY KEY, code TEXT, location_name TEXT, is_deleted BOOLEAN',
            'org_structures' => 'id INTEGER PRIMARY KEY, code TEXT, org_structure_name TEXT, parent_id INTEGER, '
                . 'order_number INTEGER, date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'positions' => 'id INTEGER PRIMARY KEY, code TEXT, position_name TEXT, is_deleted BOOLEAN',
            'job_titles' => 'id INTEGER PRIMARY KEY, code TEXT, job_title_name TEXT, position_id INTEGER, is_deleted BOOLEAN',
            'att_grade_types' => 'id INTEGER PRIMARY KEY, code TEXT, att_grade_name TEXT, is_deleted BOOLEAN',
            'workdays' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, work_date DATE, is_deleted BOOLEAN',
            'attendances' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, attendance_month DATE, work_history_id INTEGER, is_deleted BOOLEAN',
            'employee_duties' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, duty_date DATE, is_deleted BOOLEAN',
            'contracts' => 'id INTEGER PRIMARY KEY, work_history_id INTEGER',
            'appendix_contracts' => 'id INTEGER PRIMARY KEY, work_history_id INTEGER',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
            ] as $name => $columns
        ) {
            $this->db->execute("CREATE TABLE $name ($columns)");
        }
        $this->db->insert('users', ['id' => 9, 'is_active' => 1]);
        $this->db->insert('employees', ['id' => 1, 'code' => 'E1', 'employee_name' => 'Nhân viên mẫu', 'is_deleted' => 0]);
        $this->db->insert('employees', ['id' => 2, 'code' => 'E2', 'employee_name' => 'Quản lý', 'is_deleted' => 0]);
        $this->db->insert('locations', ['id' => 4, 'location_name' => 'Cơ sở 4', 'is_deleted' => 0]);
        $this->db->insert('locations', ['id' => 5, 'location_name' => 'Cơ sở cũ', 'is_deleted' => 1]);
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['WorkHistories', 'Employees', 'OrgStructures', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->table = $tables->get('WorkHistories');
        $this->service = new WorkHistoryService($this->table);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 9, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = str_contains($action, '.') ? $action : 'work_histories.' . $action;
            $this->db->insert('permissions', ['code' => $code]);
            $id = $this->db->execute('SELECT MAX(id) FROM permissions')->fetchColumn(0);
            $this->db->insert('user_permissions', ['user_id' => 9, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function data(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    public function testCreateEditFilterAndDelete(): void
    {
        $this->grant('view', 'create', 'edit', 'delete');
        $this->get('/work-histories/get-options');
        $this->assertResponseOk();
        self::assertSame([4], array_column($this->data()['location_id'], 'id'));
        self::assertArrayNotHasKey('payroll_group_id', $this->data());
        $this->post('/work-histories/add', self::FIRST + [
            'location_id' => 4, 'direct_supervisor_id' => 2, 'job_rotation_type' => 0,
            'created_by' => 'forged', 'id' => 100, 'is_deleted' => 1,
        ]);
        $this->assertResponseOk();
        $saved = $this->table->get(1);
        self::assertSame('tester', $saved->created_by);
        self::assertNotNull($saved->created);
        self::assertSame('E1', $saved->employee_code);
        self::assertSame(0, $saved->job_rotation_type);
        $this->db->update('employees', ['code' => 'NEW'], ['id' => 1]);
        $this->put('/work-histories/edit/1', ['date_expiry' => '2026-03-31']);
        $this->assertResponseOk();
        $this->get('/work-histories/view/1');
        $this->assertResponseOk();
        self::assertSame('E1', $this->data()['employee_code']);
        self::assertSame('Quản lý', $this->data()['direct_supervisor_name']);
        $status = date('Y-m-d') < '2026-01-01' ? 'pending' : (date('Y-m-d') <= '2026-03-31' ? 'active' : 'expired');
        $this->get('/work-histories/get-work-histories?keyword=E1&employee_id=1&location_id=4&at=2026-03-31&status=' . $status);
        $this->assertResponseOk();
        self::assertSame([1], array_column($this->data(), 'id'));
        $this->get('/work-histories/get-work-histories?at=2026-04-01');
        self::assertSame([], $this->data());
        $this->delete('/work-histories/delete/1');
        $this->assertResponseOk();
        self::assertTrue($this->table->get(1)->is_deleted);
        $this->get('/work-histories/view/1');
        $this->assertResponseCode(404);
    }

    public function testPayrollReferencesAreActiveAndOptional(): void
    {
        $this->grant('view', 'create', 'edit');
        foreach (['payroll_groups' => 'payroll_group_name', 'payroll_tables' => 'payroll_table_name'] as $table => $name) {
            $this->db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, code TEXT, $name TEXT, is_deleted BOOLEAN)");
            $this->db->insert($table, ['id' => 1, 'code' => 'A', $name => 'Active']);
            $this->db->insert($table, ['id' => 2, 'code' => 'B', $name => 'Deleted', 'is_deleted' => 1]);
        }
        $this->get('/work-histories/get-options');
        $this->assertResponseOk();
        $assignments = ['payroll_group_id' => 1, 'payroll_table_id' => 1];
        $options = $this->data();
        foreach (array_keys($assignments) as $field) {
            self::assertSame([1], array_column($options[$field], 'id'));
            $this->post('/work-histories/add', self::FIRST + [$field => 2]);
            $this->assertResponseCode(422);
        }
        $this->post('/work-histories/add', self::FIRST + $assignments);
        $this->assertResponseOk();
        $this->get('/work-histories/view/1');
        $this->assertResponseOk();
        $record = $this->data();
        foreach ($assignments as $field => $id) {
            self::assertSame($id, $record[$field]);
        }
        $this->put('/work-histories/edit/1', array_fill_keys(array_keys($assignments), null));
        $this->assertResponseOk();
        $saved = $this->table->get(1);
        self::assertNull($saved->payroll_group_id);
        self::assertNull($saved->payroll_table_id);
    }

    public function testTransferAndRollback(): void
    {
        $this->grant('view', 'create', 'edit', 'delete');
        $this->post('/work-histories/add', self::FIRST + ['location_id' => 4]);
        $this->assertResponseOk();
        $next = ['date_effective' => '2026-07-01'];
        $this->post('/work-histories/create-next/1', $next);
        $this->assertResponseCode(409);
        $this->db->insert('work_histories', ['employee_id' => 1, 'date_effective' => '2027-01-01 00:00:00']);
        $this->post('/work-histories/create-next/1', $next + ['close_previous' => 1]);
        $this->assertResponseCode(409);
        self::assertNull($this->table->get(1)->date_expiry);
        $this->post('/work-histories/create-next/1', $next + ['close_previous' => 1, 'date_expiry' => '2026-12-31']);
        $this->assertResponseOk();
        self::assertSame('2026-06-30', $this->table->get(1)->date_expiry->format('Y-m-d'));
        self::assertSame(4, $this->table->get(3)->location_id);
        self::assertNull($this->table->get(3)->code);
        self::assertSame(1, $this->service->getActiveHistory(1, '2026-06-30')->id);
        self::assertSame(3, $this->service->getActiveHistory(1, '2026-07-01')->id);
        self::assertCount(2, $this->service->getEmployeeHistories(1, '2026-06-15', '2026-07-15'));
        $this->put('/work-histories/edit/1', ['date_expiry' => '2026-07-01']);
        $this->assertResponseCode(409);
        $this->delete('/work-histories/delete/3');
        $this->assertResponseOk();
        self::assertNull($this->service->getActiveHistory(1, '2026-07-01'));
        self::assertSame(2, $this->service->getActiveHistory(1, '2027-01-01')->id);
    }

    public function testInvalidInputsAndLegacyRecords(): void
    {
        $this->grant('create', 'edit', 'view');
        foreach (
            [
            ['employee_id' => null], ['employee_id' => 99], ['date_effective' => '2026-02-30'],
            ['date_effective' => null], ['date_expiry' => '2025-12-31'], ['date_quit' => '2025-12-31'],
            ['description' => str_repeat('a', 101)], ['location_id' => 5], ['payroll_group_id' => 1],
            ['direct_supervisor_id' => 1], ['senior_manager_id' => 1], ['employee_code' => 'wrong'],
            ] as $override
        ) {
            $this->post('/work-histories/add', $override + self::FIRST);
            $this->assertResponseCode(422);
        }
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'date_effective' => '2026-01-01 13:00:00', 'location_id' => 5, 'payroll_group_id' => 17,
        ]);
        $this->get('/work-histories/view/1');
        self::assertSame('Cơ sở cũ', $this->data()['location_name']);
        $this->put('/work-histories/edit/1', ['description' => 'Giữ danh mục cũ']);
        $this->assertResponseOk();
        self::assertSame(17, $this->table->get(1)->payroll_group_id);
        self::assertSame('13:00', $this->table->get(1)->date_effective->format('H:i'));
        $this->post('/work-histories/add', self::FIRST);
        $this->assertResponseCode(409);
        $this->db->insert('work_histories', ['employee_id' => 1, 'date_effective' => '2026-01-01 00:00:00']);
        $this->expectException(ApiProblemException::class);
        $this->expectExceptionCode(409);
        $this->service->getActiveHistory(1, '2026-01-01');
    }

    public function testPagingStatusFiltersAndFirstDayOffWork(): void
    {
        $this->grant('view', 'create');
        $this->post('/work-histories/add', self::FIRST + ['date_quit' => '2026-05-03']);
        $this->assertResponseOk();
        self::assertSame(1, $this->service->getActiveHistory(1, '2026-05-02')->id);
        self::assertNull($this->service->getActiveHistory(1, '2026-05-03'));
        $this->get('/work-histories/get-work-histories?at=2026-05-03');
        $this->assertResponseOk();
        self::assertSame([], $this->data());
        $this->db->insert('work_histories', ['employee_id' => 2, 'date_effective' => null]);
        for ($id = 3; $id <= 23; $id++) {
            $this->db->insert('work_histories', [
                'employee_id' => 2,
                'date_effective' => '2099-01-01 00:00:00',
                'code' => sprintf('H%02d', $id),
            ]);
        }
        $this->get('/work-histories/get-work-histories?employee_id=2&status=pending&page=2');
        $this->assertResponseOk();
        self::assertSame([3], array_column($this->data(), 'id'));
        $this->get('/work-histories/get-work-histories?status=pending&sort_by=code&sort_direction=asc');
        $this->assertResponseOk();
        self::assertSame('H03', $this->data()[0]['code']);
        $this->get('/work-histories/get-work-histories?status=unknown');
        self::assertSame([2], array_column($this->data(), 'id'));
        foreach (['employee_id=0', 'at=2026-02-30', 'status=unsupported', 'sort_by=created_by', 'page=0'] as $query) {
            $this->get('/work-histories/get-work-histories?' . $query);
            $this->assertResponseCode(400);
        }
    }

    public function testNextAfterExpiryNeedsOnlyCreateAndResetsResignation(): void
    {
        $this->grant('view', 'create');
        $this->post('/work-histories/add', self::FIRST + [
            'date_quit' => '2026-02-01',
            'date_expiry' => '2026-02-01',
            'other_reason_resign' => 'Thông tin cũ',
            'direct_supervisor_id' => 2,
        ]);
        $this->assertResponseOk();
        $this->db->update('employees', ['code' => 'NEW'], ['id' => 1]);
        $this->post('/work-histories/create-next/1', ['date_effective' => '2026-06-01']);
        $this->assertResponseOk();
        $new = $this->table->get(2);
        self::assertNull($new->date_quit);
        self::assertNull($new->other_reason_resign);
        self::assertSame(2, $new->direct_supervisor_id);
        self::assertSame('NEW', $new->employee_code);
        self::assertSame('E1', $this->table->get(1)->employee_code);
        self::assertNull($this->service->getActiveHistory(1, '2026-04-01'));
        $this->post('/work-histories/create-next/1', ['date_effective' => '2026-06-01']);
        $this->assertResponseCode(409);
    }

    public function testProcessedDataAndReferencesBlockChanges(): void
    {
        $this->grant('delete', 'edit', 'create');
        $this->post('/work-histories/add', self::FIRST);
        $this->assertResponseOk();
        $this->db->insert('contracts', ['work_history_id' => 1]);
        $this->delete('/work-histories/delete/1');
        $this->assertResponseCode(409);
        $this->db->insert('workdays', ['employee_id' => 1, 'work_date' => '2026-01-02']);
        $this->put('/work-histories/edit/1', ['location_id' => 4]);
        $this->assertResponseCode(409);
        $this->db->insert('attendances', ['employee_id' => 2, 'attendance_month' => '2026-06-01']);
        $this->post('/work-histories/add', ['employee_id' => 2, 'date_effective' => '2026-06-30']);
        $this->assertResponseCode(409);
    }

    public function testProfileAndStandaloneScreenUseSameEditor(): void
    {
        $this->grant('employees.view');
        $this->get('/employees/profile/1');
        $this->assertResponseOk();
        $this->assertResponseNotContains('id="workHistoryGrid"');
        $this->grant('view', 'create');
        $this->get('/employees/profile/1');
        $this->assertResponseOk();
        $this->assertResponseContains('id="employee-histories-tab"');
        $this->assertResponseContains('id="workHistoryGrid"');
        $this->assertResponseContains('"employeeId":1');
        $this->assertResponseContains('id="workHistoryForm"');
        $this->assertResponseContains('modules/work-histories.js');
        $this->get('/work-histories');
        $this->assertResponseOk();
        $this->assertResponseContains('id="workHistorySearch"');
        $this->assertResponseContains('data-field="att_grade_type_id"');
        $this->assertResponseContains('id="workHistoryForm"');
        $this->assertResponseContains('data-control="tree-dropdown"');
    }

    public function testIndependentPermissions(): void
    {
        $this->get('/work-histories/get-work-histories');
        $this->assertResponseCode(403);
        $this->get('/employees/lookup?context=work-histories');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/employees/lookup?context=work-histories');
        $this->assertResponseOk();
        $this->post('/work-histories/add', self::FIRST);
        $this->assertResponseCode(403);
        $this->grant('create');
        $this->post('/work-histories/add', self::FIRST);
        $this->assertResponseOk();
        $this->post('/work-histories/create-next/1', ['date_effective' => '2027-01-01', 'close_previous' => 1]);
        $this->assertResponseCode(403);
        $this->put('/work-histories/edit/1', ['description' => 'x']);
        $this->assertResponseCode(403);
        $this->delete('/work-histories/delete/1');
        $this->assertResponseCode(403);
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['user_id' => 9, 'role_id' => 1]);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 1]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 1]);
        $this->get('/work-histories/view/1');
        $this->assertResponseCode(403);
        $this->db->update('roles', ['code' => 'ADMIN'], ['id' => 1]);
        $this->get('/work-histories/view/1');
        $this->assertResponseOk();
    }
}
