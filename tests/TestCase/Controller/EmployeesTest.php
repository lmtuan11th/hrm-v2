<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Enum\MaritalStatus;
use App\Model\Table\EmployeesTable;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class EmployeesTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private EmployeesTable $employees;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated fixture.');
        }
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $fields = [
            'id INTEGER PRIMARY KEY AUTOINCREMENT',
            'code TEXT',
            'employee_name TEXT',
            'nick_name TEXT',
            'card_code TEXT',
            'date_card_code DATETIME',
            'dob DATETIME',
            'yob INTEGER',
            'place_of_birth_id INTEGER',
            'place_of_birth TEXT',
            'gender TEXT',
            'marital_status TEXT',
            'employee_type_id INTEGER',
            'employee_group_id INTEGER',
            'employee_level_id INTEGER',
            'org_structure_id INTEGER',
            'location_id INTEGER',
            'position_id INTEGER',
            'job_title_id INTEGER',
            'direct_supervisor_id INTEGER',
            'senior_manager_id INTEGER',
            'labor_form_id INTEGER',
            'labor_type_id INTEGER',
            'cost_center_id INTEGER',
            'payroll_group_id INTEGER',
            'att_grade_type_id INTEGER',
            'payroll_table_id INTEGER',
            'job_rotation_type INTEGER',
            'date_effective DATETIME',
            'business_phone TEXT',
            'mobile_phone TEXT',
            'home_phone TEXT',
            'business_email TEXT',
            'private_email TEXT',
            'emergency_contact_tem_adress TEXT',
            'emergency_contact_adress TEXT',
            'emergency_contact_name TEXT',
            'emergency_relation_type TEXT',
            'emergency_contact_phone TEXT',
            'date_employment DATETIME',
            'date_end_probation DATETIME',
            'date_quit DATETIME',
            'date_quit_request DATETIME',
            'termination_type TEXT',
            'reason_resign_id INTEGER',
            'other_reason_resign TEXT',
            'is_black_list BOOLEAN',
            'back_list_reason TEXT',
            'id_number TEXT',
            'date_id_number DATETIME',
            'place_id_number_id INTEGER',
            'place_id_number TEXT',
            'passport_no TEXT',
            'date_passport DATETIME',
            'place_passport TEXT',
            'date_expiry_passport DATETIME',
            'annual_leave_days DOUBLE',
            'nationality_id INTEGER',
            'origin_id INTEGER',
            'origin_country TEXT',
            'pit_code TEXT',
            'date_pit_code DATETIME',
            'place_pit_code TEXT',
            'ethnic_id INTEGER',
            'religion_id INTEGER',
            'graduation_id INTEGER',
            'education_id INTEGER',
            'temporary_country_id INTEGER',
            'temporary_province_id INTEGER',
            'temporary_district_id INTEGER',
            'temporary_ward_id INTEGER',
            'temporary_address TEXT',
            'permanent_country_id INTEGER',
            'permanent_province_id INTEGER',
            'permanent_district_id INTEGER',
            'permanent_ward_id INTEGER',
            'permanent_address TEXT',
            'household_name TEXT',
            'household_phone TEXT',
            'household_book_no TEXT',
            'household_papers_type TEXT',
            'household_id_number TEXT',
            'house_hold_date_of_birth TEXT',
            'house_holder_relation_type TEXT',
            'house_hold_code TEXT',
            'social_ins_no TEXT',
            'social_ins_register_date DATETIME',
            'social_ins_issued_date DATETIME',
            'social_ins_issued_place TEXT',
            'socical_ins_no_join BOOLEAN',
            'status_book_social TEXT',
            'unemployment_ins_register_date DATETIME',
            'union_joined_date DATETIME',
            'health_type TEXT',
            'blood_group TEXT',
            'description_health TEXT',
            'height DOUBLE',
            'weight DOUBLE',
            'shoe_size TEXT',
            'pant_size TEXT',
            'coat_size TEXT',
            'password TEXT',
            'picture TEXT',
            'status TEXT',
            'original_employee_id INTEGER',
            'file_attached TEXT',
            'is_handover BOOLEAN',
            'date_handover DATETIME',
            'file_attached1 TEXT',
            'description TEXT',
            'user_create TEXT',
            'user_update TEXT',
            'date_create DATETIME',
            'date_update DATETIME',
            'is_deleted BOOLEAN',
            'candidate_id INTEGER',
        ];
        $this->db->execute('CREATE TABLE employees (' . implode(', ', $fields) . ')');
        foreach ([
            'org_structures' => 'id INTEGER PRIMARY KEY, parent_id INTEGER, code TEXT, org_structure_name TEXT, '
                . 'order_number INTEGER, date_start DATETIME, date_end DATETIME, is_deleted BOOLEAN',
            'positions' => 'id INTEGER PRIMARY KEY, code TEXT, position_name TEXT, is_deleted BOOLEAN',
            'job_titles' => 'id INTEGER PRIMARY KEY, code TEXT, job_title_name TEXT, position_id INTEGER, is_deleted BOOLEAN',
            'locations' => 'id INTEGER PRIMARY KEY, code TEXT, location_name TEXT, is_deleted BOOLEAN',
            'countries' => 'id INTEGER PRIMARY KEY, code TEXT, name TEXT, is_deleted BOOLEAN NOT NULL',
            'provinces' => 'id INTEGER PRIMARY KEY, country_id INTEGER, code TEXT, name TEXT, is_deleted BOOLEAN NOT NULL',
            'districts' => 'id INTEGER PRIMARY KEY, province_id INTEGER, code TEXT, name TEXT, is_deleted BOOLEAN NOT NULL',
            'wards' => 'id INTEGER PRIMARY KEY, district_id INTEGER, code TEXT, name TEXT, is_deleted BOOLEAN NOT NULL',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER, password TEXT',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
            'work_histories' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, org_structure_id INTEGER, '
                . 'position_id INTEGER, job_title_id INTEGER, date_effective DATETIME, date_expiry DATETIME, is_deleted BOOLEAN',
        ] as $name => $columns) {
            $this->db->execute("CREATE TABLE $name ($columns)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1, 'employee_id' => 1, 'password' => 'fixture-account']);
        $this->db->insert('users', ['id' => 20, 'is_active' => 1, 'employee_id' => null, 'password' => 'another-fixture']);

        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['Employees', 'OrgStructures', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->employees = $tables->get('Employees');
        $this->configApplication(EmployeeTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testListIsPagedAndUsesDepartmentDescendantsAndMinimalProjection(): void
    {
        $this->seedEmployee();
        $this->db->insert('org_structures', ['id' => 10, 'org_structure_name' => 'Khối', 'is_deleted' => 0]);
        $this->db->insert('org_structures', ['id' => 11, 'parent_id' => 10, 'org_structure_name' => 'Phòng', 'is_deleted' => 0]);
        $this->db->insert('org_structures', ['id' => 20, 'org_structure_name' => 'Khối khác', 'is_deleted' => null]);
        $this->db->update('employees', ['org_structure_id' => 11], ['id' => 1]);
        for ($id = 2; $id <= 24; $id++) {
            $this->db->insert('employees', [
                'id' => $id, 'code' => 'E' . $id, 'employee_name' => 'Mẫu', 'status' => '0',
                'org_structure_id' => $id === 22 ? 20 : 11, 'is_deleted' => $id >= 23 ? ($id === 23 ? 1 : null) : 0,
            ]);
        }
        $this->get('/employees/get-list');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/employees/get-list?org_structure_ids=10,20&status=0&page=2');
        $this->assertResponseOk();
        $body = $this->json();
        self::assertSame(['total' => 22, 'page' => 2, 'page_size' => 20], $body['meta']);
        self::assertCount(2, $body['data']);

        $this->get('/employees/get-list?code=000&employee_name=vi%C3%AAn&mobile_phone=0123&org_structure_id=10');
        $this->assertResponseOk();
        $record = $this->json()['data'][0];
        self::assertSame(1, $record['id']);
        self::assertSame('Phòng', $record['org_structure_name']);
        foreach (['password', 'id_number', 'mobile_phone', 'user_create'] as $privateField) {
            self::assertArrayNotHasKey($privateField, $record);
        }
        $this->get('/employees/get-list?org_structure_ids=99');
        $this->assertResponseOk();
        self::assertSame([], $this->json()['data']);
        $this->get('/employees/get-list?keyword=0123');
        $this->assertResponseOk();
        self::assertSame([1], array_column($this->json()['data'], 'id'));
        $this->get('/employees/get-list?org_structure_ids=' . implode(',', array_fill(0, 201, '10')));
        $this->assertResponseCode(400);
        $this->get('/employees/get-list?date_from=2026-02-30');
        $this->assertResponseCode(400);
    }

    public function testWriteAuthorizationAuditAndUserLinkArePreserved(): void
    {
        $this->seedEmployee();
        $this->get('/employees/view/1');
        $this->assertResponseCode(403);
        $this->post('/employees/add', ['code' => 'E2', 'employee_name' => 'Mẫu']);
        $this->assertResponseCode(403);
        $this->put('/employees/edit/1', ['status' => '0']);
        $this->assertResponseCode(403);
        $this->delete('/employees/delete/1');
        $this->assertResponseCode(403);
        $this->grant('view', 'create', 'edit', 'delete');

        $this->post('/employees/add', ['code' => 'E2']);
        $this->assertResponseCode(422);
        $this->post('/employees/add', ['code' => '0001', 'employee_name' => 'Trùng mã']);
        $this->assertResponseCode(409);
        $this->post('/employees/add', [
            'id' => 99, 'code' => ' E2 ', 'employee_name' => ' Nhân viên mới ', 'male' => 'ignore',
            'mobile_phone' => str_repeat('0', 33), 'dob' => '2026-02-30', 'position_id' => 999,
        ]);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('mobile_phone', $this->json()['errors']);
        self::assertArrayHasKey('dob', $this->json()['errors']);
        $this->post('/employees/add', ['code' => 'E2', 'employee_name' => 'Mẫu', 'position_id' => 999]);
        $this->assertResponseCode(422);

        $this->post('/employees/add', [
            'id' => 99, 'code' => ' E2 ', 'employee_name' => ' Nhân viên mới ', 'gender' => 'Other',
            'password' => 'forged', 'user_create' => 'forged', 'date_create' => '2000-01-01', 'is_deleted' => 1,
            'yob' => '0', 'socical_ins_no_join' => '0', 'dob' => '2000-02-29',
        ]);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $new = $this->employees->get($id);
        self::assertNotSame(99, $id);
        self::assertSame('E2', $new->code);
        self::assertSame('Nhân viên mới', $new->employee_name);
        self::assertNull($new->marital_status);
        self::assertSame('19', $new->user_create);
        self::assertNotNull($new->date_create);
        self::assertFalse($new->is_deleted);
        self::assertSame(0, $new->yob);
        self::assertFalse($new->socical_ins_no_join);
        self::assertNull($new->password);

        $this->put('/employees/edit/1', ['status' => '0', 'user_update' => 'false', 'password' => 'false', 'employee_id' => 2]);
        $this->assertResponseOk();
        $saved = $this->employees->get(1);
        self::assertSame('0', $saved->status);
        self::assertSame('legacy', $saved->user_create);
        self::assertSame('19', $saved->user_update);
        self::assertSame('fixture-employee', $saved->password);
        self::assertSame(0, $saved->temporary_ward_id);
        $this->get('/employees/view/1');
        $this->assertResponseOk();
        self::assertArrayNotHasKey('password', $this->json()['data']);
        self::assertArrayNotHasKey('user_update', $this->json()['data']);

        $this->delete('/employees/delete/1');
        $this->assertResponseOk();
        $this->get('/employees/view/1');
        $this->assertResponseCode(404);
        $users = $this->db->selectQuery()->from('users')->select(['id', 'employee_id', 'password'])->orderByAsc('id')
            ->execute()->fetchAll('assoc');
        self::assertSame(1, $users[0]['employee_id']);
        self::assertSame('fixture-account', $users[0]['password']);
        self::assertNull($users[1]['employee_id']);
        self::assertCount(2, $users);
    }

    public function testAddressesValidateOnlyTheChangedChainAndKeepLegacyIds(): void
    {
        $this->seedEmployee();
        $this->grant('view', 'edit');
        foreach ([
            ['countries', 1, []], ['provinces', 2, ['country_id' => 1]],
            ['districts', 3, ['province_id' => 2]], ['wards', 4, ['district_id' => 3]],
            ['wards', 5, ['district_id' => 99]],
        ] as [$table, $id, $parent]) {
            $this->db->insert($table, ['id' => $id, 'name' => 'Mẫu ' . $id, 'is_deleted' => 0, ...$parent]);
        }
        $this->get('/employees/get-options?type=wards&parent_id=3');
        $this->assertResponseOk();
        self::assertSame([4], array_column($this->json()['data'], 'id'));
        $this->get('/employees/get-options?types=users');
        $this->assertResponseCode(400);
        $base = ['permanent_country_id' => 1, 'permanent_province_id' => 2, 'permanent_district_id' => 3];
        $this->put('/employees/edit/1', $base + ['permanent_ward_id' => 5]);
        $this->assertResponseCode(422);
        self::assertNull($this->employees->get(1)->permanent_country_id);
        $this->put('/employees/edit/1', $base + ['permanent_ward_id' => 4]);
        $this->assertResponseOk();
        $this->db->update('wards', ['is_deleted' => 1], ['id' => 4]);
        $this->put('/employees/edit/1', ['description' => 'Giữ địa chỉ cũ']);
        $this->assertResponseOk();
        $this->get('/employees/view/1');
        $this->assertResponseOk();
        self::assertSame('Mẫu 4', $this->json()['data']['address_options']['permanent_ward_id']['name']);
        self::assertSame(0, $this->json()['data']['temporary_ward_id']);
        $this->put('/employees/edit/1', ['permanent_district_id' => null]);
        $this->assertResponseCode(422);
        $this->put('/employees/edit/1', ['permanent_district_id' => null, 'permanent_ward_id' => null]);
        $this->assertResponseOk();
        self::assertNull($this->employees->get(1)->permanent_ward_id);
    }

    public function testMaritalStatusOptionsAndProfileRoundTrip(): void
    {
        $this->get('/employees/get-options?types=marital_statuses');
        $this->assertResponseCode(403);
        $this->grant('view', 'create', 'edit');
        $this->get('/employees/get-options?types=marital_statuses');
        $this->assertResponseOk();
        self::assertSame(MaritalStatus::options(), $this->json()['data']['marital_statuses']);

        $this->post('/employees/add', $this->jsonPayload([
            'code' => 'E1',
            'employee_name' => 'Mẫu',
            'marital_status' => 0,
        ]));
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        self::assertSame('0', $this->employees->get($id)->marital_status);
        foreach ([null, ...MaritalStatus::values(), '0', ''] as $value) {
            $this->put('/employees/edit/' . $id, $this->jsonPayload(['marital_status' => $value]));
            $this->assertResponseOk();
            $this->get('/employees/view/' . $id);
            $this->assertResponseOk();
            $expected = $value === null || $value === '' ? null : (string)$value;
            self::assertSame($expected, $this->json()['data']['marital_status']);
        }
    }

    public function testMaritalStatusValidationAndPartialUpdates(): void
    {
        $this->seedEmployee();
        $this->grant('edit');
        $this->db->update('employees', ['marital_status' => 'legacy'], ['id' => 1]);
        $this->put('/employees/edit/1', ['description' => 'Giữ mã cũ']);
        $this->assertResponseOk();
        foreach ([-1, 6, 99, 'Married', true, false] as $value) {
            $this->put('/employees/edit/1', $this->jsonPayload(['marital_status' => $value]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey('marital_status', $this->json()['errors']);
        }
        self::assertSame('legacy', $this->employees->get(1)->marital_status);
    }

    public function testStatusOptionsUseVisibleProfilesAndPreserveStringFilterValues(): void
    {
        $this->seedEmployee();
        foreach ([['-1', 0], ['Đang làm', 0], ['0', 0], ['', 0], [null, 0], ['Ẩn', null], ['Đã xóa', 1]] as $index => [$status, $deleted]) {
            $this->db->insert('employees', ['id' => $index + 2, 'status' => $status, 'is_deleted' => $deleted]);
        }
        $this->get('/employees/get-options?types=employee_statuses');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/employees/get-options?types=employee_statuses');
        $this->assertResponseOk();
        self::assertSame([
            ['id' => '-1', 'name' => 'Trạng thái cũ (mã âm)'],
            ['id' => '0', 'name' => '0'],
            ['id' => 'Đang làm', 'name' => 'Đang làm'],
        ], $this->json()['data']['employee_statuses']);

        $this->get('/employees/get-list?status=0');
        $this->assertResponseOk();
        self::assertEqualsCanonicalizing([1, 4], array_column($this->json()['data'], 'id'));
        $this->get('/employees/get-list?status=-1');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->json()['data'], 'id'));
    }

    public function testNullableDateAndProfileChangesPreserveWorkHistories(): void
    {
        $this->seedEmployee();
        $this->db->insert('org_structures', ['id' => 10, 'org_structure_name' => 'Khối', 'is_deleted' => 0]);
        $this->db->insert('positions', ['id' => 12, 'position_name' => 'Vị trí', 'is_deleted' => 0]);
        $this->db->insert('job_titles', ['id' => 14, 'job_title_name' => 'Chức danh', 'position_id' => 12, 'is_deleted' => 0]);
        $this->db->insert('work_histories', [
            'id' => 3, 'employee_id' => 1, 'org_structure_id' => 10, 'date_effective' => '2026-04-10 09:00:00',
            'date_expiry' => '2026-09-15 17:00:00', 'is_deleted' => 0,
        ]);
        $histories = fn(): array => $this->db->execute('SELECT * FROM work_histories')->fetchAll('assoc');
        $before = $histories();
        $this->grant('view', 'create', 'edit', 'delete');

        $this->post('/employees/add', ['code' => 'E2', 'employee_name' => 'Mẫu']);
        $this->assertResponseOk();
        $id = $this->json()['data']['id'];
        $this->get('/employees/view/' . $id);
        $this->assertResponseOk();
        self::assertNull($this->json()['data']['dob']);
        self::assertSame($before, $histories());

        $this->put('/employees/edit/1', ['dob' => '2000-02-29 08:40:09', 'date_employment' => '2026-02-28 16:35:10']);
        $this->assertResponseOk();
        $this->put('/employees/edit/1', ['mobile_phone' => '9876', 'work_histories' => [['id' => 3, 'is_deleted' => 1]]]);
        $this->assertResponseOk();
        $this->put('/employees/edit/1', [
            'org_structure_id' => 10, 'position_id' => 12, 'job_title_id' => 14, 'date_effective' => '2026-10-01',
        ]);
        $this->assertResponseOk();
        $this->get('/employees/view/1');
        $this->assertResponseOk();
        $record = $this->json()['data'];
        self::assertSame('2000-02-29 08:40:09', $record['dob']);
        self::assertSame('2026-10-01 00:00:00', $record['date_effective']);
        self::assertSame(14, $record['job_title_id']);
        self::assertSame($before, $histories());

        $this->get('/employees/get-list?date_from=2026-02-28&date_to=2026-02-28');
        $this->assertResponseOk();
        self::assertSame([1], array_column($this->json()['data'], 'id'));
        $this->put('/employees/edit/1', ['dob' => '', 'date_effective' => '2026-02-30 08:40:09']);
        $this->assertResponseCode(422);
        self::assertSame('2000-02-29 08:40:09', $this->employees->get(1)->dob->format('Y-m-d H:i:s'));
        $this->put('/employees/edit/1', ['dob' => '']);
        $this->assertResponseOk();
        self::assertNull($this->employees->get(1)->dob);
        $this->delete('/employees/delete/1');
        $this->assertResponseOk();
        self::assertSame($before, $histories());
    }

    public function testListAndFullPageProfileRenderUnderTheExistingPermissions(): void
    {
        $this->seedEmployee();
        $this->grant('view');
        $this->get('/employees');
        $this->assertResponseOk();
        $this->assertResponseContains('id="gridEmployees"');
        $this->assertResponseContains('data-control="tree-dropdown-multi"');
        $this->assertResponseContains('id="employeeFilter-org-check-all"');
        $this->assertResponseContains('data-option-type="employee_statuses"');
        $this->assertResponseContains('data-field="date_from" data-control="jqx-date"');
        $this->get('/employees/profile/1');
        $this->assertResponseOk();
        $this->assertResponseContains('id="employeeProfileForm"');
        $this->assertResponseContains('id="employee-section-8"');
        $this->assertResponseNotContains('id="saveEmployee"');
        $this->assertResponseNotContains('name="password"');
        $this->get('/employees/add');
        $this->assertResponseCode(403);
        $this->get('/employees/edit/1');
        $this->assertResponseCode(403);
        $this->grant('create', 'edit');
        $this->get('/employees/add');
        $this->assertResponseOk();
        $this->assertResponseContains('form="employeeProfileForm"');
        $this->get('/employees/edit/1');
        $this->assertResponseOk();
        $this->assertResponseContains('id="Employee-temporary_ward_id"');
        $this->assertResponseContains('data-control="tree-dropdown"');
        $this->assertResponseContains('data-field="dob" data-control="jqx-date"');
        $this->assertResponseContains('data-field="marital_status" data-control="jqx-dropdown"');
        $this->assertResponseContains('data-option-type="marital_statuses"');
        $this->assertResponseContains('data-placeholder="-- Chọn tình trạng hôn nhân --"');
        $this->assertResponseNotContains('name="marital_status"');
        $this->assertResponseNotContains('id="Employee-org_structure_id-check-all"');
        $this->get('/employees/edit/2147483648');
        $this->assertResponseCode(400);
    }

    public function testExportRequiresBothPermissionsAndAnAuthorizedUnit(): void
    {
        $this->seedEmployee();
        $this->grant('export');
        $this->get('/employees/export-excel');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/employees/export-excel');
        $this->assertResponseCode(403);
        $this->get('/employees');
        $this->assertResponseNotContains('data-crud-action="export"');

        $this->db->insert('org_structures', ['id' => 10, 'org_structure_name' => 'Khối', 'is_deleted' => 0]);
        $this->db->update('employees', ['org_structure_id' => 10], ['id' => 1]);
        $this->get('/employees');
        $this->assertResponseContains('data-crud-action="export"');
        $this->assertResponseContains('\/employees\/export-excel');
        $this->assertResponseNotContains('data-crud-action="add"');
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 1]);
        $this->get('/employees');
        $this->assertResponseNotContains('data-crud-action="export"');
        $this->get('/employees/export-excel');
        $this->assertResponseCode(403);
    }

    public function testExportIgnoresPagingAndIntersectsFiltersWithAuthorizedUnits(): void
    {
        $this->prepareExport();
        foreach (range(4, 25) as $id) {
            $this->db->insert('employees', [
                'id' => $id, 'code' => 'NV' . $id, 'employee_name' => 'Nguyễn Ánh', 'org_structure_id' => 11,
                'status' => $id === 4 ? 'Nghỉ việc' : '0', 'is_deleted' => 0,
            ]);
        }
        $sheet = $this->exportSheet('?page=2&page_size=20');
        self::assertSame(24, $sheet->getHighestRow());
        self::assertSame(23, $sheet->getCell('A24')->getValue());
        $codes = array_column($sheet->toArray(), 1);
        self::assertCount(24, array_unique($codes));
        self::assertNotContains('002', $codes);
        self::assertNotContains('003', $codes);
        self::assertSame(22, $this->exportSheet('?org_structure_ids=11,20&status=0')->getHighestRow());
        self::assertSame(2, $this->exportSheet('?status=' . urlencode('Nghỉ việc'))->getHighestRow());
        self::assertSame(2, $this->exportSheet('?keyword=0123456789')->getHighestRow());
        $empty = $this->exportSheet('?org_structure_ids=20');
        self::assertSame(1, $empty->getHighestRow());
        self::assertSame('A1:CB1', $empty->getAutoFilter()->getRange());

        $this->db->insert('roles', ['id' => 1, 'code' => 'ADMIN', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 19]);
        self::assertSame(25, $this->exportSheet()->getHighestRow());
    }

    public function testExportUsesCurrentProfileAndTypedCellsWithoutPrivateFields(): void
    {
        $this->prepareExport();
        $this->db->insert('locations', ['id' => 7, 'location_name' => 'Cơ sở A']);
        $this->db->insert('positions', ['id' => 8, 'position_name' => 'Bác sĩ']);
        $this->db->insert('job_titles', ['id' => 9, 'position_id' => 8, 'job_title_name' => 'Trưởng khoa']);
        $this->db->insert('employee_types', ['id' => 1, 'employee_type_name' => 'Chính thức']);
        $this->db->insert('countries', ['id' => 1, 'name' => 'Việt Nam', 'is_deleted' => 0]);
        $this->db->update('employees', [
            'employee_name' => 'Trần Thị Ánh', 'gender' => 'Female', 'marital_status' => 0,
            'date_employment' => '2026-12-05 14:00:00', 'date_effective' => '2026-12-10 00:00:00',
            'org_structure_id' => 11, 'location_id' => 7, 'position_id' => 8, 'job_title_id' => 9,
            'employee_type_id' => 1, 'direct_supervisor_id' => 2, 'permanent_country_id' => 1,
            'id_number' => '001234567890', 'pit_code' => '0000123456', 'nick_name' => '=1+1',
            'temporary_address' => '@SUM(1,2)', 'is_handover' => 0, 'socical_ins_no_join' => 1,
            'description_health' => 'private-health', 'payroll_table_id' => 99,
        ], ['id' => 1]);
        foreach ([1, 2] as $id) {
            $this->db->insert('work_histories', [
                'id' => $id, 'employee_id' => 1, 'org_structure_id' => 20, 'is_deleted' => 0,
            ]);
        }
        $sheet = $this->exportSheet('?org_structure_ids=10&location_id=7&position_id=8&job_title_id=9'
            . '&employee_type_id=1&date_to=2026-12-05&date_effective_from=2026-12-10');
        self::assertSame('Danh sách nhân viên', $sheet->getTitle());
        self::assertSame('A2', $sheet->getFreezePane());
        self::assertSame('A1:CB2', $sheet->getAutoFilter()->getRange());
        self::assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        self::assertSame('05/12/2026', $sheet->getCell('I2')->getFormattedValue());
        [$headers, $values] = $sheet->toArray();
        $row = array_combine($headers, $values);
        self::assertSame('Trần Thị Ánh', $row['Họ và tên nhân viên']);
        self::assertSame('Khoa Nội', $row['Đơn vị tổ chức']);
        self::assertSame('Trưởng khoa', $row['Chức danh công việc']);
        self::assertSame('Bác sĩ', $row['Vị trí công việc']);
        self::assertSame('Việt Nam', $row['Quốc gia thường trú']);
        self::assertNull($row['Người quản lý trực tiếp']);
        self::assertSame('Nữ', $row['Giới tính']);
        self::assertSame('Khác', $row['Tình trạng hôn nhân']);
        self::assertSame('Không', $row['Đã bàn giao']);
        self::assertSame('Có', $row['Không tham gia BHXH']);
        foreach ([
            'Mã nhân viên' => '0001', 'Điện thoại di động' => '0123456789',
            'Số CCCD hoặc giấy tờ định danh' => '001234567890', 'Mã số thuế cá nhân' => '0000123456',
            'Tên gọi khác' => '=1+1', 'Địa chỉ tạm trú chi tiết' => '@SUM(1,2)',
        ] as $header => $expected) {
            $cell = $sheet->getCell([array_search($header, $headers, true) + 1, 2]);
            self::assertSame('s', $cell->getDataType());
            self::assertSame($expected, $cell->getValue());
        }
        self::assertNotContains('fixture-employee', $values);
        self::assertNotContains('private-health', $values);
        self::assertNotContains('Bảng lương', $headers);
        self::assertSame(1, $this->exportSheet('?date_effective_to=2026-12-09')->getHighestRow());
    }

    private function prepareExport(): void
    {
        foreach ([
            'employee_types' => 'employee_type_name',
            'employee_groups' => 'employee_group_name',
            'employee_levels' => 'employee_level_name',
            'labor_forms' => 'labor_form_name',
            'labor_types' => 'labor_type_name',
            'cost_centers' => 'cost_center_name',
            'nationalities' => 'nationality_name',
            'ethnics' => 'name',
            'religions' => 'religion_name',
            'graduations' => 'graduation_name',
            'educations' => 'education_name',
            'att_grade_types' => 'att_grade_name',
            'reason_resigns' => 'reason_resign_name',
        ] as $table => $label) {
            $this->db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, $label TEXT)");
        }
        $this->seedEmployee();
        $this->db->insert('org_structures', ['id' => 10, 'org_structure_name' => 'Khối', 'is_deleted' => 0]);
        $this->db->insert('org_structures', [
            'id' => 11, 'parent_id' => 10, 'org_structure_name' => 'Khoa Nội', 'is_deleted' => 0,
        ]);
        $this->db->insert('org_structures', ['id' => 20, 'org_structure_name' => 'Khối khác', 'is_deleted' => 0]);
        $this->db->update('employees', ['org_structure_id' => 10], ['id' => 1]);
        $this->db->insert('employees', [
            'id' => 2, 'code' => '002', 'employee_name' => 'Ngoài phạm vi', 'org_structure_id' => 20, 'is_deleted' => 0,
        ]);
        $this->db->insert('employees', [
            'id' => 3, 'code' => '003', 'employee_name' => 'Đã xóa', 'org_structure_id' => 11, 'is_deleted' => 1,
        ]);
        $this->grant('view', 'export');
    }

    private function exportSheet(string $filters = ''): Worksheet
    {
        $this->get('/employees/export-excel' . $filters);
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Disposition', 'DanhSachNhanVien_' . date('Ymd') . '.xlsx');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'employee-test-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file)->getActiveSheet();
        } finally {
            unlink($file);
        }
    }

    private function seedEmployee(): void
    {
        $this->db->insert('employees', [
            'id' => 1, 'code' => '0001', 'employee_name' => 'Nhân viên mẫu', 'mobile_phone' => '0123456789',
            'id_number' => 'fixture-id', 'password' => 'fixture-employee', 'temporary_ward_id' => 0,
            'user_create' => 'legacy', 'status' => '0', 'is_deleted' => 0,
        ]);
    }

    private function grant(string ...$operations): void
    {
        foreach ($operations as $operation) {
            $this->db->insert('permissions', ['code' => 'employees.' . $operation]);
            $permission = $this->db->selectQuery()->from('permissions')->select(['id'])
                ->where(['code' => 'employees.' . $operation])->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $permission['id'], 'is_allowed' => 1]);
        }
    }

    private function jsonPayload(array $data): string
    {
        $token = (new CsrfProtectionMiddleware())->createToken();
        $this->cookie('csrfToken', $token);
        $this->configRequest(['headers' => ['Content-Type' => 'application/json', 'X-CSRF-Token' => $token]]);

        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    private function json(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class EmployeeTestApplication extends Application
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
