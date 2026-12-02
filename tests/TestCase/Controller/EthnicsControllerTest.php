<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Entity\Ethnic;
use App\Model\Table\EthnicsTable;
use App\Model\Table\UsersTable;
use App\Policy\EthnicsTablePolicy;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\Policy\MapResolver;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\FactoryLocator;
use Cake\I18n\DateTime;
use Cake\ORM\Entity;
use Cake\ORM\Locator\TableLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Closure;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\ServerRequestInterface;

class EthnicsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    private const ACTOR_ID = 19;

    private EthnicsTable&MockObject $ethnics;

    private array $permissions = [];

    protected function setUp(): void
    {
        parent::setUp();
        $connection = $this->createMock(Connection::class);
        $connection->method('getWriteDriver')->willReturn(new Mysql());
        $connection->method('transactional')->willReturnCallback(
            static fn(Closure $operation): mixed => $operation($connection),
        );
        $this->ethnics = $this->getMockBuilder(EthnicsTable::class)
            ->setConstructorArgs([['alias' => 'Ethnics', 'connection' => $connection, 'entityClass' => Ethnic::class]])
            ->onlyMethods(['find', 'save', 'hasCodeCollision'])
            ->getMock();
        // Mô hình kiểu dữ liệu của ứng dụng cho marshalling. DDL vật lý kiểm riêng.
        $this->ethnics->setSchema([
            'id' => ['type' => 'integer'],
            'code' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'description' => ['type' => 'string', 'null' => true],
            'order_no' => ['type' => 'integer', 'null' => true],
            'created_by' => ['type' => 'integer'],
            'modified_by' => ['type' => 'integer'],
            'created' => ['type' => 'datetime', 'null' => true],
            'modified' => ['type' => 'datetime', 'null' => true],
            'is_deleted' => ['type' => 'boolean'],
        ]);
        $users = $this->getMockBuilder(UsersTable::class)
            ->setConstructorArgs([['alias' => 'Users', 'connection' => $connection]])
            ->onlyMethods(['find', 'exists'])
            ->getMock();
        $userQuery = $this->createMock(SelectQuery::class);
        $userQuery->method('where')->willReturnSelf();
        $userQuery->method('first')->willReturn(new Entity(['id' => self::ACTOR_ID]));
        $users->method('find')->willReturn($userQuery);
        $users->method('exists')->willReturn(true);

        $tables = (new TableLocator())->allowFallbackClass(false);
        $tables->set('Ethnics', $this->ethnics);
        $tables->set('Users', $users);
        $tables->set('UserRoles', $this->mockPermissionTable('UserRoles', $connection));
        $tables->set('UserPermissions', $this->mockPermissionTable('UserPermissions', $connection));
        $this->configApplication(EthnicsTestApplication::class, [CONFIG, $tables, $this->ethnics]);
    }

    public function testSessionExpiryKeepsHtmlRedirectAndApiJson(): void
    {
        $this->ethnics->expects(self::never())->method('find');
        $this->get('/ethnics');
        $this->assertRedirectContains('/users/login');

        $this->get('/ethnics/get-ethnics');
        $this->assertResponseCode(401);
        $this->assertHeader('Cache-Control', 'no-store');
        self::assertSame('UNAUTHENTICATED', $this->json()['error_code']);
    }

    public function testReadOnlyPageUsesCommonElementsAndRoutedUrls(): void
    {
        $this->login(['ethnics.view']);
        $this->configRequest(['environment' => ['PHP_SELF' => '/hrm-v2/index.php']]);
        $this->get('http://localhost/hrm-v2/ethnics');

        $this->assertResponseOk();
        $this->assertResponseContains('href="/hrm-v2/ethnics"');
        $this->assertResponseContains('class="crud-page-header"');
        $this->assertResponseContains('id="formSearchEthnics"');
        $this->assertResponseContains('data-field="date_from"');
        $this->assertResponseContains('data-action="reset-search"');
        $this->assertResponseContains('id="modalEthnic"');
        $this->assertResponseNotContains('data-crud-action="add"');
        $body = (string)$this->_response->getBody();
        self::assertSame(1, preg_match('/id="ethnicsConfig">\s*(.+?)\s*<\/script>/s', $body, $matches));
        $config = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('/hrm-v2/ethnics/get-ethnics', $config['api']['list']);
        self::assertSame('/hrm-v2/ethnics/view', $config['api']['view']);
        self::assertSame(['view' => true, 'create' => false, 'edit' => false, 'delete' => false], $config['permissions']);
    }

    public function testPolicyMethodAndCsrfGateWrites(): void
    {
        $this->ethnics->expects(self::never())->method('save');
        $this->login(['ethnics.create']);
        $this->get('/ethnics/add');
        $this->assertResponseCode(405);
        $this->assertHeader('Allow', 'POST');
        $this->post('/ethnics/add', ['code' => '01', 'name' => 'Dân tộc mẫu']);
        $this->assertResponseCode(403);

        $this->login(['ethnics.view']);
        $this->enableCsrfToken();
        $this->post('/ethnics/add', ['code' => '01', 'name' => 'Dân tộc mẫu']);
        $this->assertResponseCode(403);
        $this->put('/ethnics/edit/7', ['order_no' => 0]);
        $this->assertResponseCode(403);
        $this->delete('/ethnics/delete/7');
        $this->assertResponseCode(403);
        self::assertSame('FORBIDDEN', $this->json()['error_code']);
    }

    public function testUserWithoutViewPermissionCannotOpenThePageOrReadTheApi(): void
    {
        $this->login(['ethnics.create']);
        $this->ethnics->expects(self::never())->method('find');

        $this->get('/ethnics');
        $this->assertResponseCode(403);
        $this->get('/ethnics/get-ethnics');
        $this->assertResponseCode(403);
        self::assertSame('FORBIDDEN', $this->json()['error_code']);
        $this->get('/ethnics/view/7');
        $this->assertResponseCode(403);
    }

    public function testGetEthnicsProjectsRowsAndValidatesLegacyFilters(): void
    {
        $this->login(['ethnics.view']);
        $query = $this->createMock(SelectQuery::class);
        $fields = ['id', 'code', 'name', 'description', 'order_no', 'created', 'modified'];
        $query->expects(self::once())->method('select')->with($fields)->willReturnSelf();
        $query->method('enableHydration')->willReturnSelf();
        $query->method('toArray')->willReturn([[
            'id' => 7, 'code' => '01', 'name' => 'Dân tộc mẫu', 'description' => null, 'order_no' => 0,
            'created' => new DateTime('2024-02-29 23:59:59'), 'modified' => null,
        ]]);
        $this->ethnics->expects(self::once())->method('find')->willReturnCallback(
            static function (string $finder, mixed ...$options) use ($query): SelectQuery {
                self::assertSame('search', $finder);
                self::assertSame(
                    ['keyword' => '', 'code' => '0', 'name' => '', 'date_from' => '', 'date_to' => '2024-02-29'],
                    $options['filters'],
                );

                return $query;
            },
        );

        $this->get('/ethnics/get-ethnics?code=0&date_to=2024-02-29');
        $this->assertResponseOk();
        $row = $this->json()['data'][0];
        self::assertSame($fields, array_keys($row));
        self::assertSame('01', $row['code']);
        self::assertSame(0, $row['order_no']);
        self::assertSame('29/02/2024 23:59:59', $row['created']);
        self::assertSame('', $row['modified']);

        $this->get('/ethnics/get-ethnics?date_from=2025-02-29');
        $this->assertResponseCode(400);
        $this->get('/ethnics/get-ethnics?date_from=2026-02-01&date_to=2026-01-01');
        $this->assertResponseCode(400);
        $this->get('/ethnics/get-ethnics?code%5B%5D=0');
        $this->assertResponseCode(400);
    }

    public function testAddUsesLegacyDefaultsAndServerAudit(): void
    {
        $this->login(['ethnics.create']);
        $this->enableCsrfToken();
        $this->ethnics->expects(self::once())->method('save')->willReturnCallback(
            static function (Ethnic $item): Ethnic {
                self::assertSame('01', $item->code);
                self::assertSame('Mẫu', $item->name);
                self::assertSame('', $item->description);
                self::assertNull($item->order_no);
                self::assertSame(self::ACTOR_ID, $item->created_by);
                self::assertSame(self::ACTOR_ID, $item->modified_by);
                self::assertFalse($item->is_deleted);
                self::assertNull($item->id);

                return $item->set('id', 7);
            },
        );

        $this->post('/ethnics/add', [
            'code' => "\u{00A0}01 ", 'name' => ' Mẫu ', 'id' => 123, 'created_by' => 9, 'modified_by' => 9, 'is_deleted' => 1,
        ]);
        $this->assertResponseOk();
        self::assertSame(['id' => 7], $this->json()['data']);
    }

    public function testInvalidFieldsAndEmptyEditDoNotSave(): void
    {
        $this->login(['ethnics.create', 'ethnics.edit']);
        $this->enableCsrfToken();
        $this->ethnics->expects(self::never())->method('find');
        $this->ethnics->expects(self::never())->method('save');

        $this->post('/ethnics/add', ['code' => ['01'], 'name' => ' ', 'order_no' => -1]);
        $this->assertResponseCode(422);
        $error = $this->json();
        self::assertSame('VALIDATION_FAILED', $error['error_code']);
        self::assertSame(['code', 'name', 'order_no'], array_keys($error['errors']));

        $this->put('/ethnics/edit/7', ['is_deleted' => 1]);
        $this->assertResponseCode(400);
    }

    public function testAddRejectsActorOutsideAuditColumnRange(): void
    {
        $this->login(['ethnics.create'], '2147483648');
        $this->enableCsrfToken();
        $this->ethnics->expects(self::never())->method('save');

        $this->post('/ethnics/add', ['code' => '01', 'name' => 'Mẫu']);
        $this->assertResponseCode(422);
        $response = $this->json();
        self::assertSame('VALIDATION_FAILED', $response['error_code']);
        self::assertStringContainsString('ID tài khoản vượt giới hạn', $response['message']);
    }

    public function testPartialEditPreservesOmittedFieldsAndUsesWriteLock(): void
    {
        $this->login(['ethnics.edit']);
        $this->enableCsrfToken();
        $query = $this->expectVisibleQuery(1, 1);
        $query->method('first')->willReturn($this->existingEthnic());
        $this->ethnics->expects(self::once())->method('save')->willReturnCallback(
            static function (Ethnic $item): Ethnic {
                self::assertSame('01', $item->code);
                self::assertSame('Mẫu', $item->name);
                self::assertNull($item->description);
                self::assertSame(0, $item->order_no);
                self::assertSame(1, $item->created_by);
                self::assertSame(self::ACTOR_ID, $item->modified_by);
                self::assertFalse($item->is_deleted);

                return $item;
            },
        );

        $this->put('/ethnics/edit/7', ['order_no' => '0', 'created_by' => 99]);
        $this->assertResponseOk();
    }

    public function testViewRejectsBadIdAndProjectsAnExistingRecord(): void
    {
        $this->login(['ethnics.view']);
        $query = $this->expectVisibleQuery(1, 0);
        $query->method('first')->willReturn($this->existingEthnic());

        $this->get('/ethnics/view/7text');
        $this->assertResponseCode(400);
        $this->get('/ethnics/view/2147483648');
        $this->assertResponseCode(400);
        $this->get('/ethnics/view/7');
        $this->assertResponseOk();
        self::assertSame(
            ['id', 'code', 'name', 'description', 'order_no', 'created', 'modified'],
            array_keys($this->json()['data']),
        );
    }

    public function testSoftDeleteKeepsCodeAndPreventsLaterReadsAndWrites(): void
    {
        $this->login(['ethnics.delete', 'ethnics.view', 'ethnics.edit']);
        $this->enableCsrfToken();
        $query = $this->expectVisibleQuery(4, 3);
        $query->method('first')->willReturnOnConsecutiveCalls($this->existingEthnic(), null, null, null);
        $this->ethnics->expects(self::once())->method('save')->willReturnCallback(
            static function (Ethnic $item): Ethnic {
                self::assertSame(7, $item->id);
                self::assertSame('01', $item->code);
                self::assertSame(1, $item->created_by);
                self::assertSame(self::ACTOR_ID, $item->modified_by);
                self::assertTrue($item->is_deleted);

                return $item;
            },
        );

        $this->delete('/ethnics/delete/7');
        $this->assertResponseOk();
        $this->get('/ethnics/view/7');
        $this->assertResponseCode(404);
        $this->put('/ethnics/edit/7', ['name' => 'Tên khác']);
        $this->assertResponseCode(404);
        $this->delete('/ethnics/delete/7');
        $this->assertResponseCode(404);
    }

    #[DataProvider('duplicateCases')]
    public function testUniqueConflictResponse(string $type, string $expected): void
    {
        $this->login(['ethnics.create']);
        $this->enableCsrfToken();
        $this->ethnics->expects(self::once())->method('save')->willReturnCallback(
            static function (Ethnic $item) use ($type): false {
                if ($type === 'rule') {
                    $item->setError('code', ['uniqueCode' => 'Mã đã tồn tại']);

                    return false;
                }

                $exception = new PDOException('Internal database details');
                $exception->errorInfo = ['23000', 1062, 'Internal duplicate key details'];
                throw $exception;
            },
        );
        $this->ethnics->expects(self::exactly($type === 'rule' ? 0 : 1))
            ->method('hasCodeCollision')->with('01', null)->willReturn($type === 'code');

        $this->post('/ethnics/add', ['code' => ' 01 ', 'name' => 'Mẫu']);
        $this->assertResponseCode(409);
        self::assertSame($expected, $this->json()['error_code']);
        $this->assertResponseNotContains('Internal duplicate key details');
    }

    public static function duplicateCases(): iterable
    {
        yield 'ORM rule' => ['rule', 'DUPLICATE_CODE'];
        yield 'DB code conflict' => ['code', 'DUPLICATE_CODE'];
        yield 'DB other constraint' => ['other', 'DUPLICATE_DATA'];
    }

    public function testEditDuplicateCodeIgnoresTheCurrentRecordWhenCheckingTheDatabaseConflict(): void
    {
        $this->login(['ethnics.edit']);
        $this->enableCsrfToken();
        $query = $this->expectVisibleQuery(1, 1);
        $query->method('first')->willReturn($this->existingEthnic());
        $exception = new PDOException('Internal duplicate key details');
        $exception->errorInfo = ['23000', 1062, 'Internal duplicate key details'];
        $this->ethnics->expects(self::once())->method('save')->willThrowException($exception);
        $this->ethnics->expects(self::once())->method('hasCodeCollision')->with('02', 7)->willReturn(true);

        $this->put('/ethnics/edit/7', ['code' => '02']);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->json()['error_code']);
        $this->assertResponseNotContains('Internal duplicate key details');
    }

    public function testDatabaseFailureDoesNotLeakDetails(): void
    {
        $this->login(['ethnics.create']);
        $this->enableCsrfToken();
        $this->ethnics->expects(self::once())->method('save')->willThrowException(new PDOException('Internal database details'));

        $this->post('/ethnics/add', ['code' => '01', 'name' => 'Mẫu']);
        $this->assertResponseCode(500);
        self::assertSame('INTERNAL_ERROR', $this->json()['error_code']);
        $this->assertResponseNotContains('Internal database details');
    }

    private function expectVisibleQuery(int $reads, int $locks): SelectQuery&MockObject
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('where')->with(['Ethnics.id' => 7])->willReturnSelf();
        $query->expects(self::exactly($locks))->method('useWriteRole')->willReturnSelf();
        $query->expects(self::exactly($locks))->method('epilog')->with('FOR UPDATE')->willReturnSelf();
        $this->ethnics->expects(self::exactly($reads))->method('find')->with('visible')->willReturn($query);

        return $query;
    }

    private function existingEthnic(): Ethnic
    {
        return new Ethnic([
            'id' => 7, 'code' => '01', 'name' => 'Mẫu', 'description' => null,
            'order_no' => 3, 'is_deleted' => false, 'created_by' => 1, 'modified_by' => null,
            'created' => new DateTime('2026-01-01 00:00:00'), 'modified' => null,
        ], ['guard' => false, 'markNew' => false, 'markClean' => true]);
    }

    private function mockPermissionTable(string $alias, Connection $connection): Table
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('select')->willReturnSelf();
        $query->method('innerJoin')->willReturnSelf();
        $permission = null;
        $query->method('where')->willReturnCallback(
            static function (array $conditions) use ($query, &$permission): SelectQuery {
                $permission = $conditions['Permissions.code'] ?? null;

                return $query;
            },
        );
        $query->method('first')->willReturnCallback(
            function () use ($alias, &$permission): ?Entity {
                if ($alias === 'UserRoles' && in_array($permission, $this->permissions, true)) {
                    return new Entity(['role_id' => 1]);
                }

                return null;
            },
        );

        $table = $this->getMockBuilder(Table::class)
            ->setConstructorArgs([['alias' => $alias, 'connection' => $connection]])
            ->onlyMethods(['find'])->getMock();
        $table->method('find')->willReturn($query);

        return $table;
    }

    private function login(array $permissions, int|string $actorId = self::ACTOR_ID): void
    {
        $this->permissions = $permissions;
        $this->session(['Auth' => ['id' => $actorId]]);
    }

    private function json(): array
    {
        self::assertStringContainsString('application/json', $this->_response->getHeaderLine('Content-Type'));

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class EthnicsTestApplication extends Application
{
    public function __construct(
        string $configDir,
        private readonly TableLocator $tables,
        private readonly EthnicsTable $ethnics,
    ) {
        parent::__construct($configDir);
    }

    public function bootstrap(): void
    {
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        FactoryLocator::add('Table', $this->tables);
    }

    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        return new AuthorizationService(new MapResolver([
            $this->ethnics::class => new EthnicsTablePolicy(),
        ]));
    }
}
