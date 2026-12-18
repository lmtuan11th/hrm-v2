<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Enum\LeaveDurationType;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class LeaveOvertimeManagementTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for this isolated fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        foreach ([
            'leave_days' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'employee_id INTEGER',
                'date_start DATETIME',
                'date_end DATETIME',
                'leave_type_id INTEGER',
                'duration_type TEXT',
                'status TEXT',
                'current_approve_by INTEGER',
                'next_approve_by INTEGER',
                'is_feedback BOOLEAN',
                'is_send_mail BOOLEAN',
                'feedback_comment TEXT',
                'reject_comment TEXT',
                'date_inform DATETIME',
                'is_document_ins BOOLEAN',
                'is_pregnant BOOLEAN',
                'description TEXT',
                'created_by INTEGER',
                'modified_by INTEGER',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN NOT NULL DEFAULT 0',
            ]),
            'overtimes' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'employee_id INTEGER',
                'duration_type TEXT',
                'shift_id INTEGER',
                'work_date DATETIME',
                'in_time DATETIME',
                'out_time DATETIME',
                'register_hours1 DECIMAL(10, 2)',
                'overtime_type_id1 INTEGER',
                'register_hours2 DECIMAL(10, 2)',
                'overtime_type_id2 INTEGER',
                'register_hours3 DECIMAL(10, 2)',
                'overtime_type_id3 INTEGER',
                'register_hours4 DECIMAL(10, 2)',
                'overtime_type_id4 INTEGER',
                'approved_hours DECIMAL(10, 2)',
                'reason_ot TEXT',
                'status TEXT',
                'current_approve_by INTEGER',
                'next_approve_by INTEGER',
                'is_feedback BOOLEAN',
                'is_send_mail BOOLEAN',
                'feedback_comment TEXT',
                'reject_comment TEXT',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN NOT NULL DEFAULT 0',
            ]),
            'overtime_types' => 'id INTEGER PRIMARY KEY, code TEXT, overtime_type_name TEXT, is_deleted BOOLEAN',
            'shifts' => 'id INTEGER PRIMARY KEY, code TEXT, shift_name TEXT, is_deleted BOOLEAN',
            'leave_types' => 'id INTEGER PRIMARY KEY, code TEXT, name TEXT, is_deleted BOOLEAN',
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $table => $columns) {
            $this->db->execute("CREATE TABLE $table ($columns)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', ['id' => 4, 'code' => 'NV04', 'employee_name' => 'Nhân viên mẫu', 'is_deleted' => 0]);
        $this->db->insert('employees', ['id' => 5, 'code' => 'NV05', 'employee_name' => 'Người duyệt lưu trữ', 'is_deleted' => 1]);
        $this->db->insert('leave_types', ['id' => 7, 'code' => 'P', 'name' => 'Loại nghỉ mẫu', 'is_deleted' => 0]);
        $this->db->insert('leave_types', ['id' => 8, 'code' => 'P2', 'name' => 'Loại nghỉ cũ', 'is_deleted' => 1]);
        $this->db->insert('shifts', ['id' => 11, 'code' => 'S11', 'shift_name' => 'Ca mẫu', 'is_deleted' => 0]);
        $this->db->insert('shifts', ['id' => 12, 'code' => 'S12', 'shift_name' => 'Ca lưu trữ', 'is_deleted' => 1]);
        $this->db->insert('shifts', ['id' => 13, 'code' => 'S13', 'shift_name' => 'Ca cờ NULL']);
        $this->db->insert('overtime_types', ['id' => 20, 'code' => 'TYPE', 'overtime_type_name' => 'Loại mẫu', 'is_deleted' => 0]);
        $this->db->insert('overtime_types', ['id' => 21, 'code' => 'OLD', 'overtime_type_name' => 'Loại cũ', 'is_deleted' => 1]);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['LeaveDays', 'LeaveTypes', 'Overtimes', 'Shifts', 'OvertimeTypes', 'Employees', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(LeaveOvertimeTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testRoutesAndPermissionsForEachConsumer(): void
    {
        foreach (['/leave-days' => 'leave_days', '/overtimes' => 'overtimes'] as $url => $permission) {
            $lookup = '/employees/lookup?context=' . substr($url, 1) . '&keyword=NV';
            foreach (['', '/get-list', '/get-options', '/view/1'] as $action) {
                $this->get($url . $action);
                $this->assertResponseCode(403);
            }
            $this->get($lookup);
            $this->assertResponseCode(403);
            $this->grant($permission, 'view');
            $this->get($url);
            $this->assertResponseOk();
            $this->assertResponseNotContains('data-crud-action="add"');
            $this->get($lookup);
            $this->assertResponseOk();
            self::assertSame([4], array_column($this->body()['data'], 'id'));
            $this->post($url . '/add', []);
            $this->assertResponseCode(403);
            $this->put($url . '/edit/1', ['status' => 'Approved']);
            $this->assertResponseCode(403);
            $this->delete($url . '/delete/1');
            $this->assertResponseCode(403);
            $this->get($url . '/edit/1');
            $this->assertResponseCode(405);
        }
    }

    public function testLeaveDurationAndStartDateFilter(): void
    {
        $this->grant('leave_days', 'view', 'create', 'edit', 'delete');
        $form = [
            'employee_id' => 4, 'leave_type_id' => 7, 'code' => 'P-01', 'status' => 'Approved',
            'current_approve_by' => 5, 'date_start' => '2025-01-03 19:20:21', 'date_end' => '2025-01-06 00:00:00',
            'duration_type' => 'Full', 'date_inform' => null,
        ];
        foreach ([
            'employee_id' => 99, 'leave_type_id' => 8, 'next_approve_by' => 50, 'date_start' => '2025-02-30 00:00:00',
            'date_end' => '2025-01-03 19:20:20', 'is_pregnant' => 'fake',
        ] as $field => $invalid) {
            $this->post('/leave-days/add', array_replace($form, [$field => $invalid]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        $this->post('/leave-days/add', $form + ['id' => 99, 'created_by' => 88, 'modified_by' => 88, 'is_deleted' => 1]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->get('/leave-days/get-options');
        $this->assertResponseOk();
        self::assertSame([7], array_column($this->body()['data']['leave_types'], 'id'));
        $this->get('/leave-days/get-list?date_from=2025-01-04&date_to=2025-01-06');
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']);
        $this->get('/leave-days/get-list?date_from=2025-01-03&date_to=2025-01-03&status=App');
        $this->assertResponseOk();
        self::assertSame([$id], array_column($this->body()['data'], 'id'));
        self::assertSame('Người duyệt lưu trữ', $this->body()['data'][0]['current_approver_name']);
        $this->get('/leave-days/get-list?date_from=2025-01-32');
        $this->assertResponseCode(422);
        foreach (['FirstHalfShift', 'LastHalfShift', 'MiddleShift'] as $duration) {
            $this->post('/leave-days/add', array_replace($form, ['duration_type' => $duration]));
            $this->assertResponseOk();
        }
        self::assertSame(19, $this->row('leave_days', $id)['created_by']);
        self::assertNull($this->row('leave_days', $id)['modified_by']);
        $this->put('/leave-days/edit/' . $id, ['description' => 'Đổi ghi chú', 'date_inform' => '2024-12-31 23:00:01']);
        $this->assertResponseOk();
        $this->get('/leave-days/view/' . $id);
        $data = $this->body()['data'];
        self::assertSame($form['date_start'], $data['date_start']);
        self::assertSame($form['date_end'], $data['date_end']);
        self::assertSame('Approved', $data['status']);
        self::assertSame('2024-12-31 23:00:01', $data['date_inform']);
        self::assertArrayNotHasKey('created_by', $data);
        $this->delete('/leave-days/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('leave_days', $id)['is_deleted']);
        self::assertSame(19, $this->row('leave_days', $id)['modified_by']);
        $this->get('/leave-days/view/' . $id);
        $this->assertResponseCode(404);
    }

    public function testLeaveDurationOptionsAndLabels(): void
    {
        $this->grant('leave_days', 'view', 'create', 'edit');
        $expected = [
            'Full' => 'Nghỉ cả ngày',
            'FirstHalfShift' => 'Nghỉ nửa ca đầu',
            'LastHalfShift' => 'Nghỉ nửa ca cuối',
            'MiddleShift' => 'Nghỉ theo khoảng thời gian trong ca',
        ];
        self::assertSame(array_keys($expected), LeaveDurationType::values());
        self::assertSame($expected, array_column(LeaveDurationType::options(), 'name', 'id'));
        $this->get('/leave-days');
        $this->assertResponseOk();
        $this->assertResponseContains('data-field="duration_type" data-control="jqx-dropdown" data-att-option="enum"');
        $this->assertResponseContains('data-placeholder="Chọn hình thức nghỉ"');
        $this->assertResponseContains('data-choices="' . h(json_encode($expected, JSON_THROW_ON_ERROR)) . '"');
        $this->assertResponseNotContains('LeaveDay-duration_type-suggestions');
        $this->assertResponseContains('LeaveDay-status-suggestions');
        foreach ($expected as $value => $label) {
            $this->post('/leave-days/add', [
                'employee_id' => 4,
                'leave_type_id' => 7,
                'date_start' => '2025-01-03 09:00:00',
                'date_end' => '2025-01-03 11:00:00',
                'duration_type' => $value,
            ]);
            $this->assertResponseOk();
            $id = $this->body()['data']['id'];
            self::assertSame($value, $this->row('leave_days', $id)['duration_type']);
            $this->get('/leave-days/view/' . $id);
            $this->assertResponseOk();
            self::assertSame($value, $this->body()['data']['duration_type']);
            self::assertSame($label, $this->body()['data']['stored_labels']['duration_type']);
        }
        $this->get('/leave-days/get-list');
        $this->assertResponseOk();
        $rows = array_column($this->body()['data'], 'duration_type_label', 'duration_type');
        self::assertSame($expected, array_reverse($rows, true));
    }

    public function testLeaveDurationNullableAndHistoricalValues(): void
    {
        $this->grant('leave_days', 'view', 'create', 'edit');
        $form = [
            'employee_id' => 4,
            'leave_type_id' => 7,
            'date_start' => '2025-01-03 09:00:00',
            'date_end' => '2025-01-03 11:00:00',
        ];
        foreach (['1', 'full', 'Nghỉ cả ngày', ['Full'], 'Other'] as $invalid) {
            $this->post('/leave-days/add', $form + ['duration_type' => $invalid]);
            $this->assertResponseCode(422);
            self::assertArrayHasKey('duration_type', $this->body()['errors']);
        }
        $this->post('/leave-days/add', $form);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        self::assertNull($this->row('leave_days', $id)['duration_type']);
        $this->db->update('leave_days', ['duration_type' => '1'], ['id' => $id]);
        $this->get('/leave-days/view/' . $id);
        $this->assertResponseOk();
        self::assertSame('1', $this->body()['data']['duration_type']);
        self::assertSame('Mã cũ · 1', $this->body()['data']['stored_labels']['duration_type']);
        $this->put('/leave-days/edit/' . $id, ['description' => 'Giữ mã cũ']);
        $this->assertResponseOk();
        self::assertSame('1', $this->row('leave_days', $id)['duration_type']);
        $this->put('/leave-days/edit/' . $id, ['duration_type' => 'Invalid']);
        $this->assertResponseCode(422);
        self::assertSame('Hình thức nghỉ không hợp lệ.', $this->body()['message']);
        self::assertSame('1', $this->row('leave_days', $id)['duration_type']);
        foreach (['LastHalfShift', '', 'FirstHalfShift', null] as $duration) {
            $this->put('/leave-days/edit/' . $id, ['duration_type' => $duration]);
            $this->assertResponseOk();
            self::assertSame($duration ?: null, $this->row('leave_days', $id)['duration_type']);
        }
    }

    public function testOvertimePrecisionTimestampsAndFourReferences(): void
    {
        $this->grant('overtimes', 'view', 'create', 'edit', 'delete');
        $form = [
            'employee_id' => 4, 'shift_id' => 11, 'code' => 'OT-01', 'status' => '0',
            'work_date' => '2025-01-31 12:34:56', 'in_time' => '2025-01-31 23:00:00', 'out_time' => '2025-02-01 00:00:00',
            'register_hours1' => '0.00', 'overtime_type_id1' => 20, 'register_hours2' => '1.23', 'overtime_type_id2' => 20,
            'register_hours3' => '0.25', 'overtime_type_id3' => 20, 'register_hours4' => '0.01', 'overtime_type_id4' => 20,
            'approved_hours' => '1.19',
        ];
        foreach ([
            ['employee_id' => 99], ['shift_id' => 12], ['shift_id' => 13], ['overtime_type_id2' => 21], ['next_approve_by' => 99],
            ['out_time' => '2025-01-31 00:00:00'], ['out_time' => null], ['register_hours2' => '1.001'],
            ['approved_hours' => '-0.25'], ['overtime_type_id4' => null],
        ] as $invalid) {
            $this->post('/overtimes/add', array_replace($form, $invalid));
            $this->assertResponseCode(422);
        }
        $this->post('/overtimes/add', $form + ['created_by' => 'spoof', 'modified_by' => 'spoof', 'is_deleted' => 1]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $stored = $this->row('overtimes', $id);
        self::assertSame('19', $stored['created_by']);
        self::assertNull($stored['modified_by']);
        self::assertSame('1.23', (string)$stored['register_hours2']);
        self::assertSame('0.01', (string)$stored['register_hours4']);
        self::assertSame('1.19', (string)$stored['approved_hours']);
        $this->get('/overtimes/get-options');
        $this->assertResponseOk();
        self::assertSame([11], array_column($this->body()['data']['shifts'], 'id'));
        self::assertSame([20], array_column($this->body()['data']['overtime_types'], 'id'));
        self::assertContains(21, array_column($this->body()['data']['filter_overtime_types'], 'id'));
        self::assertContains('Loại cũ (đã xóa)', array_column($this->body()['data']['filter_overtime_types'], 'name'));
        $this->get('/overtimes/get-list?date_from=2025-01-31&date_to=2025-01-31&overtime_type_id=20&status=0');
        $this->assertResponseOk();
        self::assertSame([$id], array_column($this->body()['data'], 'id'));
        $this->put('/overtimes/edit/' . $id, ['in_time' => $form['out_time']]);
        $this->assertResponseOk();
        $this->put('/overtimes/edit/' . $id, ['in_time' => null, 'out_time' => null]);
        $this->assertResponseOk();
        $this->get('/overtimes/view/' . $id);
        $data = $this->body()['data'];
        self::assertSame($form['work_date'], $data['work_date']);
        self::assertNull($data['in_time']);
        self::assertNull($data['out_time']);
        self::assertSame('Loại mẫu', $data['stored_labels']['overtime_type_id4']);
        $this->post('/overtimes/add', ['employee_id' => 4, 'work_date' => '2025-02-01 00:00:00', 'approved_hours' => '0.00']);
        $this->assertResponseOk();
        $withoutShift = $this->row('overtimes', $this->body()['data']['id']);
        self::assertNull($withoutShift['shift_id']);
        self::assertSame(0.0, (float)$withoutShift['approved_hours']);
        $this->delete('/overtimes/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('overtimes', $id)['is_deleted']);
    }

    public function testHistoricalValuesSurvivePartialPut(): void
    {
        $this->grant('leave_days', 'view', 'edit');
        $this->grant('overtimes', 'view', 'edit');
        $this->db->insert('leave_days', [
            'id' => 8, 'employee_id' => 5, 'leave_type_id' => 8, 'status' => 'Unknown',
            'current_approve_by' => 5, 'created_by' => 10,
        ]);
        $this->db->insert('overtimes', [
            'id' => 8, 'employee_id' => 5, 'shift_id' => 12, 'status' => 'Unknown',
            'overtime_type_id4' => 21, 'register_hours4' => '1.25', 'created_by' => 'LegacyActor',
        ]);
        $this->get('/overtimes/get-list?overtime_type_id=21');
        $this->assertResponseOk();
        self::assertSame([8], array_column($this->body()['data'], 'id'));
        foreach (['leave_days' => 'leave-days', 'overtimes' => 'overtimes'] as $table => $path) {
            $before = $this->row($table, 8);
            $this->put('/' . $path . '/edit/8', ['description' => 'Mới', 'created_by' => 'spoof', 'status' => 'Unknown']);
            $this->assertResponseOk();
            $stored = $this->row($table, 8);
            foreach (array_diff(array_keys($before), ['description', 'modified', 'modified_by']) as $field) {
                self::assertSame($before[$field], $stored[$field]);
            }
            $this->get('/' . $path . '/view/8');
            $this->assertResponseOk();
            $labels = $this->body()['data']['stored_labels'];
            self::assertContains($table === 'leave_days' ? 'Loại nghỉ cũ' : 'Ca lưu trữ', $labels);
        }
    }

    private function grant(string $module, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = $module . '.' . $action;
            $this->db->insert('permissions', ['code' => $code]);
            $permission = $this->db->selectQuery()->from('permissions')->select(['id'])
                ->where(['code' => $code])->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $permission['id'], 'is_allowed' => 1]);
        }
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function row(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')
            ->where(['id' => $id])->execute()->fetch('assoc');
    }
}

final class LeaveOvertimeTestApplication extends Application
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
