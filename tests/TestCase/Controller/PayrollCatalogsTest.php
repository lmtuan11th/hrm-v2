<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class PayrollCatalogsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $tables = new TableLocator();
        AttendanceFixture::createSchema($this->db, [
            'users', 'roles', 'permissions', 'user_roles', 'role_permissions', 'user_permissions',
        ]);
        // SQLite uses TEXT for money so the fixture can verify exact DECIMAL strings without binary conversion.
        $id = 'id INTEGER PRIMARY KEY AUTOINCREMENT, ';
        $standardAudit = ', created_by INTEGER, modified_by INTEGER, created DATETIME, modified DATETIME, '
            . 'is_deleted BOOLEAN NOT NULL DEFAULT 0';
        $legacyAudit = ', created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, '
            . 'is_deleted BOOLEAN DEFAULT 0';
        $rankAudit = ', user_create TEXT, user_update TEXT, date_create DATETIME, date_update DATETIME, '
            . 'is_deleted BOOLEAN DEFAULT 0';
        $contract = 'id INTEGER PRIMARY KEY, salary_rank_id INTEGER, salary_rank_detail_id INTEGER, '
            . 'salary_currency_id INTEGER, ins_sal_currency_id INTEGER, is_deleted BOOLEAN, '
            . implode(', ', array_map(static fn(int $n): string => 'allowance_currency_id' . $n . ' INTEGER', range(1, 9)));
        $definitions = [
            'payroll_tables' => $id . 'code TEXT, payroll_table_name TEXT, description TEXT, export_id INTEGER'
                . $legacyAudit,
            'sal_grade_types' => $id . 'code TEXT, sal_grade_type_name TEXT, description TEXT' . $standardAudit,
            'salary_ranks' => $id . 'code TEXT, salary_rank_name TEXT, increase_year REAL, description TEXT' . $rankAudit,
            'salary_rank_details' => $id . 'code TEXT, salary_rank_id INTEGER, salary_rank_detail_name TEXT, '
                . 'amount TEXT, amount2 TEXT, amount_ins TEXT, rate_amount REAL, rate_amount_ins REAL, '
                . 'rank_type TEXT, description TEXT' . $rankAudit,
            'usual_allowances' => $id . 'code TEXT, usual_allowance_name TEXT, allowance_type TEXT, '
                . 'method_payroll_type TEXT, formula_pit TEXT, formula TEXT, description TEXT' . $standardAudit,
            'unusual_allowances' => $id . 'code TEXT, unusual_allowance_name TEXT, allowance_type TEXT, '
                . 'is_add_to_hourly_rate BOOLEAN, is_charge_pit BOOLEAN, formula_pit TEXT, formula TEXT, description TEXT'
                . $standardAudit,
            'product_group_types' => $id . 'code TEXT, product_group_type_name TEXT, product_group_type TEXT, '
                . 'formula_work_day TEXT, formula_amount TEXT, formula_amount2 TEXT, description TEXT' . $standardAudit,
            'products' => $id . 'code TEXT, product_name TEXT, product_type TEXT, product_style TEXT, design_style TEXT, '
                . 'ranges TEXT, unit_price TEXT, currency_id INTEGER, description TEXT' . $standardAudit,
            'procedures' => $id . 'code TEXT, product_id INTEGER, unit_price TEXT, unit_price_currency_id INTEGER, '
                . 'bonus_plan TEXT, formula_price TEXT, formula_amount1 TEXT, date_effective DATETIME, description TEXT, '
                . 'operation_id INTEGER' . $standardAudit,
            'currencies' => 'id INTEGER PRIMARY KEY, code TEXT, currency_name TEXT, is_default BOOLEAN, is_deleted BOOLEAN',
            'employees' => 'id INTEGER PRIMARY KEY, payroll_table_id INTEGER, is_deleted BOOLEAN',
            'work_histories' => 'id INTEGER PRIMARY KEY, payroll_table_id INTEGER, is_deleted BOOLEAN',
            'job_titles' => 'id INTEGER PRIMARY KEY, payroll_table_id INTEGER, is_deleted BOOLEAN',
            'positions' => 'id INTEGER PRIMARY KEY, salary_rank_id INTEGER, salary_rank_detail_id INTEGER, is_deleted BOOLEAN',
            'contracts' => $contract,
            'appendix_contracts' => $contract,
        ];
        foreach ($definitions as $table => $definition) {
            $this->db->execute("CREATE TABLE $table ($definition)");
        }
        foreach (
            [
            'Users', 'Roles', 'Permissions', 'UserRoles', 'RolePermissions', 'UserPermissions',
            'PayrollTables', 'SalGradeTypes', 'SalaryRanks', 'SalaryRankDetails', 'UsualAllowances',
            'UnusualAllowances', 'ProductGroupTypes', 'Products', 'Procedures', 'Currencies',
            ] as $alias
        ) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->db->insert('users', [
            'id' => 42, 'username' => 'payroll-tester', 'password' => 'fixture', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'payroll-tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $table, string $action): void
    {
        $code = $table . '.' . $action;
        $id = (int)$this->db->execute('SELECT COUNT(*) FROM permissions')->fetchColumn(0) + 1;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => $table]);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function response(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function catalogs(): array
    {
        return [
            'PayrollTables' => ['payroll-tables', 'payroll_tables', 'PayrollTables', [
                'code' => 'M01', 'payroll_table_name' => 'Bảng lương mẫu', 'description' => '<img src=x>',
            ], 'payroll_table_name'],
            'SalGradeTypes' => ['sal-grade-types', 'sal_grade_types', 'SalGradeTypes', [
                'code' => 'M01', 'sal_grade_type_name' => 'Phương thức mẫu', 'description' => '<img src=x>',
            ], 'sal_grade_type_name'],
            'SalaryRanks' => ['salary-ranks', 'salary_ranks', 'SalaryRanks', [
                'code' => 'M01', 'salary_rank_name' => 'Ngạch mẫu', 'increase_year' => '1.5', 'description' => '<img src=x>',
            ], 'salary_rank_name'],
            'SalaryRankDetails' => ['salary-rank-details', 'salary_rank_details', 'SalaryRankDetails', [
                'code' => 'M01', 'salary_rank_id' => '1', 'salary_rank_detail_name' => 'Bậc mẫu',
                'amount' => '9999999999999999.9999', 'amount2' => '0', 'amount_ins' => null,
                'rate_amount' => '1.25', 'rate_amount_ins' => null, 'rank_type' => 'Legacy.Unknown',
                'description' => '<img src=x>',
            ], 'salary_rank_detail_name'],
            'UsualAllowances' => ['usual-allowances', 'usual_allowances', 'UsualAllowances', [
                'code' => 'M01', 'usual_allowance_name' => 'Phụ cấp mẫu', 'allowance_type' => 'Legacy.Unknown',
                'method_payroll_type' => '0', 'formula_pit' => '[Tax] * 0.5',
                'formula' => '<img src=x> [Base] + 1', 'description' => '<img src=x>',
            ], 'usual_allowance_name'],
            'UnusualAllowances' => ['unusual-allowances', 'unusual_allowances', 'UnusualAllowances', [
                'code' => 'M01', 'unusual_allowance_name' => 'Phụ cấp mẫu', 'allowance_type' => 'Legacy.Unknown',
                'is_add_to_hourly_rate' => null, 'is_charge_pit' => '0', 'formula_pit' => '[Tax]',
                'formula' => '<img src=x> [Base]', 'description' => '<img src=x>',
            ], 'unusual_allowance_name'],
            'ProductGroupTypes' => ['product-group-types', 'product_group_types', 'ProductGroupTypes', [
                'code' => 'M01', 'product_group_type_name' => 'Nhóm mẫu', 'product_group_type' => 'Legacy.Unknown',
                'formula_work_day' => str_repeat('x', 2000), 'formula_amount' => '[Amount]',
                'formula_amount2' => '[Amount2]', 'description' => '<img src=x>',
            ], 'product_group_type_name'],
            'Products' => ['products', 'products', 'Products', [
                'code' => 'M01', 'product_name' => 'Sản phẩm mẫu', 'product_type' => 'Legacy.Unknown',
                'product_style' => 'Mẫu', 'design_style' => 'Mẫu thiết kế', 'ranges' => '0',
                'unit_price' => str_repeat('x', 990) . '+[Price]', 'currency_id' => '1', 'description' => '<img src=x>',
            ], 'product_name'],
            'Procedures' => ['procedures', 'procedures', 'Procedures', [
                'code' => 'M01', 'product_id' => '1', 'unit_price' => '9999999999999999.9999',
                'unit_price_currency_id' => '1', 'bonus_plan' => '0', 'formula_price' => '[Price]',
                'formula_amount1' => '<img src=x> [Amount]', 'date_effective' => '2026-12-23 13:24:59',
                'description' => '<img src=x>',
            ], null],
        ];
    }

    private function dependencies(string $table): void
    {
        if ($table === 'salary_rank_details') {
            $this->db->insert('salary_ranks', ['id' => 1, 'code' => 'R01', 'salary_rank_name' => 'Ngạch thử']);
            $this->db->insert('salary_ranks', ['id' => 2, 'code' => 'R02', 'salary_rank_name' => 'Ngạch đã xóa', 'is_deleted' => 1]);
        }
        if ($table === 'procedures') {
            $this->db->insert('products', ['id' => 1, 'code' => 'P01', 'product_name' => 'Sản phẩm thử']);
            $this->db->insert('products', ['id' => 2, 'code' => 'P02', 'product_name' => 'Sản phẩm đã xóa', 'is_deleted' => 1]);
        }
        if (in_array($table, ['products', 'procedures'], true)) {
            $this->db->insert('currencies', ['id' => 1, 'code' => 'TEST', 'currency_name' => 'Tiền tệ thử']);
            $this->db->insert('currencies', ['id' => 2, 'code' => 'OLD', 'currency_name' => 'Tiền tệ đã xóa', 'is_deleted' => 1]);
        }
    }

    #[DataProvider('catalogs')]
    public function testCrud(string $route, string $table, string $module, array $payload, ?string $name): void
    {
        $base = '/' . $route;
        $this->dependencies($table);
        $this->get($base);
        $this->assertResponseCode(403);
        $this->get($base . '/get-list');
        $this->assertResponseCode(403);
        $this->get($base . '/view/1');
        $this->assertResponseCode(403);
        $referenceFields = array_intersect(array_keys($payload), ['salary_rank_id', 'product_id', 'currency_id', 'unit_price_currency_id']);
        if ($referenceFields) {
            $this->get($base . '/get-options');
            $this->assertResponseCode(403);
        }
        $this->grant($table, 'view');
        $this->get($base);
        $this->assertResponseOk();
        $this->assertResponseContains('id="grid' . $module . '"');
        $this->assertResponseContains('id="modal' . $module . '"');
        $this->assertResponseContains('modules/' . $route . '.js');
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->post($base . '/add', $payload);
        $this->assertResponseCode(403);
        $this->put($base . '/edit/1', $payload);
        $this->assertResponseCode(403);
        $this->delete($base . '/delete/1');
        $this->assertResponseCode(403);
        foreach (['create', 'edit', 'delete'] as $action) {
            $this->grant($table, $action);
        }
        foreach ($referenceFields as $field) {
            $this->get($base . '/get-options');
            $this->assertResponseOk();
            self::assertCount(1, $this->response()['data'][$field]);
            $this->post($base . '/add', array_replace($payload, [$field => '2']));
            $this->assertResponseCode(422);
        }
        foreach (
            array_intersect_key([
            'amount' => '1.12345', 'unit_price' => '1.12345', 'increase_year' => '1e999',
            'is_charge_pit' => '2', 'formula_pit' => str_repeat('x', $table === 'unusual_allowances' ? 101 : 1001),
            'formula_work_day' => str_repeat('x', 2001), 'formula_price' => str_repeat('x', 501),
            'date_effective' => '2026-02-30 00:00:00',
            ], $payload) as $field => $invalid
        ) {
            if ($table === 'products' && $field === 'unit_price') {
                $invalid = str_repeat('x', 1001);
            }
            $this->post($base . '/add', array_replace($payload, [$field => $invalid]));
            $this->assertResponseCode(422);
        }
        $this->post($base . '/add', ['code' => '']);
        $this->assertResponseCode(422);
        $this->post($base . '/add', array_replace($payload, ['code' => str_repeat('a', 33)]));
        $this->assertResponseCode(422);
        if ($name !== null) {
            $this->post($base . '/add', array_replace($payload, [$name => '']));
            $this->assertResponseCode(422);
        }
        $this->post($base . '/add', $payload + ['created_by' => 999, 'user_create' => 'spoof', 'is_deleted' => 1, 'export_id' => 999, 'operation_id' => 999]);
        $this->assertResponseOk((string)$this->_response->getBody());
        $id = (int)$this->response()['data']['id'];
        $row = $this->db->execute("SELECT * FROM $table WHERE id = :id", ['id' => $id])->fetch('assoc');
        $legacyRank = in_array($table, ['salary_ranks', 'salary_rank_details'], true);
        $createdField = $legacyRank ? 'user_create' : 'created_by';
        $modifiedField = $legacyRank ? 'user_update' : 'modified_by';
        $actor = $legacyRank || $table === 'payroll_tables' ? 'payroll-tester' : 42;
        self::assertEquals($actor, $row[$createdField]);
        self::assertEquals($actor, $row[$modifiedField]);
        self::assertEquals(0, $row['is_deleted']);
        self::assertNotEmpty($row[$legacyRank ? 'date_create' : 'created']);
        foreach (['export_id', 'operation_id'] as $field) {
            if (array_key_exists($field, $row)) {
                self::assertNull($row[$field]);
            }
        }
        $this->get($base . '/view/' . $id);
        $this->assertResponseOk();
        $record = $this->response()['data'];
        foreach ($payload as $field => $value) {
            if (in_array($field, ['is_charge_pit', 'is_add_to_hourly_rate'], true) && $value !== null) {
                self::assertEquals((bool)$value, $record[$field]);
            } else {
                self::assertEquals($value, $record[$field], $field);
            }
        }
        $this->post($base . '/add', $payload);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->response()['error_code']);
        $this->put($base . '/edit/' . $id, ['description' => 'Đã cập nhật', 'created_by' => 999, 'user_create' => 'spoof']);
        $this->assertResponseOk((string)$this->_response->getBody());
        $row = $this->db->execute("SELECT * FROM $table WHERE id = :id", ['id' => $id])->fetch('assoc');
        self::assertEquals($actor, $row[$createdField]);
        self::assertSame('Đã cập nhật', $row['description']);
        $this->put($base . '/edit/' . $id, ['is_deleted' => 1]);
        $this->assertResponseCode(400);
        for ($i = 1; $i <= 51; $i++) {
            $this->db->insert($table, ['code' => sprintf('Z%03d', $i)] + $payload);
        }
        $this->get($base . '/get-list?keyword=Z&sort=code&direction=ASC&page=2');
        $this->assertResponseOk((string)$this->_response->getBody());
        $list = $this->response();
        self::assertSame(51, $list['total']);
        self::assertSame(2, $list['page']);
        self::assertCount(1, $list['data']);
        self::assertSame('Z051', $list['data'][0]['code']);
        $this->get($base . '/get-list?sort=unsafe');
        $this->assertResponseCode(422);
        $this->get($base . '/get-list?page=0');
        $this->assertResponseCode(422);
        if ($table === 'unusual_allowances') {
            $this->get($base . '/get-list?is_charge_pit=0&is_add_to_hourly_rate=null');
            $this->assertResponseOk();
            self::assertSame(52, $this->response()['total']);
        }
        $references = match ($table) {
            'payroll_tables' => ['employees' => 'payroll_table_id', 'job_titles' => 'payroll_table_id', 'work_histories' => 'payroll_table_id'],
            'salary_ranks' => ['positions' => 'salary_rank_id', 'contracts' => 'salary_rank_id', 'appendix_contracts' => 'salary_rank_id', 'salary_rank_details' => 'salary_rank_id'],
            'salary_rank_details' => ['positions' => 'salary_rank_detail_id', 'contracts' => 'salary_rank_detail_id', 'appendix_contracts' => 'salary_rank_detail_id'],
            'products' => ['procedures' => 'product_id'],
            default => [],
        };
        foreach ($references as $source => $field) {
            $this->db->insert($source, ['id' => 100, $field => $id, 'is_deleted' => 0]);
            $this->delete($base . '/delete/' . $id);
            $this->assertResponseCode(409);
            $this->db->update($source, ['is_deleted' => 1], ['id' => 100]);
        }
        if ($table === 'salary_rank_details') {
            $this->db->insert('salary_ranks', ['id' => 3, 'code' => 'R03', 'salary_rank_name' => 'Ngạch khác']);
            $this->put($base . '/edit/' . $id, ['salary_rank_id' => 3]);
            $this->assertResponseCode(409);
            $this->post($base . '/add', array_replace($payload, ['salary_rank_id' => 3]));
            $this->assertResponseOk();
        }
        if ($table === 'procedures') {
            $this->post($base . '/add', array_replace($payload, ['date_effective' => '2026-12-24 13:24:59']));
            $this->assertResponseOk();
            $this->get($base . '/get-list?date_from=2026-12-24&date_to=2026-12-24');
            $this->assertResponseOk();
            self::assertSame(1, $this->response()['total']);
        }
        foreach (['export_id', 'operation_id'] as $field) {
            if (!array_key_exists($field, $row)) {
                continue;
            }
            $this->db->update($table, [$field => 123], ['id' => $id]);
            $this->put($base . '/edit/' . $id, ['description' => 'Giữ mã lịch sử', $field => 999]);
            $this->assertResponseOk();
            self::assertEquals(123, $this->db->execute("SELECT $field FROM $table WHERE id = :id", ['id' => $id])->fetchColumn(0));
        }
        $this->delete($base . '/delete/' . $id);
        $this->assertResponseOk((string)$this->_response->getBody());
        $this->get($base . '/view/' . $id);
        $this->assertResponseCode(404);
        self::assertEquals(1, $this->db->execute("SELECT is_deleted FROM $table WHERE id = :id", ['id' => $id])->fetchColumn(0));
        $this->session(['Auth' => null]);
        $this->get($base . '/get-list');
        $this->assertResponseCode(401);
    }

    public function testLegacyNullsAndArchivedReferencesRemainReadable(): void
    {
        $this->grant('payroll_tables', 'view');
        $this->grant('payroll_tables', 'edit');
        $this->db->insert('payroll_tables', ['id' => 1, 'is_deleted' => null, 'export_id' => 123]);
        $this->get('/payroll-tables/view/1');
        $this->assertResponseOk();
        self::assertNull($this->response()['data']['code']);
        self::assertNull($this->response()['data']['payroll_table_name']);
        $this->put('/payroll-tables/edit/1', ['description' => 'Đối soát']);
        $this->assertResponseOk();
        $saved = $this->db->execute('SELECT is_deleted FROM payroll_tables WHERE id = 1')->fetch('assoc');
        self::assertNull($saved['is_deleted']);

        $this->grant('salary_rank_details', 'view');
        $this->grant('salary_rank_details', 'edit');
        $this->dependencies('salary_rank_details');
        $this->db->insert('salary_rank_details', ['id' => 1, 'salary_rank_id' => 2, 'code' => 'OLD']);
        $this->get('/salary-rank-details/view/1');
        $this->assertResponseOk();
        self::assertStringContainsString('(đã xóa)', $this->response()['data']['stored_labels']['salary_rank_id']);
        $this->get('/salary-rank-details/get-options');
        $this->assertResponseOk();
        self::assertCount(1, $this->response()['data']['salary_rank_id']);
        $this->put('/salary-rank-details/edit/1', ['description' => 'Giữ liên kết']);
        $this->assertResponseOk();
        self::assertEquals(2, $this->db->execute('SELECT salary_rank_id FROM salary_rank_details WHERE id = 1')->fetchColumn(0));
    }

    public function testCurrencyCannotBeDeletedWhenUsedByPayrollCatalogs(): void
    {
        $this->grant('currencies', 'delete');
        $this->db->insert('currencies', ['id' => 1, 'code' => 'T1', 'currency_name' => 'Tiền tệ 1']);
        $this->db->insert('currencies', ['id' => 2, 'code' => 'T2', 'currency_name' => 'Tiền tệ 2']);
        $this->db->insert('products', ['id' => 1, 'currency_id' => 1]);
        $this->db->insert('procedures', ['id' => 1, 'product_id' => 1, 'unit_price_currency_id' => 2]);
        foreach ([1, 2] as $id) {
            $this->delete('/currencies/delete/' . $id);
            $this->assertResponseCode(409);
        }
    }
}
