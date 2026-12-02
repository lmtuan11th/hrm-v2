<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Model\Table\EmployeeLevelsTable;
use App\Model\Table\UsersTable;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\Policy\MapResolver;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Entity;
use Cake\ORM\Locator\TableLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\Utility\Inflector;
use Closure;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ServerRequestInterface;

final class MasterDataBatchOneTest extends TestCase
{
    use IntegrationTestTrait;

    private array $permissions = [];

    public static function catalogs(): iterable
    {
        yield 'Religions' => ['Religions', 'religions', 'religion_name', ['order_number' => 'integer']];
        yield 'Educations' => [
            'Educations',
            'educations',
            'education_name',
            ['order_no' => 'integer', 'graduation_id' => 'integer'],
            'graduationOptions',
        ];
        yield 'Graduations' => ['Graduations', 'graduations', 'graduation_name', ['order_number' => 'integer']];
        yield 'LaborTypes' => ['LaborTypes', 'labor_types', 'labor_type_name', []];
        yield 'LaborForms' => [
            'LaborForms',
            'labor_forms',
            'labor_form_name',
            ['job_title_id' => 'integer', 'bonus_rate' => 'decimal'],
            'jobTitleOptions',
        ];
        yield 'ReasonResigns' => ['ReasonResigns', 'reason_resigns', 'reason_resign_name', []];
        yield 'EmployeeLevels' => [
            'EmployeeLevels',
            'employee_levels',
            'employee_level_name',
            ['salary_range_from' => 'decimal', 'salary_range_to' => 'decimal', 'bonus_rate' => 'decimal'],
        ];
        yield 'EmployeeGroups' => ['EmployeeGroups', 'employee_groups', 'employee_group_name', []];
        yield 'EmployeeTypes' => ['EmployeeTypes', 'employee_types', 'employee_type_name', ['bonus_rate' => 'decimal']];
    }

    public static function batchTwoCatalogs(): iterable
    {
        yield 'JobTitles' => [
            'JobTitles', 'job_titles', 'job_title_name', [
                'job_title_name_en' => 'string',
                'job_title_name_ins' => 'string',
                'position_id' => 'integer',
                'employee_type_id' => 'integer',
                'employee_group_id' => 'integer',
                'employee_level_id' => 'integer',
                'labor_form_id' => 'integer',
                'labor_type_id' => 'integer',
                'payroll_table_id' => 'integer',
                'payroll_group_id' => 'integer',
                'cost_center_id' => 'integer',
                'att_grade_type_id' => 'integer',
                'annual_leave_days' => 'decimal',
                'bonus_rate' => 'decimal',
                'max_ins_accident' => 'decimal',
                'color_type' => 'string',
                'style' => 'string',
                'is_assign_uniform' => 'boolean',
                'probation_days' => 'integer',
                'headcount' => 'integer',
            ], 'formOptions',
        ];
        yield 'Positions' => [
            'Positions', 'positions', 'position_name', [
                'position_name_en' => 'string',
                'position_name_ins' => 'string',
                'annual_leave_days' => 'decimal',
                'is_sign_nda' => 'boolean',
                'att_grade_type_id' => 'integer',
                'payroll_group_id' => 'integer',
                'salary_rank_id' => 'integer',
                'salary_rank_detail_id' => 'integer',
            ], 'formOptions',
        ];
        yield 'Regions' => [
            'Regions', 'regions', 'region_name', [
                'order_number' => 'integer',
            ],
        ];
        yield 'RewardTypes' => [
            'RewardTypes', 'reward_types', 'reward_type_name', [], null, true,
        ];
        yield 'DisciplineTypes' => [
            'DisciplineTypes', 'discipline_types', 'discipline_type_name', [], null, true,
        ];
        yield 'FaultTypes' => [
            'FaultTypes', 'fault_types', 'fault_type_name', [], null, true,
        ];
        yield 'ContractTypes' => [
            'ContractTypes', 'contract_types', 'contract_type_name', [
                'contract_type' => 'string',
                'duration_month' => 'decimal',
                'is_social_ins' => 'boolean',
                'is_health_ins' => 'boolean',
                'is_un_employ_ins' => 'boolean',
                'next_contract_id' => 'integer',
                'day_expire_warning' => 'integer',
                'export_id' => 'integer',
            ], 'formOptions', false, false,
        ];
        yield 'AppContractTypes' => [
            'AppContractTypes', 'app_contract_types', 'app_contract_type_name', [
                'export_id' => 'integer',
            ], null, false, false,
        ];
    }

    #[DataProvider('catalogs')]
    #[DataProvider('batchTwoCatalogs')]
    public function testIndependentRoutesProtectWritesAndPreserveFields(
        string $alias,
        string $prefix,
        string $name,
        array $extraFields,
        ?string $optionsMethod = null,
        bool $signedAndUnique = false,
        bool $hasDuplicateRule = true,
    ): void {
        $connection = $this->createMock(Connection::class);
        $connection->method('getWriteDriver')->willReturn(new Mysql());
        $connection->method('transactional')->willReturnCallback(
            static fn(Closure $operation): mixed => $operation($connection),
        );

        $tableClass = 'App\\Model\\Table\\' . $alias . 'Table';
        $methods = ['find', 'save', 'isReferenced'];
        if ($optionsMethod !== null) {
            $methods[] = $optionsMethod;
        }
        if ($signedAndUnique) {
            $methods[] = 'hasCodeCollision';
        }
        $entityClass = 'App\\Model\\Entity\\' . Inflector::singularize($alias);
        $table = $this->getMockBuilder($tableClass)
            ->setConstructorArgs([['alias' => $alias, 'connection' => $connection, 'entityClass' => $entityClass]])
            ->onlyMethods($methods)
            ->getMock();
        $schema = $this->schema($name, $extraFields);
        $schema['id']['unsigned'] = !$signedAndUnique;
        $schema['is_deleted']['null'] = !$signedAndUnique;
        $table->setSchema($schema);
        $undeleted = $signedAndUnique ? false : null;
        $active = new $entityClass([
            'id' => 7, 'code' => '01', $name => 'Tên cũ',
            'description' => null, 'is_deleted' => $undeleted, 'created_by' => 'legacy',
        ], ['guard' => false, 'markNew' => false, 'markClean' => true]);
        $query = $this->createMock(SelectQuery::class);
        $query->method('where')->willReturnSelf();
        $query->method('select')->willReturnSelf();
        $query->method('enableHydration')->willReturnSelf();
        $query->method('useWriteRole')->willReturnSelf();
        $query->method('epilog')->with('FOR UPDATE')->willReturnSelf();
        $query->method('toArray')->willReturn([['id' => 7, 'code' => '01', $name => 'Tên cũ']]);
        $query->method('first')->willReturn($active);
        $table->method('find')->willReturn($query);
        $table->method('isReferenced')->willReturnOnConsecutiveCalls(true, false);
        if ($signedAndUnique) {
            $table->expects(self::once())->method('hasCodeCollision')->with('duplicate', null)->willReturn(true);
        }
        if ($optionsMethod !== null) {
            $option = ['id' => 11, 'name' => 'Lựa chọn mẫu'];
            $options = $optionsMethod === 'formOptions'
                ? [array_key_first($extraFields) => [$option]]
                : [$option];
            $table->method($optionsMethod)->willReturn($options);
        }
        $table->expects(self::exactly($hasDuplicateRule ? 4 : 3))->method('save')->willReturnCallback(
            static function (Entity $item) use ($name, $signedAndUnique): Entity|false {
                self::assertSame(19, $item->get('modified_by'));
                if ($item->get('code') === 'duplicate') {
                    if ($signedAndUnique) {
                        $duplicate = new PDOException('Duplicate entry');
                        $duplicate->errorInfo = ['23000', 1062, 'Duplicate entry'];
                        throw $duplicate;
                    }
                    $item->setError('code', ['uniqueCode' => 'Trùng mã']);

                    return false;
                }
                if ($item->isNew()) {
                    self::assertNull($item->get('id'));
                    self::assertSame(19, $item->get('created_by'));
                    self::assertFalse($item->get('is_deleted'));
                    self::assertNull($item->get('export_id'));

                    return $item->set('id', 8);
                }

                self::assertSame(7, $item->get('id'));
                self::assertSame('01', $item->get('code'));
                self::assertSame('Tên mới', $item->get($name));
                self::assertNull($item->get('description'));
                self::assertSame('legacy', $item->get('created_by'));

                return $item;
            },
        );
        $this->configureCatalog($alias, $connection, $table);

        $root = '/' . str_replace('_', '-', $prefix);
        $list = $root . '/get-' . str_replace('_', '-', $prefix);
        $this->session(['Auth' => ['id' => 19]]);
        $this->get($list);
        $this->assertResponseCode(403);
        if ($optionsMethod !== null) {
            $this->get($root . '/get-options');
            $this->assertResponseCode(403);
        }
        $this->permissions = [$prefix . '.view'];
        $this->get($root);
        $this->assertResponseOk();
        $this->assertResponseContains('id="grid' . $alias . '"');
        $this->assertResponseContains('href="' . $root . '"');
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->get($list . '?keyword=0');
        $this->assertResponseOk();
        self::assertSame('Tên cũ', $this->body()['data'][0][$name]);
        if ($optionsMethod !== null) {
            $this->get($root . '/get-options');
            $this->assertResponseOk();
            self::assertSame($options, $this->body()['data']);
        }
        $this->get($root . '/view/' . ($signedAndUnique ? '2147483648' : '4294967296'));
        $this->assertResponseCode(400);
        $this->get($root . '/view/7');
        $this->assertResponseOk();
        self::assertArrayNotHasKey('created_by', $this->body()['data']);
        $this->enableCsrfToken();
        $this->post($root . '/add', ['code' => '01', $name => 'Mẫu']);
        $this->assertResponseCode(403);
        $this->put($root . '/edit/7', [$name => 'Mẫu']);
        $this->assertResponseCode(403);
        $this->delete($root . '/delete/7');
        $this->assertResponseCode(403);

        $this->permissions = array_map(static fn(string $action): string => $prefix . '.' . $action, [
            'view', 'create', 'edit', 'delete',
        ]);
        $this->post($root . '/add', ['code' => '01']);
        $this->assertResponseCode(422);
        if ($hasDuplicateRule) {
            $this->post($root . '/add', ['code' => 'duplicate', $name => 'Mẫu']);
            $this->assertResponseCode(409);
            self::assertSame('DUPLICATE_CODE', $this->body()['error_code']);
        }
        $this->post($root . '/add', [
            'code' => '0', $name => 'Mẫu', 'id' => 99, 'created_by' => 'forged', 'is_deleted' => 1, 'export_id' => 99,
        ]);
        $this->assertResponseOk();
        self::assertSame(8, $this->body()['data']['id']);
        $this->put($root . '/edit/7', [$name => 'Tên mới']);
        $this->assertResponseOk();
        $this->delete($root . '/delete/7');
        $this->assertResponseCode(422);
        self::assertSame($undeleted, $active->get('is_deleted'));
        $this->delete($root . '/delete/7');
        $this->assertResponseOk();
        self::assertTrue($active->get('is_deleted'));
    }

    #[DataProvider('catalogs')]
    public function testFindersAndValidationUseTheCatalogSchema(
        string $alias,
        string $prefix,
        string $name,
        array $extraFields,
        ?string $optionsMethod = null,
    ): void {
        $tableClass = 'App\\Model\\Table\\' . $alias . 'Table';
        $table = new $tableClass(['connection' => new Connection(['driver' => new Mysql()])]);
        $table->setSchema($this->schema($name, $extraFields));
        self::assertSame($prefix, $table->getTable());
        self::assertSame($name, $table->getDisplayField());
        self::assertSame('id', $table->getPrimaryKey());
        $query = $table->find('search', keyword: '0%')->select(['id']);
        $sql = $query->sql();
        self::assertStringContainsString('(' . $alias . '.is_deleted) IS NULL', $sql);
        self::assertStringContainsString($alias . '.id DESC', $sql);
        self::assertContains('%0\\%%', array_column($query->getValueBinder()->bindings(), 'value'));
        self::assertArrayHasKey('code', $table->getValidator()->validate(['code' => str_repeat('0', 33)]));
        $entity = $table->newEntity(['code' => ' 0 ', $name => ' Mẫu ', 'description' => '', 'created_by' => 'forged']);
        self::assertInstanceOf('App\\Model\\Entity\\' . Inflector::singularize($alias), $entity);
        self::assertSame('0', $entity->get('code'));
        self::assertSame('Mẫu', $entity->get($name));
        self::assertNull($entity->get('description'));
        self::assertNull($entity->get('created_by'));
        if (isset($extraFields['bonus_rate'])) {
            $maximumFraction = $alias === 'LaborForms' ? '0.1234' : '0.123456';
            $bonus = $table->newEntity(['code' => '01', $name => 'Mẫu', 'bonus_rate' => $maximumFraction]);
            self::assertSame($maximumFraction, $bonus->get('bonus_rate'));
            self::assertArrayHasKey('bonus_rate', $table->getValidator()->validate(['bonus_rate' => $maximumFraction . '1']));
        }
        if ($optionsMethod !== null) {
            $association = $table->getAssociation($alias === 'Educations' ? 'Graduations' : 'JobTitles');
            self::assertSame($alias === 'Educations' ? 'graduation_id' : 'job_title_id', $association->getForeignKey());
            if ($alias === 'LaborForms') {
                $locator = (new TableLocator())->allowFallbackClass(false);
                $locator->setConfig('JobTitles', ['connection' => $table->getConnection()]);
                $association->setTableLocator($locator);
                self::assertSame('job_titles', $association->getTarget()->getTable());
                self::assertSame($table->getConnection(), $association->getTarget()->getConnection());
            }
        }
    }

    public function testEmployeeLevelSalaryRangeUsesExactDecimals(): void
    {
        $table = $this->getMockBuilder(EmployeeLevelsTable::class)
            ->setConstructorArgs([[
                'alias' => 'EmployeeLevels',
                'connection' => new Connection(['driver' => new Mysql()]),
            ]])
            ->onlyMethods(['hasCodeCollision'])->getMock();
        $table->method('hasCodeCollision')->willReturn(false);
        $table->setSchema($this->schema('employee_level_name', [
            'salary_range_from' => 'decimal',
            'salary_range_to' => 'decimal',
        ]));
        $row = $table->newEntity([
            'code' => '01',
            'employee_level_name' => 'Mẫu',
            'salary_range_from' => '9007199254740993.00',
            'salary_range_to' => '9007199254740992.99',
        ]);
        self::assertFalse($row->hasErrors());
        self::assertFalse($table->rulesChecker()->check($row, 'create'));
        self::assertArrayHasKey('salary_range_to', $row->getErrors());
    }

    private function schema(string $name, array $extraFields): array
    {
        return [
            'id' => ['type' => 'integer', 'unsigned' => true],
            'code' => ['type' => 'string', 'null' => true],
            $name => ['type' => 'string', 'null' => true],
            'description' => ['type' => 'string', 'null' => true],
            'created_by' => ['type' => 'string', 'null' => true],
            'modified_by' => ['type' => 'string', 'null' => true],
            'created' => ['type' => 'datetime', 'null' => true],
            'modified' => ['type' => 'datetime', 'null' => true],
            'is_deleted' => ['type' => 'boolean', 'null' => true],
            ...array_map(static fn(string $type): array => ['type' => $type, 'null' => true], $extraFields),
        ];
    }

    private function configureCatalog(string $alias, Connection $connection, Table $table): void
    {
        $locator = (new TableLocator())->allowFallbackClass(false);
        $locator->set($alias, $table);
        $users = $this->getMockBuilder(UsersTable::class)
            ->setConstructorArgs([['alias' => 'Users', 'connection' => $connection]])
            ->onlyMethods(['find', 'exists'])->getMock();
        $usersQuery = $this->createMock(SelectQuery::class);
        $usersQuery->method('where')->willReturnSelf();
        $usersQuery->method('first')->willReturn(new Entity(['id' => 19]));
        $users->method('find')->willReturn($usersQuery);
        $users->method('exists')->willReturn(true);
        $locator->set('Users', $users);

        foreach (['UserRoles', 'UserPermissions'] as $permissionAlias) {
            $query = $this->createMock(SelectQuery::class);
            $query->method('innerJoin')->willReturnSelf();
            $query->method('select')->willReturnSelf();
            $code = null;
            $query->method('where')->willReturnCallback(
                static function (array $conditions) use (&$code, $query): SelectQuery {
                    $code = $conditions['Permissions.code'] ?? null;

                    return $query;
                },
            );
            $query->method('first')->willReturnCallback(function () use (&$code, $permissionAlias): ?Entity {
                return $permissionAlias === 'UserRoles' && in_array($code, $this->permissions, true)
                    ? new Entity(['role_id' => 1])
                    : null;
            });
            $permissions = $this->getMockBuilder(Table::class)
                ->setConstructorArgs([['alias' => $permissionAlias, 'connection' => $connection]])
                ->onlyMethods(['find'])->getMock();
            $permissions->method('find')->willReturn($query);
            $locator->set($permissionAlias, $permissions);
        }

        $policyClass = 'App\\Policy\\' . $alias . 'TablePolicy';
        $this->configApplication(MasterDataBatchOneApplication::class, [
            CONFIG, $locator, $table::class, $policyClass,
        ]);
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class MasterDataBatchOneApplication extends Application
{
    public function __construct(
        string $configDir,
        private readonly TableLocator $tables,
        private readonly string $tableClass,
        private readonly string $policyClass,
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
            $this->tableClass => new $this->policyClass(),
        ]));
    }
}
