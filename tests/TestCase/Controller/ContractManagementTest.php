<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Enum\AppContractType;
use App\Enum\ContractType;
use App\Service\ContractPrintService;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Cake\View\View;

final class ContractManagementTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        foreach ([
            'contracts' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'employee_id INTEGER',
                'work_history_id INTEGER',
                'contract_no TEXT',
                'contract_type_id INTEGER',
                'date_signed DATETIME',
                'date_start DATETIME',
                'date_end DATETIME',
                'employee_signed_id INTEGER',
                'salary_rank_id INTEGER',
                'salary_rank_detail_id INTEGER',
                'basic_salary TEXT',
                'salary_currency_id INTEGER',
                'insurance_salary TEXT',
                'ins_sal_currency_id INTEGER',
                'personal_rate TEXT',
                'allowance_currency_id1 INTEGER',
                'allowance_value1 TEXT',
                'allowance_currency_id2 INTEGER',
                'allowance_value2 TEXT',
                'allowance_currency_id3 INTEGER',
                'allowance_value3 TEXT',
                'allowance_currency_id4 INTEGER',
                'allowance_value4 TEXT',
                'allowance_currency_id5 INTEGER',
                'allowance_value5 TEXT',
                'allowance_currency_id6 INTEGER',
                'allowance_value6 TEXT',
                'allowance_currency_id7 INTEGER',
                'allowance_value7 TEXT',
                'allowance_currency_id8 INTEGER',
                'allowance_value8 TEXT',
                'allowance_currency_id9 INTEGER',
                'allowance_value9 TEXT',
                'status TEXT',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
                'file_attached TEXT',
            ]),
            'appendix_contracts' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'employee_id INTEGER',
                'work_history_id INTEGER',
                'contract_id INTEGER',
                'appendix_contract_type_id INTEGER',
                'date_effect DATETIME',
                'date_end DATETIME',
                'date_signed DATETIME',
                'employee_signed_id INTEGER',
                'salary_rank_id INTEGER',
                'salary_rank_detail_id INTEGER',
                'basic_salary TEXT',
                'salary_currency_id INTEGER',
                'insurance_salary TEXT',
                'ins_sal_currency_id INTEGER',
                'personal_rate TEXT',
                'allowance_currency_id1 INTEGER',
                'allowance_value1 TEXT',
                'allowance_currency_id2 INTEGER',
                'allowance_value2 TEXT',
                'allowance_currency_id3 INTEGER',
                'allowance_value3 TEXT',
                'allowance_currency_id4 INTEGER',
                'allowance_value4 TEXT',
                'allowance_currency_id5 INTEGER',
                'allowance_value5 TEXT',
                'allowance_currency_id6 INTEGER',
                'allowance_value6 TEXT',
                'allowance_currency_id7 INTEGER',
                'allowance_value7 TEXT',
                'allowance_currency_id8 INTEGER',
                'allowance_value8 TEXT',
                'allowance_currency_id9 INTEGER',
                'allowance_value9 TEXT',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
                'file_attached TEXT',
            ]),
            'salary_ranks' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'salary_rank_name TEXT',
                'increase_year TEXT',
                'description TEXT',
                'user_create TEXT',
                'user_update TEXT',
                'date_create DATETIME',
                'date_update DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
            ]),
            'salary_rank_details' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'salary_rank_id INTEGER',
                'salary_rank_detail_name TEXT',
                'amount TEXT',
                'amount2 TEXT',
                'amount_ins TEXT',
                'rate_amount TEXT',
                'rate_amount_ins TEXT',
                'rank_type TEXT',
                'description TEXT',
                'user_create TEXT',
                'user_update TEXT',
                'date_create DATETIME',
                'date_update DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
            ]),
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'contract_types' => 'id INTEGER PRIMARY KEY, code TEXT, contract_type_name TEXT, duration_month TEXT, is_deleted BOOLEAN',
            'app_contract_types' => 'id INTEGER PRIMARY KEY, code TEXT, app_contract_type_name TEXT, is_deleted BOOLEAN',
            'work_histories' => 'id INTEGER PRIMARY KEY, code TEXT, employee_id INTEGER, is_deleted BOOLEAN',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $name => $columns) {
            $this->db->execute("CREATE TABLE $name ($columns)");
        }

        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', [
            'id' => 1, 'code' => 'EMP01', 'employee_name' => 'Nhân viên mẫu', 'date_quit' => '2024-05-01 00:00:00',
            'is_deleted' => 0,
        ]);
        $this->db->insert('employees', ['id' => 2, 'code' => 'SIG02', 'employee_name' => 'Người ký mẫu', 'is_deleted' => 0]);
        $this->db->insert('employees', ['id' => 3, 'code' => 'OLD03', 'employee_name' => 'Người đã xóa', 'is_deleted' => 1]);
        $this->db->insert('contract_types', [
            'id' => 10, 'code' => 'TYPE', 'contract_type_name' => 'Loại hợp đồng mẫu', 'duration_month' => '12.00', 'is_deleted' => 0,
        ]);
        $this->db->insert('app_contract_types', [
            'id' => 11, 'code' => 'APP', 'app_contract_type_name' => 'Loại phụ lục mẫu', 'is_deleted' => 0,
        ]);
        foreach ([20, 21] as $rank) {
            $this->db->insert('salary_ranks', ['id' => $rank, 'code' => 'R' . $rank, 'salary_rank_name' => 'Ngạch ' . $rank]);
            $this->db->insert('salary_rank_details', [
                'id' => $rank + 10, 'salary_rank_id' => $rank, 'salary_rank_detail_name' => 'Bậc ' . $rank,
                'amount' => '9999999999999999.9999',
            ]);
        }
        $this->db->insert('work_histories', ['id' => 50, 'code' => 'WH1', 'employee_id' => 1, 'is_deleted' => 0]);
        $this->db->insert('work_histories', ['id' => 51, 'code' => 'WH2', 'employee_id' => 2, 'is_deleted' => 0]);
        $this->db->insert('work_histories', ['id' => 52, 'code' => 'OLD', 'employee_id' => 1, 'is_deleted' => 1]);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'Contracts', 'AppendixContracts', 'Employees', 'Signers', 'ContractTypes', 'AppContractTypes', 'WorkHistories',
            'NextContractTypes',
            'SalaryRanks', 'SalaryRankDetails', 'Currencies', 'Users', 'UserRoles', 'UserPermissions', 'OrgStructures',
        ] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(ContractManagementTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testPermissionsAndIndependentReadOnlyLookups(): void
    {
        $this->get('/contracts/get-list');
        $this->assertResponseCode(403);
        $this->get('/employees/lookup?context=contracts&keyword=EMP01');
        $this->assertResponseCode(403);
        $this->grant('contracts', 'view');
        $this->get('/contracts');
        $this->assertResponseOk();
        $this->assertResponseContains('id="gridContracts"');
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->get('/contracts/get-options');
        $this->assertResponseOk();
        $options = $this->json()['data'];
        self::assertSame([20, 21], array_column($options['salary_ranks'], 'id'));
        self::assertSame(['available' => false, 'items' => [], 'default_id' => null], $options['currencies']);
        $this->get('/contracts/get-options?type=salary_rank_details&parent_id=20');
        $this->assertResponseOk();
        self::assertSame([30], array_column($this->json()['data'], 'id'));
        self::assertArrayNotHasKey('amount', $this->json()['data'][0]);
        $this->get('/contracts/get-options?type=work_histories&parent_id=1');
        $this->assertResponseOk();
        self::assertSame([50], array_column($this->json()['data'], 'id'));
        $this->get('/employees/lookup?context=contracts&keyword=EMP01');
        $this->assertResponseOk();
        self::assertSame([1], array_column($this->json()['data'], 'id'));
        $this->get('/employees/lookup?context=appendix-contracts&keyword=EMP01');
        $this->assertResponseCode(403);
        $this->post('/contracts/add', $this->contract());
        $this->assertResponseCode(403);
        $this->put('/contracts/edit/1', ['description' => 'Bị chặn']);
        $this->assertResponseCode(403);
        $this->delete('/contracts/delete/1');
        $this->assertResponseCode(403);
        $this->get('/contracts/1/appendices');
        $this->assertResponseCode(403);
        $this->post('/contracts/1/appendices', ['appendix_contract_type_id' => 11, 'date_effect' => '2026-06-01']);
        $this->assertResponseCode(403);
        $this->put('/contracts/1/appendices/1', ['description' => 'Bị chặn']);
        $this->assertResponseCode(403);
        $this->delete('/contracts/1/appendices/1');
        $this->assertResponseCode(403);
    }

    public function testContractFiltersProjectionAndPagination(): void
    {
        $this->grant('contracts', 'view');
        for ($id = 1; $id <= 13; $id++) {
            $data = $this->contract();
            $data['contract_no'] = 'TEST-' . str_pad((string)$id, 2, '0', STR_PAD_LEFT);
            $data['status'] = $id < 13 ? '0' : 'OLD';
            $data['is_deleted'] = $id === 12 ? 1 : ($id === 13 ? null : 0);
            $this->db->insert('contracts', $data + ['id' => $id, 'allowance_value1' => 'PRIVATE-FIXTURE']);
        }
        $this->get('/contracts/get-list?employee_id=1&keyword=TEST&contract_type_id=10&date_from=2026-04-01&date_to=2026-04-01&status=0&page=2&page_size=10&sort_by=contract_no&sort_direction=asc');
        $this->assertResponseOk();
        $data = $this->json();
        self::assertSame(['total' => 11, 'page' => 2, 'page_size' => 10], $data['meta']);
        self::assertSame([11], array_column($data['data'], 'id'));
        self::assertSame('Nhân viên mẫu', $data['data'][0]['employee_name']);
        self::assertArrayNotHasKey('allowance_value1', $data['data'][0]);
        $this->get('/contracts/get-list');
        $this->assertResponseOk();
        self::assertSame(11, $this->json()['meta']['total']);
        $this->get('/contracts/view/13');
        $this->assertResponseCode(404);
        $this->get('/contracts/get-list?date_from=2026-04-02&date_to=2026-04-01');
        $this->assertResponseCode(400);
    }

    public function testContractInputDatesSalaryAndNumber(): void
    {
        $this->grant('contracts', 'view', 'create', 'edit', 'delete');
        $record = $this->contract();
        $this->post('/contracts/add', []);
        $this->assertResponseCode(422);
        foreach ([
            ['employee_id', 3], ['contract_type_id', 99], ['work_history_id', 51],
            ['salary_rank_detail_id', 31], ['salary_currency_id', 99], ['date_start', '2026-02-30'],
            ['date_start', '0999-12-31'],
            ['date_end', '2026-03-31'], ['personal_rate', '2.00001'],
        ] as [$field, $invalid]) {
            $this->post('/contracts/add', array_replace($record, [$field => $invalid]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->json()['errors']);
        }
        $this->post('/contracts/add', $record + [
            'basic_salary' => '15000000.001', 'insurance_salary' => 'Theo thỏa thuận',
            'allowance_value9' => '0', 'personal_rate' => '1.2345',
            'created_by' => 'fake', 'modified_by' => 'fake', 'is_deleted' => 1, 'id' => 99,
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        self::assertNotSame(99, $id);
        $stored = $this->row('contracts', $id);
        self::assertSame('19', $stored['created_by']);
        self::assertSame('15000000.001', $stored['basic_salary']);
        self::assertSame('Theo thỏa thuận', $stored['insurance_salary']);
        self::assertNull($stored['date_end']);
        $this->post('/contracts/add', $record);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CONTRACT_NO', $this->json()['error_code']);

        $this->db->update('contracts', ['salary_currency_id' => 88, 'date_end' => '2027-04-01 15:00:00'], ['id' => $id]);
        $this->db->update('salary_rank_details', ['is_deleted' => 1], ['id' => 30]);
        $this->put('/contracts/edit/' . $id, [
            'date_end' => '', 'date_start' => '2026-04-02', 'description' => 'Sửa riêng trường',
            'created_by' => 'spoofed',
        ]);
        $this->assertResponseOk();
        $after = $this->row('contracts', $id);
        self::assertSame(30, (int)$after['salary_rank_detail_id']);
        self::assertSame(88, (int)$after['salary_currency_id']);
        self::assertSame('2026-04-02 13:14:15', $after['date_start']);
        self::assertSame('15000000.001', $after['basic_salary']);
        self::assertSame('19', $after['created_by']);
        self::assertNull($after['date_end']);
        $this->put('/contracts/edit/' . $id, ['salary_rank_id' => 21]);
        $this->assertResponseCode(422);
        $this->put('/contracts/edit/' . $id, ['salary_rank_id' => 21, 'salary_rank_detail_id' => 31]);
        $this->assertResponseOk();
        self::assertSame('15000000.001', $this->row('contracts', $id)['basic_salary']);

        $this->get('/contracts/edit/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('id="formContract"');
        $this->assertResponseContains('data-currency-field="salary_currency_id"');
        $this->assertResponseNotContains('id="gridAppendices"');
        $this->get('/contracts/details/' . $id);
        $this->assertResponseOk();
        $this->assertResponseNotContains('id="saveContract"');
        $this->delete('/contracts/delete/' . $id);
        $this->assertResponseOk();
        $this->post('/contracts/add', array_replace($record, ['salary_rank_detail_id' => null]));
        $this->assertResponseOk();
    }

    public function testAppendixIsScopedToParentAndKeepsOriginalTerms(): void
    {
        $this->grant('contracts', 'view', 'create', 'edit', 'delete');
        $this->grant('appendix_contracts', 'view', 'create', 'edit', 'delete');
        $this->db->insert('contracts', $this->contract() + [
            'id' => 1, 'basic_salary' => '12000000', 'created_by' => 'legacy',
        ]);
        $this->db->insert('contracts', array_replace($this->contract(), ['contract_no' => 'TEST-OTHER', 'employee_id' => 2, 'work_history_id' => 51]) + ['id' => 2]);
        $url = '/contracts/1/appendices';
        $this->get('/contracts/get-options?context=appendix&contract_id=1');
        $this->assertResponseOk();
        self::assertSame([11], array_column($this->json()['data']['app_contract_types'], 'id'));
        $this->post('/contracts/99/appendices', ['appendix_contract_type_id' => 11, 'date_effect' => '2026-06-01']);
        $this->assertResponseCode(404);
        foreach ([
            ['appendix_contract_type_id', 99], ['date_end', '2026-05-01'], ['work_history_id', 51],
        ] as [$field, $value]) {
            $this->post($url, array_replace(['appendix_contract_type_id' => 11, 'date_effect' => '2026-06-01'], [$field => $value]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->json()['errors']);
        }

        $this->post($url, [
            'appendix_contract_type_id' => 11, 'date_effect' => '2026-06-01',
            'basic_salary' => '17000000.25', 'employee_id' => 2, 'contract_id' => 2,
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $row = $this->row('appendix_contracts', $id);
        self::assertSame(1, (int)$row['contract_id']);
        self::assertSame(1, (int)$row['employee_id']);
        self::assertSame(50, (int)$row['work_history_id']);
        self::assertSame('17000000.25', $row['basic_salary']);
        $this->get('/contracts/2/appendices/' . $id);
        $this->assertResponseCode(404);
        $this->put('/contracts/2/appendices/' . $id, ['description' => 'Sai cha']);
        $this->assertResponseCode(404);
        $this->delete('/contracts/2/appendices/' . $id);
        $this->assertResponseCode(404);
        $this->delete('/contracts/delete/1');
        $this->assertResponseCode(409);
        $this->put('/contracts/edit/1', ['employee_id' => 2]);
        $this->assertResponseCode(409);

        $this->post($url, ['appendix_contract_type_id' => 11, 'date_effect' => '2026-07-01']);
        $this->assertResponseOk();
        $keep = $this->json()['data']['id'];
        $this->put($url . '/' . $id, ['date_effect' => '2026-08-01', 'date_end' => '2026-07-01']);
        $this->assertResponseCode(422);
        self::assertSame('2026-06-01 00:00:00', $this->row('appendix_contracts', $id)['date_effect']);
        $this->delete($url . '/' . $id);
        $this->assertResponseOk();
        $this->get($url);
        $this->assertResponseOk();
        self::assertSame([$keep], array_column($this->json()['data'], 'id'));
        self::assertSame('12000000', $this->row('contracts', 1)['basic_salary']);
        self::assertSame('legacy', $this->row('contracts', 1)['created_by']);
        $histories = $this->db->selectQuery()->from('work_histories')->select('id')->execute()->fetchAll('assoc');
        self::assertCount(3, $histories);
        $this->delete($url . '/' . $keep);
        $this->assertResponseOk();
        $this->delete('/contracts/delete/1');
        $this->assertResponseOk();
    }

    public function testCurrencyCatalogControlsAndReservesHistoricalIds(): void
    {
        $this->get('/currencies/get-currencies');
        $this->assertResponseCode(403);
        $this->grant('currencies', 'view');
        $this->get('/currencies');
        $this->assertResponseOk();
        $this->assertResponseContains('Danh mục tiền tệ chưa được cài đặt');
        $this->get('/currencies/get-currencies');
        $this->assertResponseCode(503);
        $this->post('/currencies/add', ['code' => 'USD', 'currency_name' => 'Dollar']);
        $this->assertResponseCode(403);
        $this->put('/currencies/edit/1', ['description' => 'Forbidden']);
        $this->assertResponseCode(403);
        $this->delete('/currencies/delete/1');
        $this->assertResponseCode(403);

        $this->installCurrencyFixture();
        $this->db->execute('CREATE TABLE business_trips (id INTEGER PRIMARY KEY, currency_id INTEGER)');
        $this->db->insert('business_trips', ['id' => 1, 'currency_id' => 300]);
        $this->db->insert('appendix_contracts', ['id' => 1, 'allowance_currency_id9' => 250, 'is_deleted' => 1]);
        $this->grant('currencies', 'create', 'edit', 'delete');
        $this->get('/currencies');
        $this->assertResponseOk();
        $this->assertResponseContains('id="gridCurrencies"');
        $this->post('/currencies/add', ['code' => '   ']);
        $this->assertResponseCode(422);
        $this->post('/currencies/add', [
            'code' => 'USD', 'currency_name' => 'Đô la Mỹ', 'is_default' => false,
            'created_by' => 'forged', 'id' => 250, 'is_deleted' => 1,
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        self::assertSame(301, $id);
        $saved = $this->row('currencies', $id);
        self::assertSame('19', $saved['created_by']);
        self::assertSame(0, (int)$saved['is_deleted']);
        $this->get('/currencies/get-currencies?keyword=Đô%20la');
        $this->assertResponseOk();
        self::assertSame(['USD'], array_column($this->json()['data'], 'code'));
        $this->put('/currencies/edit/' . $id, ['description' => 'Đã chỉnh']);
        $this->assertResponseOk();
        self::assertSame('USD', $this->row('currencies', $id)['code']);

        $this->db->insert('contracts', $this->contract() + ['id' => 1, 'salary_currency_id' => $id, 'is_deleted' => 1]);
        $this->delete('/currencies/delete/' . $id);
        $this->assertResponseCode(409);
        $this->put('/currencies/edit/' . $id, ['code' => 'CAD']);
        $this->assertResponseCode(409);
        $this->db->update('contracts', ['salary_currency_id' => null], ['id' => 1]);
        $this->delete('/currencies/delete/' . $id);
        $this->assertResponseOk();
        $this->get('/currencies/view/' . $id);
        $this->assertResponseCode(404);
        $this->post('/currencies/add', ['code' => 'usd', 'currency_name' => 'Trùng']);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->json()['error_code']);
    }

    public function testDefaultCurrencyIsExplicitAndTransactional(): void
    {
        $this->installCurrencyFixture();
        $this->db->insert('currencies', ['id' => 9, 'code' => 'USD', 'currency_name' => 'Đô la Mỹ', 'is_default' => 1]);
        $this->db->insert('currencies', ['id' => 11, 'code' => 'VND', 'currency_name' => 'Đồng', 'is_default' => 0]);
        $this->grant('currencies', 'view', 'create', 'edit', 'delete');
        $this->grant('contracts', 'view');
        $original = Configure::read('HRM.singleDefaultCurrency');
        try {
            Configure::write('HRM.singleDefaultCurrency', false);
            $this->put('/currencies/edit/11', ['is_default' => 1]);
            $this->assertResponseCode(409);
            $this->get('/contracts/get-options');
            $this->assertResponseOk();
            self::assertNull($this->json()['data']['currencies']['default_id']);
            Configure::write('HRM.singleDefaultCurrency', true);
            $this->put('/currencies/edit/11', ['is_default' => 1, 'code' => 'USD']);
            $this->assertResponseCode(409);
            self::assertSame(1, (int)$this->row('currencies', 9)['is_default']);
            $this->put('/currencies/edit/11', ['is_default' => 1]);
            $this->assertResponseOk();
            self::assertSame(0, (int)$this->row('currencies', 9)['is_default']);
            self::assertSame('19', $this->row('currencies', 9)['modified_by']);
            $this->get('/contracts/get-options');
            $this->assertResponseOk();
            self::assertSame(11, $this->json()['data']['currencies']['default_id']);
            $this->delete('/currencies/delete/11');
            $this->assertResponseCode(409);
        } finally {
            Configure::write('HRM.singleDefaultCurrency', $original);
        }
    }

    public function testContractAndAppendixKeepCurrencyIdsIndependentFromAmounts(): void
    {
        $this->installCurrencyFixture();
        foreach ([[9, 'USD', 0], [11, 'VND', null], [17, 'EUR', 1]] as [$id, $code, $deleted]) {
            $this->db->insert('currencies', ['id' => $id, 'code' => $code, 'currency_name' => $code, 'is_deleted' => $deleted]);
        }
        $this->grant('contracts', 'view', 'create', 'edit');
        $this->grant('appendix_contracts', 'view', 'create', 'edit');
        $this->get('/contracts/get-options');
        $this->assertResponseOk();
        self::assertSame(['USD', 'VND'], array_column($this->json()['data']['currencies']['items'], 'code'));
        $this->post('/contracts/add', $this->contract() + [
            'salary_currency_id' => '9', 'ins_sal_currency_id' => 11, 'allowance_currency_id9' => 9,
            'basic_salary' => '9999999999999.00005', 'insurance_salary' => '900.25', 'allowance_value9' => '100.0050',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $this->db->update('contracts', [
            'allowance_currency_id1' => 87, 'allowance_currency_id2' => 17, 'allowance_currency_id3' => 0,
        ], ['id' => $id]);
        $this->get('/contracts/view/' . $id);
        $this->assertResponseOk();
        $record = $this->json()['data'];
        self::assertSame(87, $record['allowance_currency_id1']);
        self::assertContains('EUR', array_column($record['stored_currencies'], 'code'));
        $this->put('/contracts/edit/' . $id, [
            'salary_currency_id' => 11, 'ins_sal_currency_id' => '', 'description' => 'Ghi chú',
            'allowance_currency_id1' => 87, 'allowance_currency_id2' => 17, 'allowance_currency_id3' => '0',
        ]);
        $this->assertResponseOk();
        $record = $this->row('contracts', $id);
        self::assertSame(11, (int)$record['salary_currency_id']);
        self::assertNull($record['ins_sal_currency_id']);
        self::assertSame('900.25', $record['insurance_salary']);
        self::assertSame('9999999999999.00005', $record['basic_salary']);
        self::assertSame('100.0050', $record['allowance_value9']);
        self::assertSame(9, (int)$record['allowance_currency_id9']);
        self::assertSame(0, (int)$record['allowance_currency_id3']);
        foreach ([17, 87, 'USD', -1, 0, ['9']] as $invalid) {
            $this->put('/contracts/edit/' . $id, ['salary_currency_id' => $invalid]);
            $this->assertResponseCode(422);
            self::assertArrayHasKey('salary_currency_id', $this->json()['errors']);
        }
        $appendices = '/contracts/' . $id . '/appendices';
        $this->post($appendices, [
            'appendix_contract_type_id' => 11, 'date_effect' => '2026-07-01',
            'basic_salary' => '50.05500', 'salary_currency_id' => 9, 'allowance_currency_id9' => 11,
        ]);
        $this->assertResponseOk();
        $appendix = $this->json()['data']['id'];
        $this->put($appendices . '/' . $appendix, ['allowance_currency_id9' => null]);
        $this->assertResponseOk();
        $this->get($appendices . '/' . $appendix);
        $this->assertResponseOk();
        $record = $this->json()['data'];
        self::assertSame(9, $record['salary_currency_id']);
        self::assertNull($record['allowance_currency_id9']);
        self::assertSame('50.05500', $record['basic_salary']);
        self::assertSame(11, (int)$this->row('contracts', $id)['salary_currency_id']);
        $this->get('/contracts/details/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('id="contractAppendicesTab"');
        $this->assertResponseNotContains('id="addAppendixContract"');
    }

    public function testMissingPrintElementDisplaysAnErrorWithoutPrintButton(): void
    {
        $view = $this->getMockBuilder(View::class)->onlyMethods(['elementExists'])->getMock();
        $view->expects(self::once())->method('elementExists')->with('Contracts/Print/Probation')->willReturn(false);
        $view->setTemplatePath('Contracts');
        $view->set('document', ContractPrintService::sample('Probation'));
        $html = $view->render('print', 'contract_print');
        self::assertStringContainsString('Không tìm thấy mẫu in', $html);
        self::assertStringNotContainsString('window.print()', $html);
    }

    public function testPrintIgnoresLegacyTemplateColumn(): void
    {
        $this->preparePrint();
        $this->db->execute('ALTER TABLE contract_types ADD COLUMN print_template_key VARCHAR(64) NULL');
        $this->db->update('contract_types', [
            'contract_type' => 'Probation', 'print_template_key' => 'obsolete', 'export_id' => 7,
        ], ['id' => 10]);
        $this->db->insert('contracts', $this->contract() + ['id' => 1]);
        $this->get('/contracts/print/1');
        $this->assertResponseOk();
        $this->assertResponseContains('Đánh giá và kết thúc thử việc');
        $this->grant('contract_types', 'view', 'edit');
        $this->get('/contract-types/view/10');
        $data = $this->json()['data'];
        self::assertArrayNotHasKey('print_template_key', $data);
        self::assertSame(7, $data['export_id']);
        $this->put('/contract-types/edit/10', ['print_template_key' => 'untrusted']);
        $this->assertResponseCode(400);
        self::assertSame('obsolete', $this->row('contract_types', 10)['print_template_key']);
    }

    public function testPrintUsesClassificationAndStoredTermsForFiveTypes(): void
    {
        $this->preparePrint();
        $types = [
            'HDTV2M' => ['Probation', '2026-05-29', '29/05/2026'],
            'HDXD1Y' => ['FixedTerm', '2027-03-31', '31/03/2027'],
            'HDXD2Y' => ['FixedTerm', '2028-03-31', '31/03/2028'],
            'HDXD3Y' => ['FixedTerm', '2029-03-31', '31/03/2029'],
            'HDKXD' => ['Indefinite', null, 'không ấn định ngày kết thúc'],
        ];
        $id = 0;
        foreach ($types as $code => [$classification, $end, $expected]) {
            $id++;
            $this->db->insert('contract_types', [
                'id' => 10 + $id, 'code' => $code, 'contract_type_name' => $code, 'contract_type' => $classification,
            ]);
            $this->db->insert('contracts', array_replace($this->contract(), [
                'id' => $id, 'contract_no' => $code, 'contract_type_id' => 10 + $id,
                'date_signed' => '2026-03-25', 'date_end' => $end, 'basic_salary' => '12345678.1250',
                'salary_currency_id' => 9, 'allowance_value9' => '0', 'allowance_currency_id9' => 9,
            ]));
            $this->get('/contracts/print/' . $id);
            $this->assertResponseOk();
            $this->assertHeaderContains('Cache-Control', 'no-store');
            foreach ([
                $expected, '01/04/2026', '25/03/2026', 'Trần Thị An', '000000000001', 'Việt Nam',
                'Công ty Minh họa', 'Số 1, Hà Nội', 'Giám đốc', 'Hỗ trợ khách hàng', 'Cơ sở A',
                '12345678.1250 VND', 'Khoản 9 · 0 VND', ContractType::from($classification)->label(),
            ] as $value) {
                $this->assertResponseContains($value);
            }
            $this->assertResponseNotContains('Địa chỉ khác');
            $this->assertResponseNotContains('XEM-TRUOC-01');
            $this->assertResponseNotContains('Mẫu tham khảo');
            $this->assertResponseNotContains('Chưa phê duyệt');
            $this->assertResponseNotContains('— V1');
            $this->assertResponseContains(match ($classification) {
                'Probation' => 'Đánh giá và kết thúc thử việc',
                'FixedTerm' => 'Khi hết hạn',
                'Indefinite' => 'hợp đồng không xác định thời hạn',
            });
        }
        $this->get('/contracts/edit/1');
        $this->assertResponseContains('/contracts/print/1');
        $this->get('/contracts/details/1');
        $this->assertResponseContains('/contracts/print/1');
        $this->get('/contracts/get-list');
        self::assertTrue($this->json()['data'][0]['can_print']);
    }

    public function testPrintFailsClosedAndWarnsAboutMissingData(): void
    {
        $this->preparePrint();
        $this->get('/contracts/print/999');
        $this->assertResponseCode(404);
        $this->db->insert('contracts', $this->contract() + ['id' => 1]);
        $this->get('/contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('Chưa có mã phân loại hợp đồng');
        foreach (['../bad', 'unknown', 'fixedterm'] as $invalid) {
            $this->db->update('contract_types', ['contract_type' => $invalid], ['id' => 10]);
            $this->get('/contracts/print/1');
            $this->assertResponseCode(422);
            $this->assertResponseContains('không được hỗ trợ');
            $this->assertResponseNotContains('window.print()');
        }
        $this->db->update('contract_types', ['contract_type' => 'FixedTerm'], ['id' => 10]);
        $this->db->update('employees', ['employee_name' => '<script>alert(1)</script>'], ['id' => 1]);
        $this->get('/contracts/print/1');
        $this->assertResponseOk();
        $this->assertResponseContains('Thiếu mức lương');
        $this->assertResponseContains('Thiếu ngày kết thúc');
        $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
        $this->assertResponseNotContains('<script>alert(1)</script>');
        $this->db->update('contract_types', ['contract_type' => 'Indefinite'], ['id' => 10]);
        $this->db->update('contracts', ['date_end' => '2026-05-19'], ['id' => 1]);
        $this->db->update('work_histories', ['employee_id' => 2], ['id' => 50]);
        $this->get('/contracts/print/1');
        $this->assertResponseContains('Hợp đồng có ngày kết thúc đã lưu');
        $this->assertResponseNotContains('19/05/2026');
        $this->assertResponseNotContains('Hỗ trợ khách hàng');
        $this->assertResponseContains('Chưa xác định chức danh');
        $this->db->update('employees', ['org_structure_id' => 20], ['id' => 1]);
        $this->get('/contracts/print/1');
        $this->assertResponseCode(403);
        $this->get('/contracts/details/1');
        $this->assertResponseNotContains('/contracts/print/1');
        $this->get('/contracts/get-list');
        self::assertFalse($this->json()['data'][0]['can_print']);
        $this->db->update('employees', ['org_structure_id' => 11], ['id' => 1]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->get('/contracts/print/1');
        $this->assertResponseCode(403);
    }

    public function testClassificationCrudAndSyntheticPreview(): void
    {
        $this->preparePrint();
        $this->get('/contract-types/preview/Probation');
        $this->assertResponseCode(403);
        $this->grant('contract_types', 'view', 'create', 'edit', 'delete');
        $this->get('/contract-types/get-options');
        $this->assertResponseOk();
        $this->get('/contract-types');
        $this->assertResponseNotContains('print_template_key');
        $this->assertResponseNotContains('Mẫu in hợp đồng');
        $this->assertResponseContains('Xem mẫu');
        $body = (string)$this->_response->getBody();
        self::assertSame(1, preg_match('/id="contract-typesConfig">(.+?)<\/script>/s', $body, $matches));
        $config = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(array_column(ContractType::options(), 'name', 'id'), $config['contractTypes']);
        foreach (ContractType::cases() as $type) {
            $this->assertResponseContains('data-preview="/contract-types/preview/' . $type->value . '"');
            $this->assertResponseContains($type->label());
        }
        $this->post('/contract-types/add', [
            'code' => 'OTHER', 'contract_type_name' => 'Loại mẫu', 'contract_type' => 'FixedTerm',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        foreach (ContractType::values() as $classification) {
            $this->get('/contract-types/preview/' . $classification);
            $this->assertResponseOk();
            $this->assertResponseContains('XEM-TRUOC-01');
            $this->assertResponseContains('Xem trước');
            $this->assertResponseContains(ContractType::from($classification)->label());
            $this->assertResponseNotContains('Dữ liệu giả lập');
            $this->assertResponseNotContains('Mẫu tham khảo');
            $this->put('/contract-types/edit/' . $id, ['contract_type' => $classification]);
            $this->assertResponseOk();
            $this->get('/contract-types/view/' . $id);
            self::assertSame($classification, $this->json()['data']['contract_type']);
        }
        $this->get('/contract-types/preview/invalid');
        $this->assertResponseCode(404);
        $this->assertResponseContains('không được hỗ trợ');
        $this->put('/contract-types/edit/' . $id, ['contract_type' => 'UNKNOWN']);
        $this->assertResponseCode(422);
        self::assertSame('Indefinite', $this->row('contract_types', $id)['contract_type']);
        $this->db->update('contract_types', ['contract_type' => 'LEGACY_CLASS'], ['id' => $id]);
        $this->put('/contract-types/edit/' . $id, ['description' => 'Cập nhật ghi chú']);
        $this->assertResponseOk();
        self::assertSame('LEGACY_CLASS', $this->row('contract_types', $id)['contract_type']);
        $this->delete('/contract-types/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('contract_types', $id)['is_deleted']);
    }

    public function testAppContractTypeClassificationAndPreview(): void
    {
        $this->grant('app_contract_types', 'view', 'create', 'edit', 'delete');
        foreach ([
            'app_contract_type VARCHAR(32)', 'description TEXT', 'export_id INTEGER',
            'created_by TEXT', 'modified_by TEXT', 'created DATETIME', 'modified DATETIME',
        ] as $field) {
            $this->db->execute("ALTER TABLE app_contract_types ADD COLUMN $field");
        }
        $this->get('/app-contract-types');
        $this->assertResponseOk();
        $this->assertResponseContains('Phân loại phụ lục hợp đồng');
        $this->assertResponseContains('name="app_contract_type"');
        $this->post('/app-contract-types/add', [
            'code' => 'PL', 'app_contract_type_name' => 'Loại phụ lục', 'app_contract_type' => 'Extend',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        foreach (AppContractType::cases() as $case) {
            $this->put('/app-contract-types/edit/' . $id, ['app_contract_type' => $case->value]);
            $this->assertResponseOk();
            $this->get('/app-contract-types/view/' . $id);
            self::assertSame($case->value, $this->json()['data']['app_contract_type']);
            $this->get('/app-contract-types/preview/' . $case->value);
            $this->assertResponseOk();
            $this->assertResponseContains($case->label());
            $this->assertResponseContains('XEM-TRUOC-PL');
            $this->assertResponseContains('In phụ lục');
            $this->assertResponseContains('class="signatures"');
        }
        $this->get('/app-contract-types/get-app-contract-types');
        $this->assertResponseOk();
        self::assertSame(['Transfer', null], array_column($this->json()['data'], 'app_contract_type'));
        foreach (['transfer', '../Extend', ['Extend']] as $invalid) {
            $this->put('/app-contract-types/edit/' . $id, ['app_contract_type' => $invalid]);
            $this->assertResponseCode(422);
            self::assertArrayHasKey('app_contract_type', $this->json()['errors']);
        }
        $this->get('/app-contract-types/preview/invalid');
        $this->assertResponseCode(404);
        $this->delete('/app-contract-types/delete/' . $id);
        $this->assertResponseOk();
    }

    public function testAppendixPrintUsesStoredTermsWithoutWriting(): void
    {
        $this->prepareAppendixPrint();
        $this->grant('basic_salaries', 'view');
        $contract = $this->row('contracts', 1);
        $appendix = $this->row('appendix_contracts', 1);
        $employee = $this->row('employees', 1);
        $history = $this->row('work_histories', 50);
        foreach (AppContractType::cases() as $case) {
            $this->db->update('app_contract_types', ['app_contract_type' => $case->value], ['id' => 11]);
            $this->get('/app-contracts/print/1');
            $this->assertResponseOk();
            $this->assertHeaderContains('Cache-Control', 'no-store');
            foreach ([
                $case->label(), 'PL-01', 'SO-001', '25/03/2026', '01/07/2026', '31/12/2026',
                'Trần Thị An', 'Công ty Minh họa', 'Giám đốc', 'class="signatures"', 'In phụ lục',
            ] as $expected) {
                $this->assertResponseContains($expected);
            }
            $this->assertResponseNotContains('XEM-TRUOC-PL');
            $this->assertResponseNotContains('<script>alert(1)</script>');
            $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
            if ($case === AppContractType::SalPromotion) {
                foreach (['12000000.50 VND', '15000000 VND', 'Khoản 1 · 500000 VND', 'Khoản 1 · 0 VND'] as $expected) {
                    $this->assertResponseContains($expected);
                }
            } else {
                $this->assertResponseNotContains('15000000');
                $this->assertResponseNotContains('12000000');
            }
            if ($case === AppContractType::Transfer) {
                foreach (['Phòng dịch vụ', 'Khoa Nội', 'Hỗ trợ khách hàng', 'Điều dưỡng', 'Chuyên viên',
                    'Trưởng nhóm', 'Cơ sở A', 'Cơ sở B'] as $expected) {
                    $this->assertResponseContains($expected);
                }
            }
            if ($case === AppContractType::Extend) {
                $this->assertResponseContains('Thời hạn của hợp đồng lao động giữ nguyên');
            }
            self::assertSame($contract, $this->row('contracts', 1));
            self::assertSame($appendix, $this->row('appendix_contracts', 1));
            self::assertSame($employee, $this->row('employees', 1));
            self::assertSame($history, $this->row('work_histories', 50));
        }
        $this->get('/contracts/1/appendices');
        self::assertTrue($this->json()['data'][0]['can_print']);
        foreach (['edit', 'details'] as $action) {
            $this->get('/contracts/' . $action . '/1');
            $this->assertResponseContains('app-contracts');
            $this->assertResponseContains('appendixPrint');
        }
    }

    public function testAppendixPrintRejectsMissingAndUnauthorizedRecords(): void
    {
        $this->prepareAppendixPrint();
        $this->get('/app-contracts/print/99');
        $this->assertResponseCode(404);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('Loại phụ lục hợp đồng chưa được cấu hình phân loại.');
        $this->db->update('app_contract_types', ['app_contract_type' => 'SalPromotion'], ['id' => 11]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(403);
        $this->assertResponseNotContains('15000000');
        $this->get('/contracts/1/appendices');
        self::assertFalse($this->json()['data'][0]['can_print']);
        $this->db->update('app_contract_types', ['app_contract_type' => 'Transfer'], ['id' => 11]);
        $this->db->update('appendix_contracts', ['work_history_id' => 50], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('lịch sử công tác');
        $this->db->update('employees', ['org_structure_id' => 20], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(403);
        $this->db->update('employees', ['org_structure_id' => 11], ['id' => 1]);
        $this->db->update('contracts', ['is_deleted' => 1], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(404);
        $this->db->update('contracts', ['is_deleted' => 0], ['id' => 1]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 5]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(403);
        $this->get('/app-contract-types/preview/Extend');
        $this->assertResponseCode(403);
    }

    public function testAppendixPrintRejectsInvalidClassificationAndIncompleteTerms(): void
    {
        $this->prepareAppendixPrint();
        $this->db->update('app_contract_types', ['app_contract_type' => '../Extend'], ['id' => 11]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('không được hỗ trợ');
        $this->db->update('app_contract_types', ['app_contract_type' => 'Extend'], ['id' => 11]);
        $this->db->update('appendix_contracts', ['description' => null, 'date_end' => null], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('nội dung gia hạn');
        $this->assertResponseContains('ngày kết thúc áp dụng');
        $this->assertResponseNotContains('window.print()');
        $this->grant('basic_salaries', 'view');
        $this->db->update('app_contract_types', ['app_contract_type' => 'SalPromotion'], ['id' => 11]);
        $this->db->update('appendix_contracts', ['basic_salary' => null], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(422);
        $this->assertResponseContains('lương trong phụ lục');
        $this->db->update('appendix_contracts', ['employee_id' => 2], ['id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(409);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 1]);
        $this->get('/app-contracts/print/1');
        $this->assertResponseCode(403);
    }

    public function testAppContractTypesBeforeClassificationColumn(): void
    {
        $this->grant('app_contract_types', 'view', 'edit');
        $this->get('/app-contract-types');
        $this->assertResponseOk();
        $this->assertResponseNotContains('name="app_contract_type"');
        $this->get('/app-contract-types/view/11');
        $this->assertResponseOk();
        self::assertArrayNotHasKey('app_contract_type', $this->json()['data']);
        $this->put('/app-contract-types/edit/11', ['app_contract_type' => 'Extend']);
        $this->assertResponseCode(422);
        $this->get('/app-contract-types/preview/Extend');
        $this->assertResponseOk();
    }

    private function prepareAppendixPrint(): void
    {
        $this->preparePrint();
        $this->grant('appendix_contracts', 'view', 'print', 'edit');
        $this->db->execute('ALTER TABLE app_contract_types ADD COLUMN app_contract_type VARCHAR(32)');
        $this->db->insert('contracts', $this->contract() + [
            'id' => 1, 'date_signed' => '2026-03-25', 'basic_salary' => '12000000.50',
            'salary_currency_id' => 9, 'allowance_value1' => '500000', 'allowance_currency_id1' => 9,
        ]);
        $this->db->insert('org_structures', [
            'id' => 12, 'parent_id' => 10, 'org_structure_name' => 'Khoa Nội', 'company_id' => 1, 'is_deleted' => 0,
        ]);
        $this->db->insert('positions', ['id' => 2, 'position_name' => 'Trưởng nhóm']);
        $this->db->insert('job_titles', ['id' => 3, 'job_title_name' => 'Điều dưỡng']);
        $this->db->insert('locations', ['id' => 2, 'location_name' => 'Cơ sở B', 'address' => 'Số 3, Hà Nội']);
        $this->db->insert('work_histories', [
            'id' => 53, 'employee_id' => 1, 'org_structure_id' => 12, 'position_id' => 2,
            'job_title_id' => 3, 'location_id' => 2, 'date_effective' => '2026-07-01 00:00:00', 'is_deleted' => 0,
        ]);
        $this->db->insert('appendix_contracts', [
            'id' => 1, 'code' => 'PL-01', 'contract_id' => 1, 'employee_id' => 1, 'work_history_id' => 53,
            'appendix_contract_type_id' => 11, 'date_signed' => '2026-06-25', 'date_effect' => '2026-07-01',
            'date_end' => '2026-12-31', 'employee_signed_id' => 2, 'description' => '<script>alert(1)</script>',
            'basic_salary' => '15000000', 'salary_currency_id' => 9, 'allowance_value1' => '0', 'allowance_currency_id1' => 9,
        ]);
    }

    private function preparePrint(): void
    {
        $this->installCurrencyFixture();
        $this->db->insert('currencies', ['id' => 9, 'code' => 'VND', 'currency_name' => 'Đồng']);
        foreach ([
            'description TEXT', 'contract_type TEXT', 'is_social_ins BOOLEAN',
            'is_health_ins BOOLEAN', 'is_un_employ_ins BOOLEAN', 'next_contract_id INTEGER', 'day_expire_warning INTEGER',
            'export_id INTEGER', 'created_by TEXT', 'modified_by TEXT', 'created DATETIME', 'modified DATETIME',
        ] as $field) {
            $this->db->execute("ALTER TABLE contract_types ADD COLUMN $field");
        }
        foreach ([
            'org_structure_id INTEGER', 'dob DATETIME', 'gender TEXT', 'id_number TEXT', 'passport_no TEXT',
            'permanent_address TEXT', 'temporary_address TEXT', 'nationality_id INTEGER',
            'permanent_country_id INTEGER', 'permanent_province_id INTEGER', 'permanent_district_id INTEGER',
            'permanent_ward_id INTEGER', 'temporary_country_id INTEGER', 'temporary_province_id INTEGER',
            'temporary_district_id INTEGER', 'temporary_ward_id INTEGER',
        ] as $field) {
            $this->db->execute("ALTER TABLE employees ADD COLUMN $field");
        }
        foreach ([
            'org_structure_id INTEGER', 'position_id INTEGER', 'job_title_id INTEGER', 'location_id INTEGER',
            'date_effective DATETIME', 'date_expiry DATETIME',
        ] as $field) {
            $this->db->execute("ALTER TABLE work_histories ADD COLUMN $field");
        }
        foreach ([
            'org_structures' => 'id INTEGER PRIMARY KEY, parent_id INTEGER, org_structure_name TEXT, company_id INTEGER, is_deleted BOOLEAN',
            'companies' => 'id INTEGER PRIMARY KEY, company_name TEXT, address TEXT',
            'positions' => 'id INTEGER PRIMARY KEY, position_name TEXT',
            'locations' => 'id INTEGER PRIMARY KEY, location_name TEXT, address TEXT',
            'job_titles' => 'id INTEGER PRIMARY KEY, job_title_name TEXT',
            'nationalities' => 'id INTEGER PRIMARY KEY, code TEXT, nationality_name TEXT, is_deleted BOOLEAN',
        ] as $table => $fields) {
            $this->db->execute("CREATE TABLE $table ($fields)");
        }
        $this->db->insert('companies', ['id' => 1, 'company_name' => 'Công ty Minh họa', 'address' => 'Số 1, Hà Nội']);
        $this->db->insert('org_structures', ['id' => 10, 'org_structure_name' => 'Khối', 'is_deleted' => 0]);
        $this->db->insert('org_structures', [
            'id' => 11, 'parent_id' => 10, 'org_structure_name' => 'Phòng dịch vụ', 'company_id' => 1, 'is_deleted' => 0,
        ]);
        $this->db->insert('org_structures', ['id' => 20, 'org_structure_name' => 'Ngoài phạm vi', 'is_deleted' => 0]);
        $this->db->insert('positions', ['id' => 1, 'position_name' => 'Chuyên viên']);
        $this->db->insert('locations', ['id' => 1, 'location_name' => 'Cơ sở A', 'address' => 'Số 2, Hà Nội']);
        $this->db->insert('job_titles', ['id' => 1, 'job_title_name' => 'Hỗ trợ khách hàng']);
        $this->db->insert('job_titles', ['id' => 2, 'job_title_name' => 'Giám đốc']);
        $this->db->insert('nationalities', ['id' => 1, 'nationality_name' => 'Việt Nam', 'is_deleted' => 0]);
        $this->db->insert('employees', [
            'id' => 4, 'code' => 'QL', 'employee_name' => 'Quản lý', 'org_structure_id' => 10, 'is_deleted' => 0,
        ]);
        $this->db->update('users', ['employee_id' => 4], ['id' => 19]);
        $this->db->update('employees', [
            'org_structure_id' => 11, 'employee_name' => 'Trần Thị An', 'dob' => '1995-01-01 00:00:00',
            'gender' => 'Female', 'nationality_id' => 1, 'id_number' => '000000000001',
            'temporary_address' => 'Số 3, Hà Nội', 'permanent_address' => 'Địa chỉ khác',
        ], ['id' => 1]);
        $this->db->update('work_histories', [
            'org_structure_id' => 11, 'location_id' => 1, 'job_title_id' => 1, 'position_id' => 1,
            'date_effective' => '2025-01-01 00:00:00',
        ], ['id' => 50]);
        $this->db->update('work_histories', [
            'job_title_id' => 2, 'date_effective' => '2025-01-01 00:00:00',
        ], ['id' => 51]);
        $this->grant('contracts', 'view', 'print', 'edit');
    }

    private function installCurrencyFixture(): void
    {
        $this->db->execute('CREATE TABLE currencies (
            id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT COLLATE NOCASE, currency_name TEXT, is_default BOOLEAN DEFAULT NULL,
            description TEXT, created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, is_deleted BOOLEAN DEFAULT NULL
        )');
    }

    private function contract(): array
    {
        return [
            'code' => 'CT-MẪU', 'contract_no' => 'SO-001', 'employee_id' => 1, 'contract_type_id' => 10,
            'date_start' => '2026-04-01 13:14:15', 'work_history_id' => 50,
            'salary_rank_id' => 20, 'salary_rank_detail_id' => 30, 'employee_signed_id' => 2, 'status' => '0',
        ];
    }

    private function row(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function grant(string $module, string ...$operations): void
    {
        foreach ($operations as $operation) {
            $code = $module . '.' . $operation;
            $this->db->insert('permissions', ['code' => $code]);
            $permission = $this->db->selectQuery()->from('permissions')->select('id')->where(['code' => $code])
                ->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $permission['id'], 'is_allowed' => 1]);
        }
    }

    private function json(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class ContractManagementTestApplication extends Application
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
