<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class StarterCoreTest extends TestCase
{
    use IntegrationTestTrait;

    private UsersTable&MockObject $users;

    protected function setUp(): void
    {
        parent::setUp();
        $this->users = $this->getMockBuilder(UsersTable::class)
            ->setConstructorArgs([[
                'alias' => 'Users',
                'connection' => $this->createMock(Connection::class),
            ]])
            ->onlyMethods(['exists', 'find', 'selectQuery'])
            ->getMock();
        $this->users->setSchema(['id' => ['type' => 'integer']]);

        $query = $this->createMock(SelectQuery::class);
        $query->method('select')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('enableHydration')->willReturnSelf();
        $query->method('first')->willReturn(null);
        $this->users->method('find')->willReturn($query);

        $this->configApplication(StarterTestApplication::class, [CONFIG, $this->users]);
    }

    public function testConfiguredBrandAndLoginRouteUnderSubdirectory(): void
    {
        $appName = Configure::read('App.name');
        Configure::write('App.name', 'Example <Starter>');

        try {
            $this->configRequest(['environment' => ['PHP_SELF' => '/starter/index.php']]);
            $this->get('http://localhost/starter/');
            $this->assertRedirectContains('/starter/users/login');

            $this->get('http://localhost/starter/users/login');
            $this->assertResponseOk();
            $this->assertResponseContains('Đăng nhập | Example &lt;Starter&gt;');
            $this->assertResponseContains('/starter/img/hrm-logo.svg');
            $this->assertResponseContains('/starter/img/hrm-favicon.svg');
        } finally {
            Configure::write('App.name', $appName);
        }
    }

    public function testLoginUsesActiveFinderAndNamedRouteUnderSubdirectory(): void
    {
        $password = 'example only password';
        $user = new User(['username' => 'example']);
        // A stored fixture created by the same hasher used by the V1 User entity.
        $user->set('password', (new DefaultPasswordHasher())->hash($password), ['setter' => false]);
        $user->set('id', 5);

        $query = $this->createMock(SelectQuery::class);
        $query->expects(self::once())->method('find')->with('active')->willReturnSelf();
        $query->expects(self::once())->method('where')
            ->with(['OR' => ['Users.username' => 'example']])
            ->willReturnSelf();
        $query->method('first')->willReturn($user);
        $this->users->expects(self::once())->method('selectQuery')->willReturn($query);

        $this->configRequest(['environment' => ['PHP_SELF' => '/starter/index.php']]);
        $this->enableCsrfToken();
        $this->post('http://localhost/starter/users/login', ['username' => 'example', 'password' => $password]);

        $this->assertRedirectContains('/starter/');
    }

    public function testIncorrectPasswordDoesNotStartAnAuthenticatedSession(): void
    {
        $user = new User(['username' => 'example']);
        $user->set('password', (new DefaultPasswordHasher())->hash('example only password'), ['setter' => false]);
        $user->set('id', 5);

        $query = $this->createMock(SelectQuery::class);
        $query->expects(self::once())->method('find')->with('active')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('first')->willReturn($user);
        $this->users->expects(self::once())->method('selectQuery')->willReturn($query);

        $this->enableCsrfToken();
        $this->post('/users/login', ['username' => 'example', 'password' => 'incorrect fixture password']);
        $this->assertResponseOk();
        $this->assertResponseContains('Tên đăng nhập hoặc mật khẩu không chính xác.');
        $this->assertSession(null, 'Auth');
    }

    public function testRevokedSessionRedirectsPageAndReturnsJsonOnOptedInApi(): void
    {
        $this->users->expects(self::exactly(2))->method('exists')
            ->with(['Users.id' => 5, 'Users.is_active' => true])
            ->willReturn(false);

        $this->session(['Auth' => ['id' => 5]]);
        $this->get('/');
        $this->assertRedirectContains('/users/login');

        $this->session(['Auth' => ['id' => 5]]);
        $this->get('/demo-categories/get-demo-categories');
        $this->assertResponseCode(401);
        $this->assertContentType('application/json');
        $this->assertResponseContains('UNAUTHENTICATED');
    }

    public function testSessionForAnotherApplicationIsIgnored(): void
    {
        $original = Configure::read('Authentication');
        Configure::write('Authentication.sessionKey', 'Auth_starter_two');

        try {
            $this->users->expects(self::never())->method('exists');
            $this->session(['Auth_starter_one' => ['id' => 5]]);
            $this->get('/');
            $this->assertRedirectContains('/users/login');
        } finally {
            Configure::delete('Authentication');
            if ($original !== null) {
                Configure::write('Authentication', $original);
            }
        }
    }

    public function testDashboardAndHeaderUseOnlyTheAuthenticatedAccount(): void
    {
        $this->users->method('exists')->willReturn(true);
        $this->session(['Auth' => ['id' => 5, 'username' => 'example', 'full_name' => 'Example User']]);
        $this->get('/');

        $this->assertResponseOk();
        $this->assertResponseContains('Example User');
        $this->assertResponseContains('Tổng quan | Human Resource Management');
        $this->assertResponseContains('Phiên bản 2.0.0-dev');
        $this->assertResponseContains('action="/users/logout"');
        $this->assertResponseContains('hrm-logo.svg');
        $this->assertResponseNotContains('href="/ethnics"');
        $this->assertResponseNotContains('href="/demo-categories"');
    }

    public function testLogoutRequiresPostAndCsrfToken(): void
    {
        $this->users->method('exists')->willReturn(true);
        $this->session(['Auth' => ['id' => 5]]);
        $this->get('/users/logout');
        $this->assertResponseCode(405);
        $this->assertHeader('Allow', 'POST');

        $this->post('/users/logout');
        $this->assertResponseCode(403);

        $this->enableCsrfToken();
        $this->post('/users/logout');
        $this->assertRedirect('/users/login');
        $this->assertSession(null, 'Auth');
    }

    public function testAdministrativeReadsRejectWriteMethods(): void
    {
        $this->users->method('exists')->willReturn(true);
        $this->session(['Auth' => ['id' => 5]]);
        $this->enableCsrfToken();

        $this->post('/roles/get-roles');
        $this->assertResponseCode(405);
        $this->assertHeader('Allow', 'GET');

        $this->post('/permissions/get-users');
        $this->assertResponseCode(405);
        $this->assertHeader('Allow', 'GET');
    }

    public function testUsersScreenUsesRoutedApiUrlsWithoutEmployeeField(): void
    {
        $this->users->method('exists')->willReturn(true);
        $this->session(['Auth' => ['id' => 5, 'username' => 'example']]);
        $this->configRequest(['environment' => ['PHP_SELF' => '/starter/index.php']]);
        $this->get('http://localhost/starter/users');

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();
        self::assertSame(1, preg_match('/const USER_API_URLS = (.+);/', $body, $matches));
        $urls = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('/starter/users/get-users', $urls['list']);
        self::assertSame('/starter/users/view', $urls['detail']);
        $this->assertResponseNotContains('employee_id');
    }

    public function testAccountPatchKeepsExistingEmployeeLinkAndNull(): void
    {
        $this->users->setSchema([
            'id' => ['type' => 'biginteger'],
            'employee_id' => ['type' => 'biginteger', 'null' => true],
            'full_name' => ['type' => 'string'],
        ]);
        foreach ([null, 77] as $employeeId) {
            $user = new User(
                ['id' => 5, 'employee_id' => $employeeId, 'full_name' => 'Original'],
                ['guard' => false, 'markNew' => false, 'markClean' => true],
            );
            $this->users->patchEntity($user, ['full_name' => 'Edited', 'employee_id' => 999]);

            self::assertSame('Edited', $user->get('full_name'));
            self::assertSame($employeeId, $user->get('employee_id'));
            self::assertFalse($user->isDirty('employee_id'));
        }
    }

    public function testAdminEndpointWithoutOptInKeepsLoginRedirect(): void
    {
        $this->configRequest(['headers' => ['Accept' => 'application/json']]);
        $this->get('/users/get-users');

        $this->assertRedirectContains('/users/login');
    }
}
