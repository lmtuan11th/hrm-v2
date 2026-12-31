<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use App\Application;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PortalAccessTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'users' => 'id INTEGER PRIMARY KEY, username TEXT, password TEXT, is_active BOOLEAN, employee_id INTEGER UNIQUE',
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_employment DATETIME, date_quit DATETIME, '
                . 'is_deleted BOOLEAN, picture TEXT, org_structure_id INTEGER, job_title_id INTEGER, position_id INTEGER, '
                . 'private_email TEXT, status TEXT, location_id INTEGER',
            'locations' => 'id INTEGER PRIMARY KEY, location_name TEXT, is_deleted BOOLEAN',
            'org_structures' => 'id INTEGER PRIMARY KEY, org_structure_name TEXT, is_deleted BOOLEAN',
            'positions' => 'id INTEGER PRIMARY KEY, position_name TEXT, is_deleted BOOLEAN',
            'job_titles' => 'id INTEGER PRIMARY KEY, job_title_name TEXT, is_deleted BOOLEAN',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $table => $schema) {
            $this->db->execute("CREATE TABLE $table ($schema)");
            $tables->setConfig(\Cake\Utility\Inflector::camelize($table), ['connection' => $this->db]);
        }
        $this->configApplication(PortalFixtureApplication::class, [CONFIG, $tables]);
        $this->db->insert('users', ['id' => 9, 'username' => 'pilot', 'is_active' => 1, 'employee_id' => 1]);
        $this->db->insert('employees', [
            'id' => 1, 'code' => 'NV001', 'employee_name' => 'Nguyễn Minh Anh', 'date_employment' => '2020-01-01',
            'is_deleted' => 0, 'org_structure_id' => 1, 'job_title_id' => 1, 'position_id' => 1,
            'private_email' => 'fixture@example.test', 'picture' => '../invalid.png',
        ]);
        $this->db->insert('employees', [
            'id' => 2, 'code' => 'NV002', 'employee_name' => 'Trần Bình', 'date_employment' => '2020-01-01', 'is_deleted' => 0,
        ]);
        $this->db->insert('org_structures', ['id' => 1, 'org_structure_name' => 'Khoa Nội', 'is_deleted' => 0]);
        $this->db->insert('job_titles', ['id' => 1, 'job_title_name' => 'Bác sĩ', 'is_deleted' => 0]);
        $this->db->insert('positions', ['id' => 1, 'position_name' => 'Bác sĩ điều trị', 'is_deleted' => 0]);
        $this->db->insert('roles', ['id' => 1, 'code' => 'EMPLOYEE', 'is_active' => 1]);
        $this->db->insert('roles', ['id' => 2, 'code' => 'ADMIN', 'is_active' => 1]);
        $this->db->insert('permissions', ['id' => 1, 'code' => 'portal.access']);
        $this->db->insert('permissions', ['id' => 2, 'code' => 'employees.view']);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 1]);
        $this->db->insert('user_roles', ['user_id' => 9, 'role_id' => 1]);
        $this->session(['Auth' => ['id' => 9, 'employee_id' => 2]]);
    }

    private function grant(int $permission, bool $allowed = true): void
    {
        $this->db->insert('user_permissions', ['user_id' => 9, 'permission_id' => $permission, 'is_allowed' => $allowed]);
    }

    private function submitLogin(string $redirect): void
    {
        $password = 'synthetic fixture password';
        $this->db->update('users', ['password' => (new DefaultPasswordHasher())->hash($password)], ['id' => 9]);
        $this->session(['Auth' => null]);
        $this->enableCsrfToken();
        $this->post('/users/login?redirect=' . rawurlencode($redirect), ['username' => 'pilot', 'password' => $password]);
    }

    private function login(string $redirect = ''): void
    {
        $this->submitLogin($redirect);
        $this->assertSession(9, 'Auth.id');
        $this->session(['Auth' => ['id' => 9, 'employee_id' => 2]]);
    }

    public function testPortalOnlyLoginAndProjection(): void
    {
        $this->login('/employees');
        $this->assertRedirect('/portal');
        $this->get('/');
        $this->assertRedirect('/portal');
        $this->get('/portal');
        $this->assertResponseOk();
        $this->assertResponseContains('Nguyễn Minh Anh');
        $this->assertResponseContains('Khoa Nội');
        $this->assertResponseNotContains('HRM Administration');
        $this->assertResponseNotContains('Trần Bình');
        $this->assertResponseContains('action="/users/logout"');
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $data = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame([
            'code' => 'NV001', 'employee_name' => 'Nguyễn Minh Anh', 'org_structure_name' => 'Khoa Nội',
            'job_title_name' => 'Bác sĩ', 'position_name' => 'Bác sĩ điều trị', 'avatar' => null, 'today' => date('Y-m-d'),
        ], $data);
        $this->get('/employees/get-list');
        $this->assertResponseCode(403);
    }

    public function testDualWorkspaceAndAdminOnly(): void
    {
        $this->grant(2);
        $this->login('/employees');
        $this->assertRedirect('/employees');
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('href="/portal"');
        $this->get('/portal');
        $this->assertResponseOk();
        $this->assertResponseContains('HRM Administration');
        $this->db->update('roles', ['is_active' => 0], ['id' => 1]);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->login('/portal');
        $this->assertRedirect('/');
        $this->get('/');
        $this->assertResponseNotContains('href="/portal"');
    }

    public function testAdminRequiresExplicitGrantAndLink(): void
    {
        $this->db->update('user_roles', ['role_id' => 2], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->grant(1);
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->db->update('users', ['employee_id' => null], ['id' => 9]);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->db->update('users', ['employee_id' => 1], ['id' => 9]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
    }

    public function testAdminKeepsCoreAccessDespitePortalDeny(): void
    {
        $this->db->update('user_roles', ['role_id' => 2], ['user_id' => 9]);
        $this->db->insert('role_permissions', ['role_id' => 2, 'permission_id' => 1]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->grant(1, false);
        $this->grant(2, false);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseNotContains('href="/portal"');
        $this->get('/employees/get-list');
        $this->assertResponseOk();
        $this->assertResponseContains('NV002');
    }

    public function testWorkspaceSwitchHonorsRevocationAndMissingLink(): void
    {
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 2]);
        $this->get('/portal');
        $this->assertResponseContains('HRM Administration');
        $this->grant(2, false);
        $this->get('/portal');
        $this->assertResponseNotContains('HRM Administration');
        $this->get('/');
        $this->assertRedirect('/portal');
        $this->get('/employees/get-list');
        $this->assertResponseCode(403);
        $this->db->update('users', ['employee_id' => null], ['id' => 9]);
        $this->get('/');
        $this->assertResponseCode(403);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
        $this->submitLogin('');
        $this->assertResponseCode(403);
    }

    public function testDenyAndLockDuringSession(): void
    {
        $this->grant(1, false);
        $this->get('/portal');
        $this->assertResponseCode(403);
        $this->db->update('user_permissions', ['is_allowed' => 1], ['user_id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseOk();
        $this->db->update('users', ['is_active' => 0], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(401);
        $this->assertSessionNotHasKey('Auth');
    }

    public function testCurrentLinkAndEmploymentDates(): void
    {
        $this->get('/portal/summary');
        $this->assertResponseContains('NV001');
        $this->db->update('users', ['employee_id' => 2], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseContains('NV002');
        $this->assertResponseNotContains('NV001');
        foreach ([
            ['date_employment' => null], ['date_employment' => date('Y-m-d', strtotime('+1 day'))],
            ['date_quit' => date('Y-m-d') . ' 17:00:00'], ['is_deleted' => 1],
        ] as $changes) {
            $this->db->update('employees', $changes + ['date_employment' => '2020-01-01', 'date_quit' => null], ['id' => 2]);
            $this->get('/portal/summary');
            $this->assertResponseCode(403);
        }
        $this->db->update('users', ['employee_id' => 999], ['id' => 9]);
        $this->get('/portal/summary');
        $this->assertResponseCode(403);
    }

    public function testClientCannotChooseSubject(): void
    {
        $this->get('/portal/summary?employee_id=2');
        $this->assertResponseCode(400);
        $this->get('/portal/2');
        $this->assertResponseCode(404);
        $this->get('/portal/summary/2');
        $this->assertResponseCode(404);
        $this->post('/portal/summary', ['employee_id' => 2]);
        $this->assertResponseNotContains('NV002');
        $this->configRequest(['headers' => ['X-Employee-Id' => '2']]);
        $this->get('/portal/summary');
        $this->assertResponseCode(400);
    }

    public function testRedirectsAndCsrf(): void
    {
        $this->grant(2);
        $this->post('/users/logout');
        $this->assertResponseCode(403);
        foreach (['https://example.test', '//example.test', '/users/login', '/users/logout', '/%2fexample.test', '/../other'] as $url) {
            $this->login($url);
            $this->assertRedirect('/');
        }
        $this->post('/users/logout');
        $this->assertRedirect('/users/login');
        $this->session(['Auth' => null]);
        $this->get('/portal/summary');
        $this->assertResponseCode(401);
    }
}

final class PortalFixtureApplication extends Application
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
