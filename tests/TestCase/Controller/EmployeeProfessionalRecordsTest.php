<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class EmployeeProfessionalRecordsTest extends TestCase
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
        $recordColumns = 'id INTEGER PRIMARY KEY, created_by TEXT, modified_by TEXT, created DATETIME, modified DATETIME, is_deleted BOOLEAN';
        foreach ([
            'employee_qualifications' => $recordColumns . ', code TEXT, employee_id INTEGER, graduation_id INTEGER, subject TEXT, academy TEXT, grade TEXT, year INTEGER, description TEXT',
            'employee_certificates' => $recordColumns . ', code TEXT, employee_id INTEGER, speciality TEXT, place_issue TEXT, date_issue DATETIME, date_expired DATETIME, is_practicing BOOLEAN, description TEXT',
            'employee_bank_accounts' => $recordColumns . ', code TEXT, employee_id INTEGER, is_transfer BOOLEAN, is_cash BOOLEAN, bank_id_1 INTEGER, bank_branch_1 TEXT, account_name TEXT, account_no TEXT, iban TEXT, swift_code TEXT, sort_code TEXT, date_expiry_1 DATETIME, bank_id_2 INTEGER, bank_branch_2 TEXT, account_name_2 TEXT, account_no_2 TEXT, iban_2 TEXT, swift_code_2 TEXT, sort_code_2 TEXT, date_expiry_2 DATETIME, description TEXT',
            'employee_document_requests' => $recordColumns . ', code TEXT, employee_id INTEGER, document_request_id INTEGER, is_submit BOOLEAN, description TEXT',
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, mobile_phone TEXT, status TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'graduations' => 'id INTEGER PRIMARY KEY, code TEXT, graduation_name TEXT, is_deleted BOOLEAN',
            'banks' => 'id INTEGER PRIMARY KEY, code TEXT, bank_name TEXT, is_deleted BOOLEAN',
            'document_requests' => 'id INTEGER PRIMARY KEY, code TEXT, paper_type_name TEXT, is_deleted BOOLEAN',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $name => $fields) {
            $this->db->execute("CREATE TABLE $name ($fields)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', [
            'id' => 1, 'code' => 'NV001', 'employee_name' => 'Nhân viên mẫu', 'mobile_phone' => 'private-fixture',
            'date_quit' => '2022-04-02 08:00:00', 'is_deleted' => 0,
        ]);
        $this->db->insert('employees', ['id' => 2, 'code' => 'NV002', 'employee_name' => 'Lịch sử NULL', 'is_deleted' => null]);
        $this->db->insert('employees', ['id' => 3, 'code' => 'NV003', 'employee_name' => 'Hồ sơ xóa mềm', 'is_deleted' => 1]);
        $this->db->insert('graduations', ['id' => 10, 'code' => 'GR', 'graduation_name' => 'Tốt nghiệp mẫu', 'is_deleted' => null]);
        $this->db->insert('banks', ['id' => 11, 'code' => 'BANK', 'bank_name' => 'Ngân hàng mô phỏng', 'is_deleted' => 0]);
        $this->db->insert('document_requests', ['id' => 12, 'code' => 'DOC', 'paper_type_name' => 'Giấy tờ mô phỏng', 'is_deleted' => 0]);
        $this->db->insert('document_requests', ['id' => 13, 'code' => 'OLD', 'paper_type_name' => 'Loại đã xóa', 'is_deleted' => 1]);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach ([
            'EmployeeQualifications', 'EmployeeCertificates', 'EmployeeBankAccounts', 'EmployeeDocumentRequests',
            'Employees', 'Graduations', 'DocumentRequests', 'Banks', 'BankOne', 'BankTwo', 'Users', 'UserRoles', 'UserPermissions',
        ] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(ProfessionalRecordsTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testQualificationsPreserveAuditAndLegacyRelations(): void
    {
        $url = '/employee-qualifications';
        $this->post($url . '/add', ['employee_id' => 1]);
        $this->assertResponseCode(403);
        $this->grant('employee_qualifications', 'view', 'create', 'edit', 'delete');
        $this->post($url . '/add', ['graduation_id' => 10, 'year' => '-1']);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('employee_id', $this->json()['errors']);
        self::assertArrayHasKey('year', $this->json()['errors']);
        foreach ([3, 99] as $employeeId) {
            $this->post($url . '/add', ['employee_id' => $employeeId]);
            $this->assertResponseCode(422);
            self::assertArrayHasKey('employee_id', $this->json()['errors']);
        }

        foreach ([1, 2] as $employeeId) {
            $this->post($url . '/add', [
                'employee_id' => $employeeId, 'graduation_id' => 10, 'code' => 'TRÙNG-MÃ', 'subject' => ' Chuyên ngành ',
                'created_by' => 'forged', 'is_deleted' => 1, 'id' => 99,
            ]);
            $this->assertResponseOk();
        }
        $this->db->update('employee_qualifications', ['is_deleted' => null], ['id' => 1]);
        $this->get($url . '/get-list?graduation_id=10&employee_id=1');
        $this->assertResponseOk();
        $record = $this->json()['data'][0];
        self::assertSame(1, $record['id']);
        self::assertSame('Tốt nghiệp mẫu', $record['graduation_name']);
        self::assertSame('Chuyên ngành', $record['subject']);
        $this->put($url . '/edit/1', ['year' => '2020', 'modified_by' => 'forged']);
        $this->assertResponseOk();
        $stored = $this->row('employee_qualifications', 1);
        self::assertSame('19', $stored['created_by']);
        self::assertSame('19', $stored['modified_by']);
        self::assertSame(10, (int)$stored['graduation_id']);
        self::assertSame(2020, (int)$stored['year']);
        $this->delete($url . '/delete/1');
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('employee_qualifications', 1)['is_deleted']);
        self::assertNotNull($this->row('employees', 1)['date_quit']);
        $this->get($url . '/view/1');
        $this->assertResponseCode(404);
    }

    public function testCertificateDatesAndNullableFlags(): void
    {
        $url = '/employee-certificates';
        $this->grant('employee_certificates', 'view', 'create', 'edit');
        $this->post($url . '/add', ['employee_id' => 1, 'date_issue' => '2026-02-30', 'is_practicing' => 2]);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_issue', $this->json()['errors']);
        self::assertArrayHasKey('is_practicing', $this->json()['errors']);

        $this->post($url . '/add', [
            'employee_id' => 1, 'code' => 'Chứng chỉ mẫu', 'date_issue' => '2024-02-29 10:30:12', 'is_practicing' => '0',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $this->get($url . '/view/' . $id);
        $this->assertResponseOk();
        self::assertSame('2024-02-29 10:30:12', $this->json()['data']['date_issue']);
        self::assertNull($this->json()['data']['date_expired']);

        $this->put($url . '/edit/' . $id, ['date_expired' => '2024-02-29 09:00:00', 'code' => 'Không lưu']);
        $this->assertResponseCode(422);
        self::assertSame('Chứng chỉ mẫu', $this->row('employee_certificates', $id)['code']);
        $this->put($url . '/edit/' . $id, ['date_expired' => '2024-03-01']);
        $this->assertResponseOk();
        $this->put($url . '/edit/' . $id, ['date_expired' => null]);
        $this->assertResponseOk();
        self::assertNull($this->row('employee_certificates', $id)['date_expired']);
        $this->get($url . '/get-list?is_practicing=0');
        $this->assertResponseOk();
        self::assertSame(1, $this->json()['meta']['total']);
        $this->delete($url . '/delete/' . $id);
        $this->assertResponseCode(403);
    }

    public function testBankAccountNumberIsPrivateAndPreservesLeadingZeroes(): void
    {
        $url = '/employee-bank-accounts';
        $this->grant('employee_bank_accounts', 'view', 'create', 'edit');
        $this->post($url . '/add', [
            'employee_id' => 1, 'bank_id_1' => 11, 'account_no' => '000012345678', 'account_no_2' => '0007',
            'iban' => 'IBAN-FIXTURE-ONLY', 'is_transfer' => '1', 'is_cash' => '1',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $this->assertResponseNotContains('000012345678');
        $this->get($url . '/get-list?bank_id_1=11');
        $this->assertResponseOk();
        $this->assertHeader('Cache-Control', 'no-store');
        $this->assertResponseNotContains('000012345678');
        $this->assertResponseNotContains('IBAN-FIXTURE-ONLY');
        self::assertSame('********5678', $this->json()['data'][0]['account_no_masked']);
        self::assertSame('****', $this->json()['data'][0]['account_no_2_masked']);
        $this->get($url . '/view/' . $id);
        $this->assertResponseOk();
        self::assertSame('000012345678', $this->json()['data']['account_no']);
        $this->put($url . '/edit/' . $id, ['bank_id_1' => 99, 'account_no' => '0000']);
        $this->assertResponseCode(422);
        self::assertSame('000012345678', $this->row('employee_bank_accounts', $id)['account_no']);
        $token = (new CsrfProtectionMiddleware())->createToken();
        $this->cookie('csrfToken', $token);
        $this->configRequest(['headers' => ['Content-Type' => 'application/json', 'X-CSRF-Token' => $token]]);
        $this->put($url . '/edit/' . $id, json_encode(['account_no' => 1234], JSON_THROW_ON_ERROR));
        $this->assertResponseCode(422);

        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 1]);
        $this->get($url . '/view/' . $id);
        $this->assertResponseCode(403);
        $this->assertResponseNotContains('000012345678');
    }

    public function testDocumentSubmissionTrackingKeepsSourceStatesAndNoWorkflow(): void
    {
        $url = '/employee-document-requests';
        $this->grant('employee_document_requests', 'view', 'create', 'edit', 'delete');
        $this->post($url . '/add', ['employee_id' => 2, 'document_request_id' => 13]);
        $this->assertResponseCode(422);
        $this->get($url . '/get-options');
        $this->assertResponseOk();
        self::assertSame([12], array_column($this->json()['data'], 'id'));
        $this->post($url . '/add', ['employee_id' => 2, 'document_request_id' => 12]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        self::assertSame(0, (int)$this->row('employee_document_requests', $id)['is_submit']);

        $this->db->insert('employee_document_requests', ['id' => 20, 'employee_id' => 2, 'document_request_id' => 12, 'is_submit' => null]);
        $this->get($url . '/get-list?employee_id=2&is_submit=0');
        $this->assertResponseOk();
        self::assertSame(2, $this->json()['meta']['total']);
        $this->put($url . '/edit/' . $id, ['is_submit' => '1']);
        $this->assertResponseOk();
        $this->put($url . '/edit/' . $id, ['is_submit' => 'approved']);
        $this->assertResponseCode(422);
        self::assertSame(1, (int)$this->row('employee_document_requests', $id)['is_submit']);
        $this->put($url . '/edit/' . $id, ['is_submit' => '0']);
        $this->assertResponseOk();
        $this->delete($url . '/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('employee_document_requests', $id)['is_deleted']);
    }

    public function testLookupUsesConsumerPermissionAndProjectsOnlyIdentity(): void
    {
        $url = '/employees/lookup?context=employee-qualifications';
        $this->get($url);
        $this->assertResponseCode(403);
        $this->grant('employee_qualifications', 'view');
        $this->get($url . '&keyword=NV001');
        $this->assertResponseOk();
        self::assertSame([['id' => 1, 'name' => 'Nhân viên mẫu', 'code' => 'NV001', 'parent_id' => null]], $this->json()['data']);
        $this->assertResponseNotContains('private-fixture');
        $this->get($url . '&keyword=Lịch%20sử');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->json()['data'], 'id'));
        $this->get($url . '&keyword=NV003');
        $this->assertResponseOk();
        self::assertSame([], $this->json()['data']);

        for ($id = 30; $id < 65; $id++) {
            $this->db->insert('employees', ['id' => $id, 'code' => 'NVC' . $id, 'employee_name' => 'Fixture', 'is_deleted' => 0]);
        }
        $this->get($url . '&keyword=NVC');
        $this->assertResponseOk();
        self::assertCount(30, $this->json()['data']);
        $this->get('/employees/lookup?context=employee-bank-accounts');
        $this->assertResponseCode(403);
        $this->get('/employees/lookup?context=users');
        $this->assertResponseCode(400);
    }

    public function testEachIndexRendersIndependentGridAndModal(): void
    {
        $modules = [
            'employee-qualifications' => 'EmployeeQualifications',
            'employee-certificates' => 'EmployeeCertificates',
            'employee-bank-accounts' => 'EmployeeBankAccounts',
            'employee-document-requests' => 'EmployeeDocumentRequests',
        ];
        foreach ($modules as $route => $name) {
            $this->grant(str_replace('-', '_', $route), 'view');
            $this->get('/' . $route);
            $this->assertResponseOk();
            $this->assertResponseContains('id="grid' . $name . '"');
            $this->assertResponseContains('name="keyword"');
            $this->assertResponseContains('data-employee-lookup');
            $this->assertResponseContains('data-control="jqx-dropdown" data-field="employee_id"');
            $this->assertResponseNotContains('data-crud-action="add"');
        }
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
            $id = $this->db->selectQuery()->from('permissions')->select(['id'])
                ->where(['code' => $code])->execute()->fetch('assoc')['id'];
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function json(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class ProfessionalRecordsTestApplication extends Application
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
