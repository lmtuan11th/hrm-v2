<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ContractTypesTable;
use App\Model\Table\JobTitlesTable;
use App\Model\Table\PositionsTable;
use App\Model\Table\RewardTypesTable;
use App\Service\OptionService;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Entity;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PhaseFourCatalogTest extends TestCase
{
    public static function references(): iterable
    {
        yield 'JobTitles' => ['JobTitles', 'job_titles', [
            'employees' => 'job_title_id',
            'work_histories' => 'job_title_id',
            'labor_forms' => 'job_title_id',
        ], false];
        yield 'Positions' => ['Positions', 'positions', [
            'employees' => 'position_id',
            'work_histories' => 'position_id',
            'job_titles' => 'position_id',
        ], false];
        yield 'Regions' => ['Regions', 'regions', [
            'org_structures' => 'region_id',
            'provinces' => 'region_id',
        ], false];
        yield 'RewardTypes' => ['RewardTypes', 'reward_types', ['rewards' => 'reward_type_id'], true];
        yield 'DisciplineTypes' => ['DisciplineTypes', 'discipline_types', ['disciplines' => 'discipline_type_id'], true];
        yield 'FaultTypes' => ['FaultTypes', 'fault_types', ['disciplines' => 'fault_type_id'], true];
        yield 'ContractTypes' => ['ContractTypes', 'contract_types', [
            'contracts' => 'contract_type_id',
            'contract_types' => 'next_contract_id',
        ], false];
        yield 'AppContractTypes' => ['AppContractTypes', 'app_contract_types', [
            'appendix_contracts' => 'appendix_contract_type_id',
        ], false];

    }

    #[DataProvider('references')]
    public function testVerifiedReferencesBlockDeletion(
        string $alias,
        string $tableName,
        array $references,
        bool $strictDeletedFlag,
    ): void {
        $connection = $this->isolatedConnection();
        $class = 'App\Model\Table\\' . $alias . 'Table';
        $table = new $class(['connection' => $connection]);
        self::assertSame($tableName, $table->getTable());

        foreach ($references as $target => $foreignKey) {
            $connection->execute("CREATE TABLE $target (id INTEGER, $foreignKey INTEGER, is_deleted INTEGER)");
            $connection->insert($target, ['id' => 1, $foreignKey => 7, 'is_deleted' => 1]);
        }
        self::assertFalse($table->isReferenced(7));

        foreach ($references as $target => $foreignKey) {
            $active = ['id' => 2, $foreignKey => 7, 'is_deleted' => $strictDeletedFlag ? 0 : null];
            $connection->insert($target, $active);
            self::assertTrue($table->isReferenced(7), "$target.$foreignKey");
            $connection->delete($target, ['id' => 2]);
        }
        self::assertFalse($table->isReferenced(7));
    }

    public function testJobTitleOptionsKeepCodeAndParentAndHideDeletedRows(): void
    {
        $connection = $this->isolatedConnection();
        $connection->execute(
            'CREATE TABLE job_titles (id INTEGER, code TEXT, job_title_name TEXT, position_id INTEGER, is_deleted INTEGER)',
        );
        foreach ([
            [1, '005', 'B', 4, null],
            [2, '006', 'A', 4, 0],
            [3, 'D', 'D', 4, 1],
            [4, 'N', 'C', 5, 0],
        ] as [$id, $code, $name, $positionId, $deleted]) {
            $connection->insert('job_titles', [
                'id' => $id, 'code' => $code, 'job_title_name' => $name,
                'position_id' => $positionId, 'is_deleted' => $deleted,
            ]);
        }

        $table = new JobTitlesTable(['connection' => $connection]);
        $options = OptionService::getList($table, 'job_title_name', 'position_id', 4);
        self::assertSame([
            ['id' => 2, 'name' => 'A', 'code' => '006', 'parent_id' => 4],
            ['id' => 1, 'name' => 'B', 'code' => '005', 'parent_id' => 4],
        ], $options);
        self::assertSame(
            [2, 1],
            array_column($table->find('search', positionId: 4)->enableHydration(false)->all()->toArray(), 'id'),
        );
    }

    public function testPhysicalUniquenessKeepsDeletedCodeReserved(): void
    {
        $connection = $this->isolatedConnection();
        $connection->execute('CREATE TABLE reward_types (id INTEGER, code TEXT UNIQUE, is_deleted INTEGER NOT NULL)');
        $connection->insert('reward_types', ['id' => 3, 'code' => '006', 'is_deleted' => 1]);
        $table = new RewardTypesTable(['connection' => $connection]);
        self::assertTrue($table->hasCodeCollision('006', null));
        self::assertFalse($table->hasCodeCollision('006', 3));
        self::assertSame([], $table->find('visible')->all()->toArray());
    }

    public function testJobTitlePrecisionAndFlags(): void
    {
        $table = new JobTitlesTable(['connection' => $this->isolatedConnection()]);
        $validator = $table->getValidator();
        self::assertSame([], $validator->validate([
            'code' => '00', 'job_title_name' => 'Mẫu', 'annual_leave_days' => '9999999999.99',
            'bonus_rate' => '99999999.9999', 'max_ins_accident' => '0.00', 'is_assign_uniform' => '0',
            'position_id' => '4294967295',
        ], true));
        $errors = $validator->validate([
            'annual_leave_days' => '0.001', 'bonus_rate' => '0.00001',
            'max_ins_accident' => '10000000000.00', 'is_assign_uniform' => '3',
            'position_id' => '4294967296',
        ]);
        foreach (['annual_leave_days', 'bonus_rate', 'max_ins_accident', 'is_assign_uniform', 'position_id'] as $field) {
            self::assertArrayHasKey($field, $errors);
        }
    }

    public function testPositionRankMustMatchWhenChangingEitherField(): void
    {
        $connection = $this->isolatedConnection();
        $table = new PositionsTable(['connection' => $connection]);
        $ranks = $this->mockRankTable($connection, 'SalaryRanks');
        $details = $this->mockRankTable($connection, 'SalaryRankDetails');
        $table->getAssociation('SalaryRanks')->setTarget($ranks);
        $table->getAssociation('SalaryRankDetails')->setTarget($details);

        $row = new Entity(['id' => 1, 'salary_rank_id' => 4, 'salary_rank_detail_id' => 8], [
            'markNew' => false, 'markClean' => true,
        ]);
        $row->set('description', 'Giữ ID lịch sử');
        self::assertTrue($table->rulesChecker()->check($row, 'update'));
        $row->set('salary_rank_id', 6);
        self::assertFalse($table->rulesChecker()->check($row, 'update'));
        self::assertArrayHasKey('salary_rank_detail_id', $row->getErrors());
        $row->setError('salary_rank_detail_id', [], true);
        $row->set('salary_rank_detail_id', null);
        self::assertTrue($table->rulesChecker()->check($row, 'update'));
    }

    public function testContractFieldsAndClassificationValidation(): void
    {
        $connection = $this->isolatedConnection();
        $table = new ContractTypesTable(['connection' => $connection]);
        $table->setSchema([
            'code' => 'string', 'contract_type_name' => 'string', 'contract_type' => 'string',
            'duration_month' => 'decimal', 'day_expire_warning' => 'integer',
            'is_social_ins' => 'boolean', 'is_health_ins' => 'boolean', 'export_id' => 'integer',
        ]);
        $row = $table->newEntity([
            'code' => '01', 'contract_type_name' => 'Mẫu', 'contract_type' => 'FixedTerm',
            'duration_month' => '99999999.99', 'day_expire_warning' => '0',
            'is_social_ins' => '0', 'is_health_ins' => null, 'export_id' => '13',
        ]);
        self::assertFalse($row->hasErrors());
        self::assertSame('FixedTerm', $row->get('contract_type'));
        self::assertArrayHasKey('contract_type', $table->getValidator()->validate(['contract_type' => 'LEGACY_CLASS']));
        self::assertSame([], $table->getValidator()->validate(['contract_type' => null], false));
        self::assertSame('99999999.99', $row->get('duration_month'));
        self::assertSame(0, $row->get('day_expire_warning'));
        self::assertFalse($row->get('is_social_ins'));
        self::assertNull($row->get('is_health_ins'));
        self::assertNull($row->get('export_id'));
        self::assertTrue($table->rulesChecker()->check($row, 'create'));
        self::assertArrayHasKey('duration_month', $table->getValidator()->validate(['duration_month' => '0.001']));
        self::assertSame('contract_type_id', $table->getAssociation('Contracts')->getForeignKey());
    }

    private function mockRankTable(Connection $connection, string $alias): Table
    {
        $table = $this->getMockBuilder(Table::class)
            ->setConstructorArgs([['alias' => $alias, 'connection' => $connection]])
            ->onlyMethods(['find'])
            ->getMock();
        $table->method('find')->willReturnCallback(function () use ($alias): SelectQuery {
            $query = $this->createMock(SelectQuery::class);
            $query->method('select')->willReturnSelf();
            $query->method('useWriteRole')->willReturnSelf();
            $query->method('epilog')->with('FOR UPDATE')->willReturnSelf();
            $containsWrongParent = false;
            $query->method('where')->willReturnCallback(
                static function (array $conditions) use ($query, &$containsWrongParent): SelectQuery {
                    if (($conditions['SalaryRankDetails.salary_rank_id'] ?? null) === 6) {
                        $containsWrongParent = true;
                    }

                    return $query;
                },
            );
            $query->method('first')->willReturnCallback(
                static function () use ($alias, &$containsWrongParent): ?Entity {
                    if ($containsWrongParent) {
                        return null;
                    }

                    return new Entity(['id' => $alias === 'SalaryRanks' ? 6 : 8]);
                },
            );

            return $query;
        });

        return $table;
    }

    private function isolatedConnection(): Connection
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the independent in-memory fixture.');
        }

        return new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
    }
}
