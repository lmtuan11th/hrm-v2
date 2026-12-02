<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\Ethnic;
use App\Model\Table\EthnicsTable;
use App\Policy\EthnicsTablePolicy;
use Authorization\Policy\OrmResolver;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EthnicsValidationTest extends TestCase
{
    public function testPolicyResolutionAndLegacyFieldLimits(): void
    {
        $table = new EthnicsTable();
        self::assertInstanceOf(EthnicsTablePolicy::class, (new OrmResolver())->getPolicy($table));
        $validator = $table->getValidator();

        self::assertSame(['code', 'name'], array_keys($validator->validate([], true)));
        self::assertSame([], $validator->validate([
            'code' => str_repeat('0', 32),
            'name' => str_repeat('á', 50),
            'description' => str_repeat('é', 100),
            'order_no' => '0001',
        ], true));
        self::assertSame([], $validator->validate(['order_no' => 0], false));
        self::assertSame([], $validator->validate(['order_no' => '2147483647'], false));
        self::assertSame([], $validator->validate(['order_no' => null, 'description' => null], false));
    }

    #[DataProvider('invalidFields')]
    public function testValidationRejectsInvalidValues(string $field, mixed $value): void
    {
        self::assertArrayHasKey($field, (new EthnicsTable())->getValidator()->validate([$field => $value]));
    }

    public static function invalidFields(): iterable
    {
        yield 'long code' => ['code', str_repeat('a', 33)];
        yield 'code only whitespace' => ['code', "\u{00A0}\u{2003}"];
        yield 'code with NUL' => ['code', "\0A"];
        yield 'code array' => ['code', ['01']];
        yield 'long name' => ['name', str_repeat('á', 51)];
        yield 'invalid UTF-8' => ['name', "\xFF"];
        yield 'long description' => ['description', str_repeat('a', 101)];
        yield 'negative order' => ['order_no', -1];
        yield 'fractional order' => ['order_no', '1.5'];
        yield 'boolean order' => ['order_no', false];
        yield 'oversized order' => ['order_no', (string)PHP_INT_MAX . '0'];
        yield 'order above SQL INT' => ['order_no', '2147483648'];
    }

    public function testSearchBindsLegacyFiltersAndIncludesTheEntireEndDate(): void
    {
        $table = new EthnicsTable(['connection' => new Connection(['driver' => new Mysql()])]);
        $table->setSchema([
            'id' => ['type' => 'integer'],
            'code' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'order_no' => ['type' => 'integer'],
            'created' => ['type' => 'datetime'],
            'is_deleted' => ['type' => 'boolean'],
        ]);
        $query = $table->find('search', filters: [
            'keyword' => 'Tên',
            'code' => '0',
            'name' => 'Mẫu',
            'date_from' => '2024-02-29',
            'date_to' => '2024-02-29',
        ])->select(['id']);

        $sql = $query->sql();
        self::assertMatchesRegularExpression('/Ethnics\.is_deleted = :\w+.*Ethnics\.code like :\w+ OR Ethnics\.name like :\w+/i', $sql);
        self::assertMatchesRegularExpression('/Ethnics\.created >= :\w+ AND Ethnics\.created < :\w+/i', $sql);
        self::assertStringContainsString('ORDER BY Ethnics.order_no ASC, Ethnics.id ASC', $sql);
        self::assertSame(
            [0, '%Tên%', '%Tên%', '%0%', '%Mẫu%', '2024-02-29 00:00:00', '2024-03-01 00:00:00'],
            array_column($query->getValueBinder()->bindings(), 'value'),
        );
    }

    public function testUniqueRuleChecksTheWholeTable(): void
    {
        $table = $this->getMockBuilder(EthnicsTable::class)
            ->setConstructorArgs([['alias' => 'Ethnics']])
            ->onlyMethods(['exists'])
            ->getMock();
        $table->expects(self::once())->method('exists')->with(['Ethnics.code IS' => '01'])->willReturn(true);
        $ethnic = new Ethnic(['code' => '01']);

        self::assertFalse($table->rulesChecker()->check($ethnic, 'create'));
        self::assertArrayHasKey('uniqueCode', $ethnic->getErrors()['code']);
    }
}
