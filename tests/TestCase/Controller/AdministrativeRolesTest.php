<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Command\CreateAdminCommand;
use App\Model\Table\UsersTable;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AdministrativeRolesTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private TableLocator $tables;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated role fixture.');
        }

        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $this->tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'Users' => ['users', 'id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT, email TEXT UNIQUE,
                full_name TEXT, is_active BOOLEAN DEFAULT 1, last_login DATETIME, created DATETIME, modified DATETIME'],
            'Roles' => ['roles', 'id INTEGER PRIMARY KEY, code TEXT, name TEXT, description TEXT,
                is_active BOOLEAN, created DATETIME, modified DATETIME'],
            'Permissions' => ['permissions', 'id INTEGER PRIMARY KEY, code TEXT'],
            'UserRoles' => ['user_roles', 'user_id INTEGER, role_id INTEGER, PRIMARY KEY(user_id, role_id)'],
            'RolePermissions' => ['role_permissions', 'role_id INTEGER, permission_id INTEGER,
                PRIMARY KEY(role_id, permission_id)'],
            'UserPermissions' => ['user_permissions', 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN,
                PRIMARY KEY(user_id, permission_id)'],
        ] as $alias => [$table, $columns]) {
            $this->db->execute("CREATE TABLE $table ($columns)");
            $this->tables->setConfig($alias, ['connection' => $this->db]);
        }

        $this->db->insert('users', ['id' => 42, 'is_active' => 1]);
        $this->db->insert('roles', ['id' => 1, 'code' => 'TEAM0', 'name' => 'Nhóm 0', 'is_active' => 1]);
        $this->db->insert('roles', ['id' => 2, 'code' => 'QA', 'name' => 'Kiểm thử', 'is_active' => 0]);
        $this->db->insert('user_roles', ['user_id' => 42, 'role_id' => 1]);
        foreach ([1 => 'roles.view', 2 => 'permissions.view'] as $id => $code) {
            $this->db->insert('permissions', ['id' => $id, 'code' => $code]);
            $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => $id]);
        }

        $this->configApplication(AdministrativeRolesTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42]]);
        $this->enableCsrfToken();
    }

    public static function searchFilters(): array
    {
        return [
            'role code' => ['/roles/get-roles', 'code', [2, 1]],
            'role name' => ['/roles/get-roles', 'name', [2, 1]],
            'permission matrix keyword' => ['/permissions/get-roles', 'keyword', [1, 2]],
        ];
    }

    #[DataProvider('searchFilters')]
    public function testRoleSearchKeepsZeroAsSearchText(string $url, string $field, array $unfilteredIds): void
    {
        $this->get($url . '?' . http_build_query([$field => '']));
        $this->assertResponseOk();
        self::assertSame($unfilteredIds, $this->roleIds());

        $this->get($url . '?' . http_build_query([$field => '0']));
        $this->assertResponseOk();
        self::assertSame([1], $this->roleIds());

        $this->get($url . '?' . http_build_query([$field => ['0']]));
        $this->assertResponseCode(400);
    }

    public function testDirectAdministrationRoutesHonorEffectivePermissions(): void
    {
        $this->get('/roles/get-roles?is_active=0');
        $this->assertResponseOk();
        self::assertSame([2], $this->roleIds());

        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => 1, 'is_allowed' => 0]);
        $this->get('/roles/get-roles');
        $this->assertResponseCode(403);
        $this->get('/permissions/get-roles');
        $this->assertResponseOk();

        $this->put('/permissions/assign-role-permissions/1', ['permission_ids' => []]);
        $this->assertResponseCode(403);
        $this->put('/permissions/assign-user-permissions/42', ['overrides' => []]);
        $this->assertResponseCode(403);
        self::assertSame(2, (int)$this->db->execute('SELECT COUNT(*) FROM role_permissions')->fetchColumn(0));
        self::assertSame(1, (int)$this->db->execute('SELECT COUNT(*) FROM user_permissions')->fetchColumn(0));
    }

    public function testLoginAndLogoutUseTheProtectedSessionFlow(): void
    {
        $password = 'synthetic authentication fixture';
        $this->db->update('users', [
            'username' => 'fixture-operator',
            'password' => (new DefaultPasswordHasher())->hash($password),
        ], ['id' => 42]);

        $this->session(['Auth' => null]);
        $this->get('/roles/get-roles');
        $this->assertRedirectContains('/users/login');

        $this->post('/users/login', ['username' => 'fixture-operator', 'password' => $password]);
        $this->assertRedirect('/');
        $this->assertSession(42, 'Auth.id');

        $this->session(['Auth' => ['id' => 42]]);
        $this->get('/users/logout');
        $this->assertResponseCode(405);
        $this->post('/users/logout');
        $this->assertRedirect('/users/login');
        $this->assertSessionNotHasKey('Auth');
    }

    public static function rejectedLoginCredentials(): array
    {
        return [
            'incorrect password' => ['fixture-operator', 'different fixture password', true],
            'unknown username' => ['missing-operator', 'synthetic authentication fixture', true],
            'empty username' => ['', 'synthetic authentication fixture', true],
            'empty password' => ['fixture-operator', '', true],
            'inactive user' => ['fixture-operator', 'synthetic authentication fixture', false],
        ];
    }

    #[DataProvider('rejectedLoginCredentials')]
    public function testLoginRejectsInvalidCredentialsWithoutDisclosingAccountState(
        string $username,
        string $password,
        bool $active,
    ): void {
        $this->db->update('users', [
            'username' => 'fixture-operator',
            'password' => (new DefaultPasswordHasher())->hash('synthetic authentication fixture'),
            'is_active' => $active,
        ], ['id' => 42]);
        $this->session(['Auth' => null]);
        $this->enableRetainFlashMessages();

        $this->post('/users/login', ['username' => $username, 'password' => $password]);
        $this->assertResponseOk();
        $this->assertSessionNotHasKey('Auth.id');
        $this->assertFlashMessage('Tên đăng nhập hoặc mật khẩu không chính xác.');
    }

    public function testDisabledAndMissingAccountsLoseAccessWithExistingSessionData(): void
    {
        $this->db->update('users', ['is_active' => 0], ['id' => 42]);
        $this->get('/roles/get-roles');
        $this->assertRedirectContains('/users/login');
        $this->assertSessionNotHasKey('Auth');

        $this->session(['Auth' => ['id' => 999]]);
        $this->get('/roles/get-roles');
        $this->assertRedirectContains('/users/login');
        $this->assertSessionNotHasKey('Auth');
    }

    public function testLogoutWithoutCsrfLeavesTheSessionIntact(): void
    {
        $this->_csrfToken = false;
        $this->post('/users/logout');

        $this->assertResponseCode(403);
        $this->assertSession(42, 'Auth.id');
    }

    public function testAdminSearchValidatesFilterTypesAndKeepsInactiveSelection(): void
    {
        $this->db->insert('permissions', ['id' => 3, 'code' => 'users.view']);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 3]);
        $this->db->insert('users', ['id' => 77, 'is_active' => 0, 'username' => 'inactive-fixture']);

        $this->get('/users/get-users?is_active=0&role_id=0');
        $this->assertResponseOk();
        $users = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
        self::assertSame([77], array_column($users, 'id'));
        self::assertArrayNotHasKey('password', $users[0]);

        foreach (['username', 'is_active', 'role_id', 'date_from'] as $field) {
            $this->get('/users/get-users?' . http_build_query([$field => ['0']]));
            $this->assertResponseCode(400);
        }
        $this->get('/permissions/get-users?' . http_build_query(['keyword' => ['0']]));
        $this->assertResponseCode(400);
    }

    public function testCreateAdminCommandUsesTheIsolatedLocatorAndHashesThePassword(): void
    {
        $command = (new CreateAdminCommand())->setTableLocator($this->tables);
        self::assertSame('create_admin', $command::defaultName());
        [$options, $arguments] = $command->getOptionParser()->parse(['--username', 'fixture-admin']);
        $input = new Arguments($arguments, $options, []);
        $io = $this->createMock(ConsoleIo::class);

        self::assertSame(1, $command->execute($input, $io));
        self::assertSame(1, (int)$this->db->execute('SELECT COUNT(*) FROM users')->fetchColumn(0));

        $this->db->insert('roles', ['id' => 3, 'code' => 'ADMIN', 'name' => 'Admin', 'is_active' => 1]);
        $password = 'synthetic only password';
        $io->expects(self::exactly(2))->method('ask')->willReturn($password);
        self::assertSame(0, $command->execute($input, $io));

        $row = $this->db->selectQuery()->from('users')->select(['id', 'password'])
            ->where(['username' => 'fixture-admin'])->execute()->fetch('assoc');
        self::assertNotSame($password, $row['password']);
        self::assertTrue((new DefaultPasswordHasher())->check($password, $row['password']));
        self::assertSame(3, (int)$this->db->selectQuery()->from('user_roles')->select(['role_id'])
            ->where(['user_id' => $row['id']])->execute()->fetchColumn(0));

        self::assertSame(1, $command->execute($input, $io));
        self::assertSame(2, (int)$this->db->execute('SELECT COUNT(*) FROM users')->fetchColumn(0));
    }

    public function testCreateAdminFailureKeepsStorageDetailsOutOfConsole(): void
    {
        $this->db->insert('roles', ['id' => 3, 'code' => 'ADMIN', 'name' => 'Admin', 'is_active' => 1]);
        $users = $this->getMockBuilder(UsersTable::class)
            ->setConstructorArgs([[
                'alias' => 'Users',
                'connection' => $this->db,
                'entityClass' => \App\Model\Entity\User::class,
            ]])
            ->onlyMethods(['saveOrFail'])
            ->getMock();
        $users->expects(self::once())->method('saveOrFail')
            ->willThrowException(new \RuntimeException('Synthetic storage failure details'));
        $this->tables->set('Users', $users);

        $command = (new CreateAdminCommand())->setTableLocator($this->tables);
        [$options, $arguments] = $command->getOptionParser()->parse(['--username', 'fixture-cli-user']);
        $io = $this->createMock(ConsoleIo::class);
        $io->expects(self::exactly(2))->method('ask')->willReturn('synthetic fixture password');
        $errors = [];
        $io->expects(self::exactly(2))->method('err')->willReturnCallback(
            static function (string $message) use (&$errors): int {
                $errors[] = $message;

                return 0;
            }
        );

        self::assertSame(1, $command->execute(new Arguments($arguments, $options, []), $io));
        self::assertSame(['Không thể tạo tài khoản Admin.', 'Loại lỗi: RuntimeException'], $errors);
        self::assertSame(1, (int)$this->db->execute('SELECT COUNT(*) FROM users')->fetchColumn(0));
    }

    private function roleIds(): array
    {
        $response = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);

        return array_column($response['data'], 'id');
    }
}

final class AdministrativeRolesTestApplication extends Application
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
