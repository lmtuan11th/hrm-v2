<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Table\OrgStructuresTable;
use App\Service\OrgStructureHierarchyService;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class OrgStructuresTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private OrgStructuresTable $organizations;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated in-memory fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $this->db->execute(
            'CREATE TABLE org_structures (id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER, code TEXT, '
            . 'order_number INTEGER, org_structure_level TEXT, org_structure_name TEXT, org_structure_name_en TEXT, '
            . 'manager_id INTEGER, senior_manager_id INTEGER, region_id INTEGER, province_id INTEGER, '
            . 'district_id INTEGER, ward_id INTEGER, address TEXT, description TEXT, headcount_plan DECIMAL(12,2), '
            . 'company_id INTEGER, date_start DATETIME, date_end DATETIME, location_id INTEGER, '
            . 'created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, is_deleted BOOLEAN DEFAULT 0)',
        );
        foreach ([
            'employees' => 'org_structure_id INTEGER, employee_name TEXT',
            'work_histories' => 'org_structure_id INTEGER',
            'org_rosters' => 'org_structure_id INTEGER',
            'companies' => 'company_name TEXT, account_no TEXT',
            'locations' => 'location_name TEXT',
            'regions' => 'region_name TEXT',
            'provinces' => 'country_id INTEGER, name TEXT',
            'districts' => 'province_id INTEGER, name TEXT',
            'wards' => 'district_id INTEGER, name TEXT',
        ] as $name => $fields) {
            $this->db->execute("CREATE TABLE $name (id INTEGER PRIMARY KEY, code TEXT, is_deleted BOOLEAN, $fields)");
        }
        $this->db->execute('CREATE TABLE users (id INTEGER PRIMARY KEY, is_active BOOLEAN)');
        $this->db->execute('CREATE TABLE roles (id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN)');
        $this->db->execute('CREATE TABLE user_roles (user_id INTEGER, role_id INTEGER)');
        $this->db->execute('CREATE TABLE permissions (id INTEGER PRIMARY KEY, code TEXT)');
        $this->db->execute('CREATE TABLE user_permissions (user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN)');
        $this->db->execute('CREATE TABLE role_permissions (role_id INTEGER, permission_id INTEGER)');
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['OrgStructures', 'Regions', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->organizations = $tables->get('OrgStructures');
        $this->configApplication(OrganizationTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testTreeKeepsRootsAndAncestorContextAndLimitsScope(): void
    {
        $this->seedNodes();
        $hierarchy = new OrgStructureHierarchyService($this->organizations);
        $tree = array_column($hierarchy->getTree(), 'parent_id', 'id');
        self::assertSame([
            2 => 1, 1 => null, 3 => 2, 4 => null, 5 => null, 6 => null, 8 => null, 9 => null, 10 => null,
        ], $tree);
        self::assertSame([2, 1, 3], array_column($hierarchy->getTree('C03'), 'id'));
        self::assertSame([], $hierarchy->getTree('missing'));
        self::assertSame([2, 1, 3], array_column($hierarchy->getTree(allowedIds: [1, 2, 3]), 'id'));
        self::assertSame([], $hierarchy->getTreeOptions([]));

        self::assertEqualsCanonicalizing([1, 2, 3], $hierarchy->getSelfAndDescendantIds(1));
        self::assertEqualsCanonicalizing([8, 9], $hierarchy->getSelfAndDescendantIds(8));
        self::assertSame([3], $hierarchy->getSelfAndDescendantIds(3));
        self::assertSame([], $hierarchy->getSelfAndDescendantIds(7));
        self::assertSame([], $hierarchy->getSelfAndDescendantIds(1000));
        self::assertSame([1], $hierarchy->getSelfAndDescendantIds(1, [1, 3]));
        self::assertEqualsCanonicalizing([1, 2, 3, 4], $hierarchy->getSelfAndDescendantIdsForMany([1, 2, 1, 4]));
        self::assertFalse($hierarchy->canAssignParent(3, 1));
        self::assertFalse($hierarchy->canAssignParent(8, null));
        self::assertFalse($hierarchy->canAssignParent(10, null));
        self::assertFalse($hierarchy->canAssignParent(7, null));
        self::assertFalse($hierarchy->canAssignParent(99, null));
        self::assertTrue($hierarchy->canAssignParent(4, 1));
    }

    public function testHttpPermissionsAndLookupProjection(): void
    {
        $this->seedNodes();
        $this->seedLookups();
        foreach (['/org-structures/get-tree', '/org-structures/get-options', '/org-structures/view/1'] as $path) {
            $this->get($path);
            $this->assertResponseCode(403);
        }
        $this->grant('view');
        $this->get('/org-structures');
        $this->assertResponseOk();
        $this->assertResponseContains('id="gridOrgStructures"');
        $this->assertResponseNotContains('data-crud-action="add"');

        $this->get('/org-structures/get-tree?keyword=0');
        $this->assertResponseOk();
        self::assertContains(3, array_column($this->data(), 'id'));
        $this->get('/org-structures/get-options');
        $this->assertResponseOk();
        self::assertSame(
            ['id' => 4, 'name' => 'Công ty', 'code' => '004', 'parent_id' => null],
            $this->data()['companies'][0],
        );
        $this->get('/org-structures/get-options?type=org_structures');
        $this->assertResponseOk();
        self::assertSame(['id', 'name', 'code', 'parent_id', 'order_number'], array_keys($this->data()[0]));
        $this->get('/org-structures/get-options?type=districts&parent_id=1');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->data(), 'id'));
        $this->get('/org-structures/get-options?type=districts&parent_id=0');
        $this->assertResponseCode(400);
        $this->get('/org-structures/get-options?type=employees');
        $this->assertResponseCode(400);
        $this->get('/org-structures/view/6');
        $this->assertResponseOk();
        self::assertSame('Đơn vị 7', $this->data()['parent_name']);
        self::assertArrayNotHasKey('created_by', $this->data());
        $this->get('/org-structures/view/4294967296');
        $this->assertResponseCode(400);

        $this->post('/org-structures/add', ['code' => 'P']);
        $this->assertResponseCode(403);
        $this->put('/org-structures/edit/1', ['code' => 'NEW']);
        $this->assertResponseCode(403);
        $this->delete('/org-structures/delete/1');
        $this->assertResponseCode(403);
    }

    public function testCrudPreservesAuditHierarchyAndReferences(): void
    {
        $this->seedNodes();
        $this->seedLookups();
        foreach (['view', 'create', 'edit', 'delete'] as $permission) {
            $this->grant($permission);
        }
        $this->post('/org-structures/add', [
            'id' => 99, 'code' => ' ROOT ', 'org_structure_name' => 'Gốc mới', 'parent_id' => '0',
            'company_id' => 4, 'headcount_plan' => '99.01',
            'created_by' => 'forged', 'modified_by' => 'forged', 'is_deleted' => 1,
        ]);
        $this->assertResponseOk();
        $root = $this->data()['id'];
        $row = $this->organizations->get($root);
        self::assertSame('ROOT', $row->code);
        self::assertSame('19', $row->created_by);
        self::assertSame('19', $row->modified_by);
        self::assertNull($row->parent_id);
        self::assertFalse($row->is_deleted);
        self::assertNotNull($row->created);
        self::assertSame(4, $row->company_id);
        self::assertSame('99.01', $row->headcount_plan);

        $this->post('/org-structures/add', ['code' => 'ROOT', 'org_structure_name' => 'Trùng']);
        $this->assertResponseCode(409);
        $this->post('/org-structures/add', ['code' => 'C07', 'org_structure_name' => 'Mã của dòng đã xóa']);
        $this->assertResponseOk();
        $this->post('/org-structures/add', [
            'code' => 'CHILD', 'org_structure_name' => 'Đơn vị con', 'parent_id' => $root,
            'province_id' => 1, 'district_id' => 2, 'ward_id' => 3,
            'date_start' => '2026-12-01 11:22:33', 'date_end' => '2026-12-01 11:22:33',
        ]);
        $this->assertResponseOk();
        $child = $this->data()['id'];
        $this->get('/org-structures/view/' . $child);
        $this->assertResponseOk();
        self::assertSame($root, $this->data()['parent_id']);
        self::assertSame('2026-12-01 11:22:33', $this->data()['date_start']);

        foreach ([$root, $child, 7, 99] as $parent) {
            $this->put('/org-structures/edit/' . $root, ['parent_id' => $parent]);
            $this->assertResponseCode(422);
        }
        $this->put('/org-structures/edit/' . $child, ['province_id' => null]);
        $this->assertResponseCode(422);
        $this->put('/org-structures/edit/' . $child, ['date_end' => '2026-12-01 11:22:32']);
        $this->assertResponseCode(422);
        $this->put('/org-structures/edit/' . $child, ['date_end' => '2026-02-30 00:00:00']);
        $this->assertResponseCode(422);
        $this->put('/org-structures/edit/' . $child, ['headcount_plan' => '0.123']);
        $this->assertResponseCode(422);
        $this->put('/org-structures/edit/6', ['description' => 'Giữ nguyên liên kết đã lưu']);
        $this->assertResponseOk();
        self::assertSame(7, $this->organizations->get(6)->parent_id);
        $this->put('/org-structures/edit/4', ['description' => 'Giữ root 0']);
        $this->assertResponseOk();
        self::assertSame(0, $this->organizations->get(4)->parent_id);
        $this->put('/org-structures/edit/5', ['parent_id' => 4]);
        $this->assertResponseOk();
        self::assertSame(4, $this->organizations->get(5)->parent_id);

        $this->delete('/org-structures/delete/' . $root);
        $this->assertResponseCode(422);
        foreach (['employees', 'work_histories', 'org_rosters'] as $table) {
            $this->db->insert($table, ['id' => 201, 'org_structure_id' => $child, 'is_deleted' => null]);
            $this->delete('/org-structures/delete/' . $child);
            $this->assertResponseCode(422);
            $this->db->update($table, ['is_deleted' => 1], ['id' => 201]);
        }
        $this->delete('/org-structures/delete/' . $child);
        $this->assertResponseOk();
        self::assertTrue($this->organizations->get($child)->is_deleted);
        $this->get('/org-structures/view/' . $child);
        $this->assertResponseCode(404);
    }

    private function seedNodes(): void
    {
        foreach ([
            [1, null, 1, null], [2, 1, 0, 0], [3, 2, 2, 0], [4, 0, 3, 0],
            [5, 99, 4, 0], [6, 7, 5, 0], [7, null, null, 1], [8, 9, 6, 0],
            [9, 8, 7, 0], [10, 10, 8, 0],
        ] as [$id, $parent, $order, $deleted]) {
            $this->db->insert('org_structures', [
                'id' => $id, 'parent_id' => $parent, 'code' => sprintf('C%02d', $id),
                'org_structure_name' => "Đơn vị $id", 'order_number' => $order, 'is_deleted' => $deleted,
            ]);
        }
    }

    private function seedLookups(): void
    {
        $this->db->insert('companies', ['id' => 4, 'code' => '004', 'company_name' => 'Công ty', 'account_no' => 'private']);
        $this->db->insert('provinces', ['id' => 1, 'name' => 'Tỉnh', 'is_deleted' => 0]);
        $this->db->insert('districts', ['id' => 2, 'name' => 'Huyện', 'province_id' => 1, 'is_deleted' => 0]);
        $this->db->insert('wards', ['id' => 3, 'name' => 'Xã', 'district_id' => 2, 'is_deleted' => 0]);
    }

    private function grant(string $operation): void
    {
        $this->db->insert('permissions', ['code' => 'org_structures.' . $operation]);
        $id = $this->db->selectQuery()->select(['id'])->from('permissions')
            ->where(['code' => 'org_structures.' . $operation])->execute()->fetch('assoc')['id'];
        $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }
}

final class OrganizationTestApplication extends Application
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
