<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller\Portal;

use Cake\Utility\Inflector;

final class PortalProfileTest extends PortalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'nick_name', 'gender', 'mobile_phone', 'business_phone', 'home_phone', 'business_email',
            'permanent_address', 'temporary_address', 'social_ins_no', 'social_ins_issued_place',
            'status_book_social', 'bank_account', 'description_health', 'id_number',
        ] as $field) {
            $this->db->execute("ALTER TABLE employees ADD COLUMN $field TEXT");
        }
        foreach ([
            'dob', 'date_end_probation', 'social_ins_register_date', 'social_ins_issued_date', 'unemployment_ins_register_date',
        ] as $field) {
            $this->db->execute("ALTER TABLE employees ADD COLUMN $field DATETIME");
        }
        $work = 'org_structure_id INTEGER, location_id INTEGER, job_title_id INTEGER, position_id INTEGER, '
            . 'employee_type_id INTEGER, employee_group_id INTEGER, direct_supervisor_id INTEGER, senior_manager_id INTEGER';
        foreach ([
            'employee_type_id', 'employee_group_id', 'direct_supervisor_id', 'senior_manager_id',
            'nationality_id', 'education_id', 'graduation_id', 'permanent_country_id', 'permanent_province_id',
            'permanent_district_id', 'permanent_ward_id', 'temporary_country_id', 'temporary_province_id',
            'temporary_district_id', 'temporary_ward_id',
        ] as $field) {
            $this->db->execute("ALTER TABLE employees ADD COLUMN $field INTEGER");
        }
        foreach ([
            'work_histories' => "$work, date_effective DATETIME, date_expiry DATETIME, date_quit DATETIME, job_rotation_type INTEGER, salary TEXT",
            'employee_types' => 'employee_type_name TEXT',
            'employee_groups' => 'employee_group_name TEXT',
            'nationalities' => 'nationality_name TEXT',
            'educations' => 'education_name TEXT',
            'graduations' => 'graduation_name TEXT',
            'countries' => 'name TEXT',
            'provinces' => 'country_id INTEGER, name TEXT',
            'districts' => 'province_id INTEGER, name TEXT',
            'wards' => 'district_id INTEGER, name TEXT',
            'employee_qualifications' => 'graduation_id INTEGER, year INTEGER, grade TEXT, academy TEXT, subject TEXT',
            'employee_certificates' => 'code TEXT, speciality TEXT, date_issue DATETIME, date_expired DATETIME, place_issue TEXT, is_practicing BOOLEAN',
            'document_requests' => 'paper_type_name TEXT',
            'employee_document_requests' => 'document_request_id INTEGER, is_submit BOOLEAN',
            'contracts' => 'contract_no TEXT, contract_type_id INTEGER, date_start DATETIME, date_signed DATETIME, date_end DATETIME, basic_salary TEXT, file_attached TEXT',
            'contract_types' => 'contract_type_name TEXT, contract_type TEXT, duration_month DECIMAL(10,2), day_expire_warning INTEGER',
            'app_contract_types' => 'app_contract_type_name TEXT, app_contract_type TEXT',
            'appendix_contracts' => 'contract_id INTEGER, appendix_contract_type_id INTEGER, code TEXT, date_effect DATETIME, date_end DATETIME, date_signed DATETIME, basic_salary TEXT',
        ] as $table => $columns) {
            $owner = str_starts_with($table, 'employee_') || in_array($table, ['contracts', 'appendix_contracts', 'work_histories'], true)
                ? 'employee_id INTEGER, ' : '';
            $this->db->execute("CREATE TABLE $table (id INTEGER PRIMARY KEY, {$owner}is_deleted BOOLEAN DEFAULT 0, description TEXT, $columns)");
            $this->tables->setConfig(Inflector::camelize($table), ['connection' => $this->db]);
        }
        $this->db->insert('permissions', ['id' => 3, 'code' => 'portal.profile.view']);
        $this->db->insert('permissions', ['id' => 4, 'code' => 'portal.contracts.view']);
        $this->db->update('employees', [
            'gender' => 'Female', 'dob' => '1990-04-01', 'status' => 'Đang làm việc', 'nick_name' => 'Minh',
            'mobile_phone' => '0901234567', 'permanent_address' => '12 Đường Hoa', 'permanent_country_id' => 1,
            'permanent_province_id' => 1, 'permanent_district_id' => 1, 'permanent_ward_id' => 1,
            'nationality_id' => 1, 'education_id' => 1, 'graduation_id' => 1, 'social_ins_no' => '1234567890',
            'bank_account' => 'SECRET', 'description_health' => 'SECRET', 'id_number' => 'SECRET',
        ], ['id' => 1]);
        $this->db->insert('countries', ['id' => 1, 'name' => 'Việt Nam']);
        $this->db->insert('provinces', ['id' => 1, 'country_id' => 1, 'name' => 'Hà Nội']);
        $this->db->insert('districts', ['id' => 1, 'province_id' => 1, 'name' => 'Ba Đình']);
        $this->db->insert('wards', ['id' => 1, 'district_id' => 2, 'name' => 'SECRET']);
        $this->db->insert('nationalities', ['id' => 1, 'nationality_name' => 'Việt Nam']);
        $this->db->insert('educations', ['id' => 1, 'education_name' => 'Đại học']);
        $this->db->insert('graduations', ['id' => 1, 'graduation_name' => 'Bác sĩ']);
        $this->db->insert('employee_qualifications', [
            'employee_id' => 1, 'graduation_id' => 1, 'year' => 2015, 'subject' => 'Nội khoa', 'academy' => 'Đại học Y',
        ]);
        $this->db->insert('employee_certificates', [
            'employee_id' => 1, 'code' => 'CCHN-01', 'speciality' => 'Nội khoa', 'date_issue' => '2016-01-01',
            'date_expired' => '2024-12-31', 'is_practicing' => 1, 'description' => 'SECRET',
        ]);
        $this->db->insert('employee_certificates', ['employee_id' => 2, 'code' => 'CCHN-B']);
        $this->db->insert('document_requests', ['id' => 1, 'paper_type_name' => 'Bằng tốt nghiệp']);
        $this->db->insert('document_requests', ['id' => 2, 'paper_type_name' => 'Chứng chỉ hành nghề']);
        $this->db->insert('employee_document_requests', ['employee_id' => 1, 'document_request_id' => 1, 'is_submit' => 1]);
        $this->db->insert('employee_document_requests', ['employee_id' => 1, 'document_request_id' => 2, 'is_submit' => null]);
        $this->db->insert('employee_document_requests', ['employee_id' => 2, 'document_request_id' => 1, 'is_submit' => 1]);
        $this->db->insert('org_structures', ['id' => 2, 'org_structure_name' => 'Khoa Tim mạch', 'is_deleted' => 0]);
        $this->db->insert('locations', ['id' => 1, 'location_name' => 'Cơ sở 1', 'is_deleted' => 0]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'date_effective' => '2020-01-01', 'date_expiry' => '2021-12-31', 'org_structure_id' => 1,
        ]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'date_effective' => '2022-01-01', 'org_structure_id' => 2, 'location_id' => 1,
            'job_title_id' => 1, 'position_id' => 1, 'description' => 'SECRET', 'salary' => 'SECRET',
        ]);
        $this->db->insert('work_histories', ['employee_id' => 2, 'date_effective' => '2021-01-01']);
        $this->db->insert('work_histories', ['employee_id' => 1, 'date_effective' => '2023-01-01', 'is_deleted' => 1]);
        $this->db->insert('contract_types', [
            'id' => 1, 'contract_type' => 'Indefinite', 'contract_type_name' => 'Lao động dài hạn',
        ]);
        $this->db->insert('contract_types', [
            'id' => 2, 'contract_type' => 'FixedTerm', 'contract_type_name' => 'Hợp đồng 12 tháng',
            'duration_month' => '12.00', 'day_expire_warning' => 10,
        ]);
        $this->db->insert('contracts', [
            'id' => 10, 'employee_id' => 1, 'contract_no' => 'HD-001', 'contract_type_id' => 1,
            'date_start' => '2022-01-01', 'date_signed' => '2021-12-30', 'basic_salary' => 'SECRET', 'file_attached' => 'SECRET',
        ]);
        $this->db->insert('contracts', [
            'id' => 11, 'employee_id' => 1, 'contract_no' => 'HD-002', 'contract_type_id' => 2,
            'date_start' => '2020-01-01', 'date_end' => '2020-12-31',
        ]);
        $this->db->insert('contracts', ['id' => 20, 'employee_id' => 2, 'contract_no' => 'SECRET']);
        $this->db->insert('contracts', ['id' => 21, 'employee_id' => 1, 'contract_no' => 'SECRET', 'is_deleted' => 1]);
        $this->db->insert('app_contract_types', [
            'id' => 1, 'app_contract_type' => 'Transfer', 'app_contract_type_name' => 'Điều chuyển',
        ]);
        foreach ([[1, 10, 'PL-001'], [1, 11, 'PL-002'], [2, 10, 'SECRET'], [1, 20, 'SECRET'], [1, 21, 'SECRET']] as [$owner, $parent, $code]) {
            $this->db->insert('appendix_contracts', [
                'employee_id' => $owner, 'contract_id' => $parent, 'code' => $code, 'appendix_contract_type_id' => 1,
                'date_effect' => '2022-03-01', 'basic_salary' => 'SECRET',
            ]);
        }
    }

    private function data(string $url): array
    {
        $this->get($url);
        $this->assertResponseOk();
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertResponseNotContains('SECRET');
        $this->assertResponseNotContains('1234567890');
        $this->assertResponseNotContains('employee_id');
        $this->assertResponseNotContains('basic_salary');

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    public function testPersonalProfileAndHistory(): void
    {
        $this->grant(3);
        $data = $this->data('/portal/profile/summary');
        self::assertSame('NV001', $data['personal']['code']);
        self::assertSame('Nữ', $data['personal']['gender']);
        self::assertNull($data['personal']['avatar']);
        self::assertSame('12 Đường Hoa, Ba Đình, Hà Nội, Việt Nam', $data['contact']['permanent_address']);
        self::assertSame('Khoa Tim mạch', $data['work']['org_structure']);
        self::assertNull($data['work']['senior_manager']);
        self::assertSame(['active', 'expired'], array_column($data['history'], 'status'));
        self::assertSame('••••7890', $data['insurance']['social_ins_no']);
        self::assertSame('Nội khoa', $data['qualifications'][0]['subject']);
        self::assertTrue($data['certificates'][0]['expired']);
        self::assertSame(['CCHN-01'], array_column($data['certificates'], 'code'));
        self::assertSame(['total' => 2, 'submitted' => 1, 'missing' => 1], $data['document_counts']);
        $this->get('/portal/profile');
        $this->assertResponseOk();
        $this->assertResponseContains('01/04/1990');
        $this->assertResponseContains('Chưa nộp');
        $this->assertResponseContains('Chứng chỉ hành nghề');
        $this->assertResponseNotContains('SECRET');
        $this->assertResponseNotContains('Trần Bình');
        $this->assertResponseNotContains('1234567890');
        $this->db->update('users', ['employee_id' => 2], ['id' => 9]);
        $data = $this->data('/portal/profile/summary');
        self::assertSame('NV002', $data['personal']['code']);
        self::assertSame(['CCHN-B'], array_column($data['certificates'], 'code'));
        self::assertNull($data['insurance']['social_ins_no']);
        self::assertNull($data['contact']['private_email']);
    }

    public function testHistoryConflictAndShortInsuranceNumber(): void
    {
        $this->grant(3);
        $this->db->insert('work_histories', ['employee_id' => 1, 'date_effective' => '2023-01-01']);
        $this->db->update('employees', ['social_ins_no' => '123'], ['id' => 1]);
        $data = $this->data('/portal/profile/summary');
        self::assertTrue($data['history_conflict']);
        self::assertNull($data['work']['org_structure']);
        self::assertSame('••••', $data['insurance']['social_ins_no']);
    }

    public function testContractOwnershipAndAppendices(): void
    {
        $this->grant(4);
        $list = $this->data('/portal/contracts/list');
        self::assertSame([10, 11], array_column($list, 'id'));
        self::assertSame(['active', 'expired'], array_column($list, 'status'));
        self::assertTrue($list[0]['indefinite']);
        self::assertNull($list[0]['date_end']);
        self::assertSame(['PL-001'], array_column($list[0]['appendices'], 'code'));
        $detail = $this->data('/portal/contracts/details/10/data');
        self::assertSame($list[0], $detail);
        $this->get('/portal/contracts');
        $this->assertResponseOk();
        $this->assertResponseContains('href="/portal/contracts/details/10"');
        $this->assertResponseContains('12 tháng');
        $this->assertResponseNotContains('SECRET');
        $this->get('/portal/contracts/details/10');
        $this->assertResponseOk();
        $this->assertResponseContains('Không xác định thời hạn');
        $this->assertResponseContains('Điều chuyển công tác');
        $this->assertResponseNotContains('PL-002');
        $this->assertResponseNotContains('SECRET');
        foreach ([20, 21, 999, 0] as $id) {
            foreach (['', '/data'] as $suffix) {
                $this->get("/portal/contracts/details/$id$suffix");
                $this->assertResponseCode(404);
                $this->assertResponseNotContains('SECRET');
            }
        }
    }

    public function testExpiryWarningAndMissingEnd(): void
    {
        $this->grant(4);
        $this->db->update('contracts', ['date_end' => date('Y-m-d', strtotime('+10 days'))], ['id' => 11]);
        self::assertSame('soon', $this->data('/portal/contracts/details/11/data')['status']);
        $this->db->update('contracts', ['date_end' => null], ['id' => 11]);
        self::assertSame('unknown', $this->data('/portal/contracts/details/11/data')['status']);
    }

    public function testIndependentGrantsAndMenu(): void
    {
        $this->get('/portal');
        $this->assertResponseNotContains('href="/portal/profile"');
        $this->assertResponseNotContains('href="/portal/contracts"');
        $this->grant(3);
        $this->get('/portal');
        $this->assertResponseContains('href="/portal/profile"');
        $this->assertResponseNotContains('href="/portal/contracts"');
        foreach (['/portal/contracts', '/portal/contracts/list', '/portal/contracts/details/10', '/portal/contracts/details/10/data'] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->grant(4);
        $this->grant(1, false);
        $this->get('/portal/profile');
        $this->assertResponseCode(403);
        $this->get('/portal/contracts/list');
        $this->assertResponseCode(403);
    }

    public function testAdminNeedsExplicitGrantsAndCannotCrossOwners(): void
    {
        $this->db->update('user_roles', ['role_id' => 2], ['user_id' => 9]);
        $this->grant(1);
        $this->db->insert('role_permissions', ['role_id' => 2, 'permission_id' => 3]);
        $this->get('/portal/profile/summary');
        $this->assertResponseCode(403);
        $this->grant(3);
        $this->grant(4);
        self::assertSame('NV001', $this->data('/portal/profile/summary')['personal']['code']);
        $this->get('/portal/contracts/details/20/data');
        $this->assertResponseCode(404);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 3]);
        $this->get('/portal/profile');
        $this->assertResponseCode(403);
        $this->get('/portal/contracts');
        $this->assertResponseOk();
        $this->assertResponseNotContains('href="/portal/profile"');
    }

    public function testRejectClientSubjectAndLockedUser(): void
    {
        $this->grant(3);
        $this->grant(4);
        foreach (['/portal/profile', '/portal/profile/summary', '/portal/contracts/list', '/portal/contracts/details/10/data'] as $url) {
            $this->get($url . '?employee_id=2');
            $this->assertResponseCode(400);
        }
        $this->get('/portal/profile/2');
        $this->assertResponseCode(404);
        $this->enableCsrfToken();
        $this->post('/portal/profile/summary', ['employee_id' => 2]);
        $this->assertResponseCode(404);
        $this->db->update('users', ['is_active' => 0], ['id' => 9]);
        $this->get('/portal/contracts/list');
        $this->assertResponseCode(401);
        $this->assertSessionNotHasKey('Auth');
    }
}
