<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\OptionService;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Table;
use Cake\TestSuite\TestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

final class ReferenceOptionServiceTest extends TestCase
{
    public function testLegacyAddressOptionsFollowOnlyTheSelectedParent(): void
    {
        $connection = $this->connection();
        $this->seedAddress($connection);

        self::assertSame([2, 1], array_column(OptionService::getReferenceList($connection, 'countries'), 'id'));
        self::assertSame([11], array_column(OptionService::getReferenceList($connection, 'provinces', 1), 'id'));
        self::assertSame([22], array_column(OptionService::getReferenceList($connection, 'provinces', 2), 'id'));
        self::assertSame([11, 22], array_column(OptionService::getReferenceList($connection, 'provinces'), 'id'));
        self::assertSame([111], array_column(OptionService::getReferenceList($connection, 'districts', 11), 'id'));
        self::assertSame([222], array_column(OptionService::getReferenceList($connection, 'districts', 22), 'id'));
        self::assertSame([1111], array_column(OptionService::getReferenceList($connection, 'wards', 111), 'id'));
        self::assertSame([2222], array_column(OptionService::getReferenceList($connection, 'wards', 222), 'id'));
        self::assertSame([], OptionService::getReferenceList($connection, 'districts', 999));
        self::assertSame([], OptionService::getReferenceList($connection, 'districts'));
        self::assertSame([], OptionService::getReferenceList($connection, 'wards'));
    }

    public function testBindingStoredIdsCanDisplayDeletedOrIncompleteAddresses(): void
    {
        $connection = $this->connection();
        $this->seedAddress($connection);

        $saved = ['countries' => 1, 'provinces' => 11, 'districts' => 111, 'wards' => 1113];
        foreach (['provinces' => 'countries', 'districts' => 'provinces', 'wards' => 'districts'] as $type => $parent) {
            $option = OptionService::findReferenceOption($connection, $type, $saved[$type], includeDeleted: true);
            self::assertSame($saved[$type], $option['id']);
            self::assertSame($saved[$parent], $option['parent_id']);
        }
        self::assertNull(OptionService::findReferenceOption($connection, 'wards', 1113));
        self::assertNull(OptionService::findReferenceOption($connection, 'wards', 999, includeDeleted: true));
        self::assertNull(OptionService::findReferenceOption($connection, 'wards', null, includeDeleted: true));
        self::assertSame([
            'id' => 3333,
            'name' => 'Chưa gắn huyện',
            'code' => null,
            'parent_id' => null,
        ], OptionService::findReferenceOption($connection, 'wards', 3333, includeDeleted: true));
        self::assertSame([], OptionService::getReferenceList($connection, 'wards'));
    }

    public static function labels(): iterable
    {
        yield 'nationalities' => ['nationalities', 'nationality_name', null, 0];
        yield 'banks' => ['banks', 'bank_name', null, null];
        yield 'document requests' => ['document_requests', 'paper_type_name', null, null];
        yield 'salary ranks' => ['salary_ranks', 'salary_rank_name', null, null];
        yield 'salary rank details' => ['salary_rank_details', 'salary_rank_detail_name', 'salary_rank_id', null];
        yield 'companies' => ['companies', 'company_name', null, null];
        yield 'locations' => ['locations', 'location_name', null, null];
    }

    #[DataProvider('labels')]
    public function testReadOnlyProjectionAndNameAndCodeFilters(
        string $type,
        string $label,
        ?string $parentField,
        ?int $availableFlag,
    ): void {
        $connection = $this->connection();
        $this->createReference($connection, $type, $label, $parentField, $availableFlag !== null);
        $parent = $parentField === null ? [] : [$parentField => 4294967295];
        $this->insertOption($connection, $type, $label, 2, '001', 'Cùng tên', $availableFlag, $parent);
        $this->insertOption($connection, $type, $label, 1, '01', 'Cùng tên', $availableFlag, $parent);
        $this->insertOption($connection, $type, $label, 3, '990', 'Đã xóa', 1, $parent);

        $parentId = $parentField === null ? null : $parent[$parentField];
        $options = OptionService::getReferenceList($connection, $type, $parentId, name: 'Cùng tên');
        self::assertSame([
            ['id' => 1, 'name' => 'Cùng tên', 'code' => '01', 'parent_id' => $parentId],
            ['id' => 2, 'name' => 'Cùng tên', 'code' => '001', 'parent_id' => $parentId],
        ], $options);
        self::assertSame([$options[0]], OptionService::getReferenceList($connection, $type, $parentId, code: '01'));
        self::assertSame([], OptionService::getReferenceList($connection, $type, $parentId, code: '990'));
        self::assertSame([], OptionService::getReferenceList($connection, $type, $parentId, code: '1'));
        self::assertSame([], OptionService::getReferenceList($connection, $type, $parentId, name: 'Tên khác'));
        if ($parentField !== null) {
            self::assertSame([], OptionService::getReferenceList($connection, $type));
            self::assertSame([], OptionService::getReferenceList($connection, $type, 10));
        }
    }

    public function testExistingProjectionPreservesParentIdsForATreeConsumer(): void
    {
        $connection = $this->connection();
        $this->createReference($connection, 'org_structures', 'org_structure_name', 'parent_id', false);
        $this->insertOption($connection, 'org_structures', 'org_structure_name', 1, 'A', 'Gốc', null);
        $this->insertOption($connection, 'org_structures', 'org_structure_name', 2, 'B', 'Con', 0, ['parent_id' => 1]);
        $this->insertOption($connection, 'org_structures', 'org_structure_name', 3, 'C', 'Ẩn', 1, ['parent_id' => 1]);
        $table = new Table(['table' => 'org_structures', 'connection' => $connection]);

        self::assertSame([
            ['id' => 2, 'name' => 'Con', 'code' => 'B', 'parent_id' => 1],
            ['id' => 1, 'name' => 'Gốc', 'code' => 'A', 'parent_id' => null],
        ], OptionService::getList($table, 'org_structure_name', 'parent_id'));
    }

    public static function invalidLookups(): iterable
    {
        yield 'unauthorized catalog type' => ['employees', null, false];
        yield 'unknown two-level type' => ['new_wards', null, false];
        yield 'root with a parent filter' => ['countries', 1, false];
        yield 'zero parent ID' => ['wards', 0, false];
        yield 'negative historical ID' => ['wards', -1, true];
        yield 'out of range address ID' => ['provinces', 2147483648, true];
        yield 'out of range unsigned parent ID' => ['salary_rank_details', 4294967296, false];
    }

    #[DataProvider('invalidLookups')]
    public function testInvalidLookupFailsBeforeQuery(string $type, ?int $id, bool $byId): void
    {
        $connection = $this->connection();
        $this->expectException(InvalidArgumentException::class);
        if ($byId) {
            OptionService::findReferenceOption($connection, $type, $id);
        } else {
            OptionService::getReferenceList($connection, $type, $id);
        }
    }

    private function seedAddress(Connection $connection): void
    {
        $this->createReference($connection, 'countries', 'name', null, true);
        $this->createReference($connection, 'provinces', 'name', 'country_id', true);
        $this->createReference($connection, 'districts', 'name', 'province_id', true);
        $this->createReference($connection, 'wards', 'name', 'district_id', true);

        $this->insertOption($connection, 'countries', 'name', 1, '01', 'B', 0);
        $this->insertOption($connection, 'countries', 'name', 2, '02', 'A', 0);
        $this->insertOption($connection, 'provinces', 'name', 11, '011', 'Tỉnh A', 0, ['country_id' => 1]);
        $this->insertOption($connection, 'provinces', 'name', 22, '022', 'Tỉnh B', 0, ['country_id' => 2]);
        $this->insertOption($connection, 'districts', 'name', 111, '0111', 'Huyện A', 0, ['province_id' => 11]);
        $this->insertOption($connection, 'districts', 'name', 222, '0222', 'Huyện B', 0, ['province_id' => 22]);
        $this->insertOption($connection, 'wards', 'name', 1111, '01111', 'Xã A', 0, ['district_id' => 111]);
        $this->insertOption($connection, 'wards', 'name', 2222, '02222', 'Xã B', 0, ['district_id' => 222]);
        $this->insertOption($connection, 'wards', 'name', 1113, '01113', 'Xã lịch sử', 1, ['district_id' => 111]);
        $this->insertOption($connection, 'wards', 'name', 3333, null, 'Chưa gắn huyện', 0);
    }

    private function createReference(
        Connection $connection,
        string $table,
        string $label,
        ?string $parent,
        bool $strictFlag,
    ): void {
        $parentColumn = $parent === null ? '' : ", $parent INTEGER";
        $nullability = $strictFlag ? ' NOT NULL' : '';
        $connection->execute(
            "CREATE TABLE $table (id INTEGER PRIMARY KEY, code TEXT, $label TEXT, internal_note TEXT, "
            . "is_deleted INTEGER$nullability$parentColumn)",
        );
    }

    private function insertOption(
        Connection $connection,
        string $table,
        string $label,
        int $id,
        ?string $code,
        string $name,
        ?int $deleted,
        array $parent = [],
    ): void {
        $connection->insert($table, [
            'id' => $id,
            'code' => $code,
            $label => $name,
            'is_deleted' => $deleted,
            'internal_note' => 'Outside the projection',
            ...$parent,
        ]);
    }

    private function connection(): Connection
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated in-memory fixture.');
        }

        return new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
    }
}
