<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use App\Application;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

abstract class PortalTestCase extends TestCase
{
    use IntegrationTestTrait;

    protected Connection $db;
    protected TableLocator $tables;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $this->tables = (new TableLocator())->allowFallbackClass(false);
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
            $this->tables->setConfig(\Cake\Utility\Inflector::camelize($table), ['connection' => $this->db]);
        }
        $this->configApplication(PortalFixtureApplication::class, [CONFIG, $this->tables]);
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

    protected function grant(int $permission, bool $allowed = true): void
    {
        $this->db->insert('user_permissions', ['user_id' => 9, 'permission_id' => $permission, 'is_allowed' => $allowed]);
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
