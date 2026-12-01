<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Entity\DemoCategory;
use App\Model\Table\DemoCategoriesTable;
use App\Policy\DemoCategoriesTablePolicy;
use Authorization\Policy\OrmResolver;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Schema\TableSchema;
use Cake\I18n\DateTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DemoCategoriesValidationTest extends TestCase
{
    public function testOrmResolverFindsTheDemoCategoriesPolicy(): void
    {
        self::assertInstanceOf(DemoCategoriesTablePolicy::class, (new OrmResolver())->getPolicy(new DemoCategoriesTable()));
    }

    public function testCreateAndPartialUpdate(): void
    {
        $validator = (new DemoCategoriesTable())->getValidator();

        self::assertSame([], $validator->validate([
            'code' => 'DOCS',
            'name' => 'Tài liệu',
            'description' => null,
            'order_no' => '2147483647',
            'is_active' => 0,
        ], true));
        self::assertSame([], $validator->validate(['order_no' => 0, 'is_active' => '0'], false));
        self::assertSame([], $validator->validate(['order_no' => '0001'], false));
        self::assertSame(['code', 'name'], array_keys($validator->validate([], true)));
    }

    #[DataProvider('invalidFields')]
    public function testRejectsInvalidFields(string $field, mixed $value): void
    {
        $validator = (new DemoCategoriesTable())->getValidator();

        self::assertArrayHasKey($field, $validator->validate([$field => $value], false));
    }

    public static function invalidFields(): iterable
    {
        yield ['code', '  '];
        yield 'code only Unicode whitespace' => ['code', "\u{00A0}\u{2003}"];
        yield 'code containing NUL' => ['code', "HO\0P"];
        yield ['code', str_repeat('a', 46)];
        yield ['code', ['DOCS']];
        yield ['name', ''];
        yield 'name only Unicode whitespace' => ['name', "\u{FEFF}\u{3000}"];
        yield 'name with invalid UTF-8' => ['name', "\xFF"];
        yield ['name', 7];
        yield ['name', str_repeat('a', 256)];
        yield ['description', []];
        yield 'description with invalid UTF-8' => ['description', "\xFF"];
        yield ['description', str_repeat('a', 501)];
        yield ['order_no', -1];
        yield ['order_no', '2147483648'];
        yield ['order_no', '9999999999999999999'];
        yield ['order_no', 1.0];
        yield ['order_no', '1.5'];
        yield ['order_no', true];
        yield ['order_no', null];
        yield ['is_active', 2];
        yield ['is_active', false];
        yield ['is_active', null];
        yield ['is_active', [0]];
    }

    public function testSearchBindsKeywordAndZeroStatusAndOrdersVisibleCategories(): void
    {
        $table = new DemoCategoriesTable([
            'alias' => 'DemoCategories',
            'connection' => new Connection(['driver' => new Mysql()]),
        ]);
        $table->setSchema([
            'id' => ['type' => 'integer'],
            'code' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'order_no' => ['type' => 'integer'],
            'is_active' => ['type' => 'boolean'],
            'is_deleted' => ['type' => 'boolean'],
        ]);

        $query = $table->find('search', filters: ['keyword' => 'Tài liệu', 'is_active' => '0']);
        $sql = $query->select(['id'])->sql();

        self::assertMatchesRegularExpression(
            '/DemoCategories\.is_deleted = :\w+.*DemoCategories\.code like :\w+ OR '
            . 'DemoCategories\.name like :\w+.*DemoCategories\.is_active = :\w+/i',
            $sql,
        );
        self::assertStringContainsString('ORDER BY DemoCategories.order_no ASC, DemoCategories.id ASC', $sql);
        self::assertSame([0, '%Tài liệu%', '%Tài liệu%', 0], array_column($query->getValueBinder()->bindings(), 'value'));
        $unfiltered = $table->find('search')->select(['id']);
        self::assertStringNotContainsString('DemoCategories.is_active', $unfiltered->sql());
    }

    public function testUniqueCodeRuleIncludesSoftDeletedRows(): void
    {
        $table = $this->getMockBuilder(DemoCategoriesTable::class)
            ->setConstructorArgs([['alias' => 'DemoCategories']])
            ->onlyMethods(['exists'])
            ->getMock();
        $table->expects(self::once())->method('exists')->with(['DemoCategories.code IS' => 'DOCS'])->willReturn(true);

        $category = new DemoCategory(['code' => 'DOCS', 'name' => 'Tài liệu']);
        self::assertFalse($table->checkRules($category));
        self::assertArrayHasKey('uniqueCode', $category->getError('code'));
    }

    public function testTimestampBehaviorPreservesCreatedWhenEditing(): void
    {
        $table = new DemoCategoriesTable();
        $table->setSchema(new TableSchema('demo_categories', [
            'created' => ['type' => 'datetime'],
            'modified' => ['type' => 'datetime'],
        ]));
        $category = new DemoCategory(['code' => 'DOCS', 'name' => 'Tài liệu']);
        $created = new DateTime('2026-01-01 10:00:00');
        $edited = new DateTime('2026-01-02 10:00:00');

        $table->timestamp($created);
        $table->dispatchEvent('Model.beforeSave', ['entity' => $category]);
        self::assertEquals($created, $category->created);
        self::assertEquals($created, $category->modified);

        $category->setNew(false)->clean();
        $table->timestamp($edited);
        $table->dispatchEvent('Model.beforeSave', ['entity' => $category]);
        self::assertEquals($created, $category->created);
        self::assertEquals($edited, $category->modified);
    }
}
