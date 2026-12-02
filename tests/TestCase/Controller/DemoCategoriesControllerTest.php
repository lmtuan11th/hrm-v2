<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\DemoCategory;
use App\Model\Table\DemoCategoriesTable;
use App\Model\Table\UsersTable;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Schema\Collection;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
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

/** Kiểm thử routing, middleware và marshalling thật với ORM được mô phỏng ở bước truy vấn và lưu. */
class DemoCategoriesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    private const ACTOR_ID = PHP_INT_SIZE >= 8 ? 2147483648 : 3;

    private DemoCategoriesTable&MockObject $categories;

    /**
     * @var list<string>
     */
    private array $grantedPermissions = [];

    private bool $demoPermissionExists = true;

    private bool $administrator = false;

    /** @var list<string> */
    private array $availableTables = ['demo_categories'];

    protected function setUp(): void
    {
        parent::setUp();

        $connection = $this->createMock(Connection::class);
        $schema = $this->createMock(Collection::class);
        $schema->method('listTablesWithoutViews')->willReturnCallback(fn(): array => $this->availableTables);
        $connection->method('getSchemaCollection')->willReturn($schema);
        $connection->method('getWriteDriver')->willReturn(new Mysql());
        $connection->method('transactional')->willReturnCallback(
            static fn(Closure $operation): mixed => $operation($connection),
        );
        $this->categories = $this->getMockBuilder(DemoCategoriesTable::class)
            ->setConstructorArgs([['alias' => 'DemoCategories', 'connection' => $connection, 'entityClass' => DemoCategory::class]])
            ->onlyMethods(['find', 'save'])
            ->getMock();
        $this->categories->setSchema([
            'id' => ['type' => 'integer'],
            'code' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'description' => ['type' => 'string', 'null' => true],
            'order_no' => ['type' => 'integer'],
            'is_active' => ['type' => 'boolean'],
            'is_deleted' => ['type' => 'boolean'],
            'created_by' => ['type' => 'integer'],
            'modified_by' => ['type' => 'integer'],
            'created' => ['type' => 'datetime'],
            'modified' => ['type' => 'datetime', 'null' => true],
        ]);

        $users = $this->getMockBuilder(UsersTable::class)
            ->setConstructorArgs([['alias' => 'Users', 'connection' => $connection]])
            ->onlyMethods(['find', 'exists'])
            ->getMock();
        $users->setSchema(['id' => ['type' => 'integer']]);
        $userQuery = $this->createMock(SelectQuery::class);
        $userQuery->method('select')->willReturnSelf();
        $userQuery->method('where')->willReturnSelf();
        $userQuery->method('enableHydration')->willReturnSelf();
        $userQuery->method('first')->willReturn(new Entity(['id' => self::ACTOR_ID]));
        $users->method('find')->willReturn($userQuery);
        $users->method('exists')->willReturn(true);
        $locator = (new TableLocator())->allowFallbackClass(false);
        $locator->set('DemoCategories', $this->categories);
        $locator->set('Users', $users);
        $locator->set('UserRoles', $this->permissionTable('UserRoles', $connection));
        $locator->set('UserPermissions', $this->permissionTable('UserPermissions', $connection));
        $permissions = $this->createMock(Table::class);
        $permissions->method('exists')->with(['code' => 'demo_categories.view'])
            ->willReturnCallback(fn(): bool => $this->demoPermissionExists);
        $locator->set('Permissions', $permissions);
        $this->configApplication(DemoCategoriesTestApplication::class, [CONFIG, $locator, $this->categories]);
    }

    public function testApiSessionExpiryReturnsJsonAndHtmlIndexKeepsRedirect(): void
    {
        $this->categories->expects(self::never())->method('find');
        $this->get('/demo-categories/get-demo-categories');
        $this->assertResponseCode(401);
        self::assertSame('UNAUTHENTICATED', $this->json()['error_code']);
        $this->assertHeader('Cache-Control', 'no-store');

        $this->get('/demo-categories');
        $this->assertResponseCode(302);
        self::assertStringContainsString('/users/login', $this->_response->getHeaderLine('Location'));
    }

    public function testMethodAndCsrfErrorsKeepTheApiEnvelope(): void
    {
        $this->login(['demo_categories.create']);
        $this->categories->expects(self::never())->method('save');
        $this->get('/demo-categories/add');
        $this->assertResponseCode(405);
        self::assertSame('POST', $this->_response->getHeaderLine('Allow'));
        self::assertSame('METHOD_NOT_ALLOWED', $this->json()['error_code']);

        $this->post('/demo-categories/add', ['code' => 'DOCS', 'name' => 'Tài liệu']);
        $this->assertResponseCode(403);
        self::assertSame('FORBIDDEN', $this->json()['error_code']);
    }

    public function testReadOnlyUserCannotWriteThroughApi(): void
    {
        $this->login(['demo_categories.view']);
        $this->enableCsrfToken();
        $this->categories->expects(self::never())->method('find');
        $this->categories->expects(self::never())->method('save');

        $this->get('/demo-categories');
        $this->assertResponseOk();
        $this->assertResponseContains('href="/demo-categories"');
        $this->assertResponseNotContains('data-crud-action="add"');

        $this->post('/demo-categories/add', ['code' => 'DOCS', 'name' => 'Tài liệu']);
        $this->assertResponseCode(403);
        $this->put('/demo-categories/edit/7', ['name' => 'Tài liệu nội bộ']);
        $this->assertResponseCode(403);
        $this->delete('/demo-categories/delete/7');
        $this->assertResponseCode(403);
        self::assertSame('FORBIDDEN', $this->json()['error_code']);
    }

    public function testIndexRendersCommonElementsAndScopedUrls(): void
    {
        $this->login(['demo_categories.view', 'demo_categories.create', 'demo_categories.delete']);
        $this->configRequest(['environment' => ['PHP_SELF' => '/starter/index.php']]);
        $this->get('http://localhost/starter/demo-categories');

        $this->assertResponseOk();
        $this->assertResponseContains('class="crud-page-header"');
        $this->assertResponseNotContains('class="page-header"');
        $this->assertResponseContains('data-crud-action="add"');
        $this->assertResponseContains('id="formSearchDemoCategories"');
        $this->assertResponseContains('id="modalDemoCategory"');
        $this->assertResponseContains('"delete":true');
        $this->assertResponseContains('href="/starter/demo-categories"');
        $body = (string)$this->_response->getBody();
        self::assertSame(1, preg_match('/id="demoCategoriesConfig">\s*(.+?)\s*<\/script>/s', $body, $matches));
        $config = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('/starter/demo-categories/get-demo-categories', $config['api']['list']);
    }

    /** @param list<string> $availableTables */
    #[DataProvider('missingMenuRequirements')]
    public function testSidebarHidesDemoWhenARequirementIsMissing(bool $permissionExists, array $availableTables): void
    {
        $this->demoPermissionExists = $permissionExists;
        $this->availableTables = $availableTables;
        $this->administrator = true;
        $this->login([]);

        $this->get('/demo-categories');

        $this->assertResponseOk();
        $this->assertResponseNotContains('href="/demo-categories"');
    }

    public static function missingMenuRequirements(): iterable
    {
        yield 'permission missing' => [false, ['demo_categories']];
        yield 'table missing' => [true, []];
    }

    public function testSearchRetainsZeroAndRejectsInvalidStatus(): void
    {
        $this->login(['demo_categories.view']);
        $query = $this->createMock(SelectQuery::class);
        $query->method('select')->willReturnSelf();
        $query->method('enableHydration')->willReturnSelf();
        $query->method('toArray')->willReturn([[
            'id' => 7, 'code' => 'DOCS', 'name' => 'Tài liệu', 'description' => null,
            'order_no' => 0, 'is_active' => false, 'created' => new DateTime('2026-01-01 00:00:00'),
        ]]);
        $this->categories->expects(self::once())->method('find')->willReturnCallback(
            static function (string $finder, mixed ...$options) use ($query): SelectQuery {
                self::assertSame('search', $finder);
                self::assertSame(['keyword' => 'DOCS', 'is_active' => '0'], $options['filters']);

                return $query;
            },
        );

        $this->get('/demo-categories/get-demo-categories?keyword=DOCS&is_active=0');
        $this->assertResponseOk();
        self::assertSame(0, $this->json()['data'][0]['is_active']);
        $this->get('/demo-categories/get-demo-categories?is_active=2');
        $this->assertResponseCode(400);
        $this->get('/demo-categories/get-demo-categories?is_active[]=0');
        $this->assertResponseCode(400);
    }

    public function testAddUsesDefaultsAndServerOwnedAudit(): void
    {
        $this->login(['demo_categories.create']);
        $this->enableCsrfToken();
        $saved = null;
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (DemoCategory $category) use (&$saved): DemoCategory {
                $saved = clone $category;

                return $category->set('id', 7);
            },
        );

        $this->post('/demo-categories/add', [
            'code' => "\u{2003}DOCS\u{00A0}", 'name' => " Tài liệu\u{3000}", 'description' => " \u{FEFF}\u{00A0}",
            'id' => 99, 'created_by' => 99, 'modified_by' => 99, 'is_deleted' => 1,
        ]);
        $this->assertResponseOk();
        self::assertSame(['id' => 7], $this->json()['data']);
        self::assertInstanceOf(DemoCategory::class, $saved);
        self::assertSame('DOCS', $saved->code);
        self::assertSame('Tài liệu', $saved->name);
        self::assertNull($saved->description);
        self::assertSame(0, $saved->order_no);
        self::assertTrue($saved->is_active);
        self::assertFalse($saved->is_deleted);
        self::assertSame(self::ACTOR_ID, $saved->created_by);
        self::assertSame(self::ACTOR_ID, $saved->modified_by);
        self::assertNull($saved->get('id'));
    }

    public function testInvalidWriteFieldsReturn422WithoutSaving(): void
    {
        $this->login(['demo_categories.create']);
        $this->enableCsrfToken();
        $this->categories->expects(self::never())->method('save');

        $this->post('/demo-categories/add', [
            'code' => ['DOCS'], 'name' => "\u{00A0}", 'order_no' => '-1', 'is_active' => '2',
        ]);
        $this->assertResponseCode(422);
        $error = $this->json();
        self::assertSame('VALIDATION_FAILED', $error['error_code']);
        foreach (['code', 'name', 'order_no', 'is_active'] as $field) {
            self::assertArrayHasKey($field, $error['errors']);
        }
    }

    public function testListShapedAndMalformedJsonReturnBadRequest(): void
    {
        $this->login(['demo_categories.create']);
        $token = (new CsrfProtectionMiddleware())->createToken();
        $this->cookie('csrfToken', $token);
        $this->configRequest(['headers' => ['Content-Type' => 'application/json', 'X-CSRF-Token' => $token]]);
        $this->categories->expects(self::never())->method('save');

        $this->post('/demo-categories/add', '[{"code":"DOCS","name":"Tài liệu"}]');
        $this->assertResponseCode(400);
        self::assertSame('BAD_REQUEST', $this->json()['error_code']);

        $this->configRequest(['headers' => ['Content-Type' => 'application/json', 'X-CSRF-Token' => $token]]);
        $this->post('/demo-categories/add', '{"code":');
        $this->assertResponseCode(400);
        self::assertSame('BAD_REQUEST', $this->json()['error_code']);
    }

    public function testPartialEditPreservesOmittedFields(): void
    {
        $this->login(['demo_categories.edit']);
        $this->enableCsrfToken();
        $this->expectVisibleCategory($this->existingCategory(), lockCount: 1);
        $saved = null;
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (DemoCategory $category) use (&$saved): DemoCategory {
                $saved = $category;

                return $category;
            },
        );

        $this->put('/demo-categories/edit/7', ['is_active' => 0, 'order_no' => 0]);
        $this->assertResponseOk();
        self::assertInstanceOf(DemoCategory::class, $saved);
        self::assertSame('DOCS', $saved->code);
        self::assertSame('Tài liệu', $saved->name);
        self::assertSame('Mô tả hiện có', $saved->description);
        self::assertSame(0, $saved->order_no);
        self::assertFalse($saved->is_active);
        self::assertSame(1, $saved->created_by);
        self::assertSame(self::ACTOR_ID, $saved->modified_by);
    }

    public function testWhitelistedDetailAndMalformedId(): void
    {
        $this->login(['demo_categories.view']);
        $this->expectVisibleCategory($this->existingCategory());
        $this->get('/demo-categories/view/7');
        $this->assertResponseOk();
        self::assertSame(
            ['id', 'code', 'name', 'description', 'order_no', 'is_active', 'created', 'modified'],
            array_keys($this->json()['data']),
        );

        $this->get('/demo-categories/view/0');
        $this->assertResponseCode(400);
    }

    public function testNotVisibleCategoryReturnsNotFound(): void
    {
        $this->login(['demo_categories.view', 'demo_categories.edit', 'demo_categories.delete']);
        $this->enableCsrfToken();
        $this->expectVisibleCategory(null, count: 3, lockCount: 2);
        $this->categories->expects(self::never())->method('save');

        $this->get('/demo-categories/view/7');
        $this->assertResponseCode(404);
        $this->put('/demo-categories/edit/7', ['name' => 'Tài liệu nội bộ']);
        $this->assertResponseCode(404);
        $this->delete('/demo-categories/delete/7');
        $this->assertResponseCode(404);
    }

    public function testEditWithOnlyServerFieldsReturnsBadRequest(): void
    {
        $this->login(['demo_categories.edit']);
        $this->enableCsrfToken();
        $this->expectVisibleCategory($this->existingCategory(), lockCount: 1);
        $this->categories->expects(self::never())->method('save');

        $this->put('/demo-categories/edit/7', ['is_deleted' => 1]);
        $this->assertResponseCode(400);
    }

    #[DataProvider('duplicatePaths')]
    public function testDuplicateRuleAndDatabaseConstraintReturnTheSameError(bool $fromDatabase): void
    {
        $this->login(['demo_categories.create']);
        $this->enableCsrfToken();
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (DemoCategory $category) use ($fromDatabase): bool {
                if ($fromDatabase) {
                    $exception = new PDOException('Internal database error');
                    $exception->errorInfo = ['23000', 1062, "Duplicate entry for key 'demo_categories.uq_demo_categories_code'"];
                    throw $exception;
                }

                $category->setError('code', ['uniqueCode' => 'Duplicate']);

                return false;
            },
        );

        $this->post('/demo-categories/add', ['code' => 'DOCS', 'name' => 'Tài liệu']);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->json()['error_code']);
        self::assertArrayHasKey('uniqueCode', $this->json()['errors']['code']);
        $this->assertResponseNotContains('Internal database error');
    }

    public static function duplicatePaths(): iterable
    {
        yield 'rule' => [false];
        yield 'database constraint' => [true];
    }

    public function testDuplicateValueMatchingIndexNameDoesNotMislabelOtherConstraint(): void
    {
        $this->login(['demo_categories.create']);
        $this->enableCsrfToken();
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (): never {
                $exception = new PDOException('Internal database error');
                $exception->errorInfo = ['23000', 1062, "Duplicate entry 'uq_demo_categories_code' for key 'another_key'"];
                throw $exception;
            },
        );

        $this->post('/demo-categories/add', ['code' => 'DOCS', 'name' => 'uq_demo_categories_code']);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_DATA', $this->json()['error_code']);
        $this->assertResponseNotContains('another_key');
    }

    public function testCategoryIsSoftDeletedWithAudit(): void
    {
        $this->login(['demo_categories.delete']);
        $this->enableCsrfToken();
        $this->expectVisibleCategory($this->existingCategory(), lockCount: 1);
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (DemoCategory $category): DemoCategory {
                self::assertSame(7, $category->id);
                self::assertTrue($category->is_deleted);
                self::assertSame(1, $category->created_by);
                self::assertSame(self::ACTOR_ID, $category->modified_by);

                return $category;
            },
        );

        $this->delete('/demo-categories/delete/7');
        $this->assertResponseOk();
    }

    public function testNoViewPermissionDeniesIndexAndReads(): void
    {
        $this->login(['demo_categories.create']);
        $this->categories->expects(self::never())->method('find');

        $this->get('/demo-categories');
        $this->assertResponseCode(403);
        $this->get('/demo-categories/get-demo-categories');
        $this->assertResponseCode(403);
        self::assertSame('FORBIDDEN', $this->json()['error_code']);
        $this->get('/demo-categories/view/7');
        $this->assertResponseCode(403);
    }

    public function testReadOnlyPageHasNoWriteControls(): void
    {
        $this->login(['demo_categories.view']);
        $this->get('/demo-categories');

        $this->assertResponseOk();
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->assertResponseContains('"create":false,"edit":false,"delete":false');
    }

    public function testPartialEditClearsDescriptionToNull(): void
    {
        $this->login(['demo_categories.edit']);
        $this->enableCsrfToken();
        $this->expectVisibleCategory($this->existingCategory(), lockCount: 1);
        $this->categories->expects(self::once())->method('save')->willReturnCallback(
            static function (DemoCategory $category): DemoCategory {
                self::assertNull($category->description);
                self::assertSame('DOCS', $category->code);

                return $category;
            },
        );

        $this->put('/demo-categories/edit/7', ['description' => "\u{00A0}  "]);
        $this->assertResponseOk();
    }

    public function testUnexpectedPersistenceFailureReturnsSafeJson(): void
    {
        $this->login(['demo_categories.create']);
        $this->enableCsrfToken();
        $this->categories->expects(self::once())->method('save')->willThrowException(
            new PDOException('Internal database details'),
        );

        $this->post('/demo-categories/add', ['code' => 'DOCS', 'name' => 'Tài liệu']);
        $this->assertResponseCode(500);
        self::assertSame('INTERNAL_ERROR', $this->json()['error_code']);
        $this->assertResponseNotContains('Internal database details');
    }

    private function expectVisibleCategory(?DemoCategory $category, int $count = 1, int $lockCount = 0): void
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('where')->with(['DemoCategories.id' => 7])->willReturnSelf();
        $query->expects(self::exactly($lockCount))->method('useWriteRole')->willReturnSelf();
        $query->expects(self::exactly($lockCount))->method('epilog')->with('FOR UPDATE')->willReturnSelf();
        $query->method('first')->willReturn($category);
        $this->categories->expects(self::exactly($count))->method('find')->with('visible')->willReturn($query);
    }

    private function existingCategory(): DemoCategory
    {
        return new DemoCategory([
            'id' => 7, 'code' => 'DOCS', 'name' => 'Tài liệu', 'description' => 'Mô tả hiện có',
            'order_no' => 5, 'is_active' => true, 'is_deleted' => false, 'created_by' => 1,
            'created' => new DateTime('2026-01-01 00:00:00'), 'modified' => null,
        ], ['guard' => false, 'markNew' => false, 'markClean' => true]);
    }

    private function permissionTable(string $alias, Connection $connection): Table
    {
        $query = $this->createMock(SelectQuery::class);
        $query->method('select')->willReturnSelf();
        $query->method('innerJoin')->willReturnSelf();
        $permissionCode = null;
        $checkingAdministrator = false;
        $query->method('where')->willReturnCallback(
            static function (array $conditions) use ($query, &$permissionCode, &$checkingAdministrator): SelectQuery {
                $permissionCode = $conditions['Permissions.code'] ?? null;
                $checkingAdministrator = ($conditions['Roles.code'] ?? null) === 'ADMIN';

                return $query;
            },
        );
        $query->method('first')->willReturnCallback(function () use ($alias, &$permissionCode, &$checkingAdministrator): ?Entity {
            if ($alias === 'UserRoles' && (
                ($checkingAdministrator && $this->administrator)
                || in_array($permissionCode, $this->grantedPermissions, true)
            )) {
                return new Entity(['role_id' => 1]);
            }

            return null;
        });

        $table = $this->getMockBuilder(Table::class)
            ->setConstructorArgs([['alias' => $alias, 'connection' => $connection]])
            ->onlyMethods(['find'])
            ->getMock();
        $table->method('find')->willReturn($query);

        return $table;
    }

    /** @param list<string> $permissions */
    private function login(array $permissions): void
    {
        $this->grantedPermissions = $permissions;
        $this->session(['Auth' => ['id' => self::ACTOR_ID]]);
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        self::assertStringContainsString('application/json', $this->_response->getHeaderLine('Content-Type'));

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}
