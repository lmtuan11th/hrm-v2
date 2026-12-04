<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Table\OrgRostersTable;
use App\Model\Table\RostersTable;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class RosterManagementTest extends TestCase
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
        $audit = 'created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, is_deleted BOOLEAN';
        $roster = implode(', ', array_map(static fn(string $field): string => $field . ' INTEGER', RostersTable::SHIFT_FIELDS));
        $orgRoster = implode(', ', array_map(static fn(string $field): string => $field . ' INTEGER', OrgRostersTable::SHIFT_FIELDS));
        foreach ([
            'rosters' => 'id INTEGER PRIMARY KEY, code TEXT, employee_id INTEGER, date_start DATETIME, date_end DATETIME, '
                . "roster_type TEXT, status TEXT, description TEXT, $roster, $audit",
            'org_rosters' => 'id INTEGER PRIMARY KEY, code TEXT, org_structure_id INTEGER, date_effective DATETIME, '
                . "status TEXT, description TEXT, $orgRoster, $audit",
            'shifts' => 'id INTEGER PRIMARY KEY, code TEXT, shift_name TEXT, is_deleted BOOLEAN',
            'att_grade_types' => 'id INTEGER PRIMARY KEY, is_deleted BOOLEAN, '
                . 'shift_monday_id INTEGER, shift_tuesday_id INTEGER, shift_wednesday_id INTEGER, shift_thursday_id INTEGER, '
                . 'shift_friday_id INTEGER, shift_saturday_id INTEGER, shift_sunday_id INTEGER',
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'org_structures' => 'id INTEGER PRIMARY KEY, parent_id INTEGER, code TEXT, org_structure_name TEXT, '
                . 'order_number INTEGER, date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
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
        $this->db->insert('employees', ['id' => 4, 'code' => 'NV04', 'employee_name' => 'Nhân viên mẫu']);
        $this->db->insert('employees', ['id' => 5, 'code' => 'NV05', 'employee_name' => 'Nhân viên lưu trữ', 'is_deleted' => 1]);
        foreach ([11 => 'Ca ngày', 12 => 'Ca qua đêm', 13 => 'Ca lưu trữ'] as $id => $label) {
            $this->db->insert('shifts', ['id' => $id, 'code' => 'S' . $id, 'shift_name' => $label, 'is_deleted' => $id === 13 ? 1 : null]);
        }
        foreach ([21 => ['Đơn vị cha', null, null], 22 => ['Đơn vị con', 21, 0], 23 => ['Đơn vị lưu trữ', 21, 1]] as $id => [$label, $parent, $deleted]) {
            $this->db->insert('org_structures', [
                'id' => $id, 'org_structure_name' => $label, 'parent_id' => $parent, 'order_number' => $id, 'is_deleted' => $deleted,
            ]);
        }
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['Rosters', 'OrgRosters', 'Employees', 'OrgStructures', 'Shifts', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(RosterManagementTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testPermissionsForPagesActionsAndLookups(): void
    {
        $this->get('/employees/lookup?context=rosters&keyword=NV04');
        $this->assertResponseCode(403);
        foreach (['/rosters' => 'rosters', '/org-rosters' => 'org_rosters'] as $url => $prefix) {
            foreach (['', '/get-list', '/get-options', '/view/1'] as $action) {
                $this->get($url . $action);
                $this->assertResponseCode(403);
            }
            $this->grant($prefix, 'view');
            $this->get($url);
            $this->assertResponseOk();
            $this->assertResponseNotContains('data-crud-action="add"');
            $this->get($url . '/get-options');
            $this->assertResponseOk();
            self::assertSame([11, 12], array_column($this->body()['data']['shifts'], 'id'));
            $this->post($url . '/add', []);
            $this->assertResponseCode(403);
            $this->put($url . '/edit/1', ['code' => 'NEW']);
            $this->assertResponseCode(403);
            $this->delete($url . '/delete/1');
            $this->assertResponseCode(403);
            $this->get($url . '/edit/1');
            $this->assertResponseCode(405);
            $this->get($url . '/view/4294967296');
            $this->assertResponseCode(400);
        }
        $this->get('/employees/lookup?context=rosters&keyword=NV');
        $this->assertResponseOk();
        self::assertSame([4], array_column($this->body()['data'], 'id'));
    }

    public function testPersonalRosterRulesAndOverlap(): void
    {
        $this->grant('rosters', 'view', 'create', 'edit', 'delete');
        $input = [
            'employee_id' => 4, 'code' => 'DAILY', 'roster_type' => 'Daily', 'status' => '0',
            'date_start' => '2025-01-01 00:00:13', 'date_end' => '2025-01-31 23:58:37',
            'mon_shift_id' => 11, 'fri_shift_id' => 12, 'sun_shift_id' => null,
        ];
        $this->post('/rosters/add', ['code' => 'EMPTY']);
        $this->assertResponseCode(422);
        foreach (['employee_id', 'roster_type', 'date_start', 'date_end'] as $required) {
            self::assertArrayHasKey($required, $this->body()['errors']);
        }
        foreach ([
            'roster_type' => 'Fake', 'employee_id' => 5, 'mon_shift_id' => 0, 'fri_shift_id' => 13,
            'sat_shift_id' => 99, 'date_start' => '2025-02-31 00:00:00', 'date_end' => '2025-01-01 00:00:12',
        ] as $field => $bad) {
            $this->post('/rosters/add', array_replace($input, [$field => $bad]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        $this->post('/rosters/add', $input + ['id' => 999, 'is_deleted' => 1, 'created_by' => 'fake', 'created' => null]);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $row = $this->row('rosters', $id);
        self::assertNotSame(999, $id);
        self::assertSame('19', $row['created_by']);
        self::assertSame('19', $row['modified_by']);
        self::assertNotNull($row['created']);
        self::assertSame('0', $row['status']);
        self::assertSame(0, (int)$row['is_deleted']);

        $this->post('/rosters/add', $input);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->body()['error_code']);
        $this->post('/rosters/add', array_replace($input, ['code' => null]));
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_end', $this->body()['errors']);
        $this->post('/rosters/add', array_replace($input, ['code' => null, 'roster_type' => 'Off', 'mon_shift_id' => null]));
        $this->assertResponseOk();
        $this->post('/rosters/add', array_replace($input, ['code' => 'OVERLAP', 'date_end' => $input['date_start']]));
        $this->assertResponseOk();
        $this->get('/rosters/get-list?employee_id=4&roster_type=Daily&keyword=DAIL');
        $this->assertResponseOk();
        self::assertSame([$id], array_column($this->body()['data'], 'id'));
        self::assertSame('Nhân viên mẫu', $this->body()['data'][0]['employee_name']);
        $this->put('/rosters/edit/' . $id, ['fri_shift_id' => null, 'description' => 'Đổi một ô ca']);
        $this->assertResponseOk();
        $this->get('/rosters/view/' . $id);
        $data = $this->body()['data'];
        self::assertSame($input['date_start'], $data['date_start']);
        self::assertSame($input['date_end'], $data['date_end']);
        self::assertSame(11, $data['mon_shift_id']);
        self::assertNull($data['fri_shift_id']);
        self::assertNull($data['sun_shift_id']);
        self::assertArrayNotHasKey('modified_by', $data);

        $this->delete('/rosters/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('rosters', $id)['is_deleted']);
        $this->get('/rosters/view/' . $id);
        $this->assertResponseCode(404);
        $this->post('/rosters/add', $input);
        $this->assertResponseOk();
    }

    public function testStoredPersonalReferencesAndOpenEnd(): void
    {
        $this->grant('rosters', 'view', 'edit');
        $this->db->insert('rosters', [
            'id' => 61, 'employee_id' => 5, 'date_start' => '2025-01-01 08:04:03',
            'date_end' => null, 'roster_type' => 'Switch', 'status' => '0', 'mon_shift_id' => 0, 'tue_shift_id' => 13,
            'created_by' => 'legacy-name',
        ]);
        $this->get('/rosters/view/61');
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame('Nhân viên lưu trữ', $data['employee_name']);
        self::assertNull($data['date_end']);
        self::assertSame(0, $data['mon_shift_id']);
        self::assertSame('Ca lưu trữ', $data['stored_labels']['tue_shift_id']);
        $this->put('/rosters/edit/61', ['description' => 'Ghi chú mới']);
        $this->assertResponseOk();
        $row = $this->row('rosters', 61);
        self::assertSame('legacy-name', $row['created_by']);
        self::assertNull($row['is_deleted']);
        self::assertNull($row['date_end']);
        self::assertSame(0, (int)$row['mon_shift_id']);
        self::assertSame(13, (int)$row['tue_shift_id']);
        $this->put('/rosters/edit/61', ['is_deleted' => 1, 'created_by' => 'spoof']);
        $this->assertResponseCode(400);
    }

    public function testOrganizationRosterSingleScopeAndIndependentWeekSlots(): void
    {
        $this->grant('org_rosters', 'view', 'create', 'edit', 'delete');
        $this->grant('shifts', 'delete');
        $this->get('/org-rosters/get-options');
        $this->assertResponseOk();
        $tree = $this->body()['data']['org_structures'];
        self::assertSame([21, 22], array_column($tree, 'id'));
        self::assertSame([null, 21], array_column($tree, 'parent_id'));
        $input = ['org_structure_id' => 21, 'date_effective' => '2025-01-01 12:34:56', 'code' => 'PARENT'];
        foreach (OrgRostersTable::SHIFT_FIELDS as $index => $field) {
            $input[$field] = $index < 7 ? 11 : 12;
        }
        $this->post('/org-rosters/add', []);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('org_structure_id', $this->body()['errors']);
        self::assertArrayHasKey('date_effective', $this->body()['errors']);
        foreach ([
            'org_structure_id' => [21, 22], 'date_effective' => '2025-01-01',
            'sun_shift_id2' => 99, 'mon_shift_id1' => 13,
        ] as $field => $bad) {
            $this->post('/org-rosters/add', array_replace($input, [$field => $bad]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        foreach ([23, 24] as $invalidOrg) {
            $this->post('/org-rosters/add', array_replace($input, ['org_structure_id' => $invalidOrg]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey('org_structure_id', $this->body()['errors']);
        }

        $this->post('/org-rosters/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->get('/org-rosters/view/' . $id);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame('2025-01-01 12:34:56', $data['date_effective']);
        foreach (OrgRostersTable::SHIFT_FIELDS as $field) {
            self::assertSame($input[$field], $data[$field]);
        }
        $this->post('/org-rosters/add', array_replace($input, ['code' => 'DIFFERENT']));
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_effective', $this->body()['errors']);
        $this->post('/org-rosters/add', array_replace($input, ['code' => 'CHILD', 'org_structure_id' => 22]));
        $this->assertResponseOk();
        $child = $this->body()['data']['id'];
        $this->get('/org-rosters/get-list?org_structure_id=21');
        $this->assertResponseOk();
        self::assertSame([$id], array_column($this->body()['data'], 'id'));
        $this->get('/org-rosters/get-list?org_structure_id=22&keyword=CHILD');
        $this->assertResponseOk();
        self::assertSame([$child], array_column($this->body()['data'], 'id'));
        $this->get('/org-rosters/get-list?org_structure_id[]=21&org_structure_id[]=22');
        $this->assertResponseCode(400);
        $this->delete('/shifts/delete/12');
        $this->assertResponseCode(409);
        $this->put('/org-rosters/edit/' . $id, ['sun_shift_id2' => null, 'date_effective' => '2025-01-01 12:34:55']);
        $this->assertResponseOk();
        $parent = $this->row('org_rosters', $id);
        self::assertSame(12, (int)$parent['fri_shift_id2']);
        self::assertNull($parent['sun_shift_id2']);
        self::assertSame('2025-01-01 12:34:55', $parent['date_effective']);
        self::assertSame(12, (int)$this->row('org_rosters', $child)['sun_shift_id2']);
        $this->delete('/org-rosters/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('org_rosters', $id)['is_deleted']);
        $this->get('/org-rosters/view/' . $id);
        $this->assertResponseCode(404);
    }

    public function testStoredOrganizationAndInvalidEditsLeaveRowIntact(): void
    {
        $this->grant('org_rosters', 'view', 'edit');
        $this->db->insert('org_rosters', [
            'id' => 51, 'org_structure_id' => 23, 'code' => 'OLD',
            'date_effective' => '2025-01-01 13:44:02', 'mon_shift_id1' => 13, 'mon_shift_id2' => 0,
        ]);
        $this->get('/org-rosters/view/51');
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame(23, $data['org_structure_id']);
        self::assertSame('Đơn vị lưu trữ', $data['org_structure_name']);
        self::assertSame('Ca lưu trữ', $data['stored_labels']['mon_shift_id1']);
        self::assertSame(0, $data['mon_shift_id2']);
        $before = $this->row('org_rosters', 51);
        $this->put('/org-rosters/edit/51', ['code' => 'FAILED', 'mon_shift_id2' => 77]);
        $this->assertResponseCode(422);
        self::assertSame($before, $this->row('org_rosters', 51));
        $this->put('/org-rosters/edit/51', ['status' => '0']);
        $this->assertResponseOk();
        $after = $this->row('org_rosters', 51);
        self::assertSame('0', $after['status']);
        foreach (['org_structure_id', 'mon_shift_id1', 'mon_shift_id2', 'date_effective'] as $field) {
            self::assertSame($before[$field], $after[$field]);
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

    private function grant(string $module, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = $module . '.' . $action;
            $this->db->insert('permissions', ['code' => $code]);
            $row = $this->db->selectQuery()->from('permissions')->select('id')->where(['code' => $code])->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $row['id'], 'is_allowed' => 1]);
        }
    }
}

final class RosterManagementTestApplication extends Application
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
