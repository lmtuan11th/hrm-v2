<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\WorkdayAnalysisService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkdayFixture as Fixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DateTimeImmutable;
use ReflectionMethod;

final class AttendanceInputsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private TableLocator $tables;
    private const PERIOD = ['employee_id' => 1, 'date_start' => '2025-12-09 12:12:12', 'date_end' => '2025-12-11'];

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Requires isolated SQLite.');
        }
        [$this->db, $this->tables] = AttendanceFixture::environment(extraAliases: [
            'Countries', 'Provinces', 'Districts', 'Wards', 'Currencies', 'BusinessTripCosts', 'BusinessTripEmployees',
        ]);
        $this->db->insert('countries', ['id' => 1, 'code' => 'A', 'name' => 'Country A']);
        $this->db->insert('countries', ['id' => 2, 'code' => 'B', 'name' => 'Country B']);
        $this->db->insert('provinces', ['id' => 3, 'country_id' => 1, 'code' => 'P', 'name' => 'Province']);
        AttendanceFixture::calendars($this->db);
        Fixture::employee($this->db, 1);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Test',
            'is_active' => 1, 'employee_id' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $module, string ...$actions): void
    {
        foreach ($actions ?: ['view', 'create', 'edit', 'delete'] as $action) {
            $code = "$module.$action";
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => $module]);
            $id = $this->db->execute('SELECT MAX(id) FROM permissions')->fetchColumn(0);
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    private function data(): array
    {
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    private function rows(string $table): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->execute()->fetchAll('assoc');
    }

    /** Preview is read-only. Inspect the same generator separately because preview returns counts only. */
    private function preview(): array
    {
        $locator = new TableLocator();
        foreach ($this->tables->getConfig() as $alias => $options) {
            $locator->setConfig($alias, ['connection' => $this->db]);
        }
        $service = new WorkdayAnalysisService($locator);
        $result = $service->analyse('2025-12', [1], 42, true);
        self::assertSame(1, $result['calculated'], json_encode($result));
        self::assertSame([], $this->rows('workdays'));
        $load = new ReflectionMethod($service, 'load');
        $read = static fn(string $alias, array $where = []) => $load->invoke($service, $alias, $where);
        $holidays = [];
        foreach ($read('Holidays') as $holiday) {
            if (str_ends_with($holiday['holiday_date'], '00:00:00')) {
                $holidays[substr($holiday['holiday_date'], 0, 10)] = true;
            }
        }
        $days = (new ReflectionMethod($service, 'generate'))->invoke(
            $service,
            new DateTimeImmutable('2025-12-01'),
            new DateTimeImmutable('2026-01-01'),
            $this->rows('employees')[0],
            array_column($read('Shifts'), null, 'id'),
            array_column($read('AttGradeTypes'), null, 'id'),
            $holidays,
            $read('AttGrades'),
            $this->rows('attendance_logs'),
            [],
            $read('WorkHistories'),
            $read('OrgRosters'),
            $read('LeaveDays', ['status' => 'Approved']),
            $read('Pregnancies'),
            $read('Maternities'),
            $read('BusinessTrips', ['status' => 'Approved']),
            [],
        );
        $output = [];
        foreach ($days as $day) {
            $output[(int)substr($day['work_date'], 8, 2)] = $day;
        }

        return $output;
    }

    private function exercise(string $module, array $input, string $filters = ''): int
    {
        $slug = str_replace('_', '-', $module);
        $this->get("/$slug/get-list");
        $this->assertResponseCode(403);
        $this->grant($module, 'view');
        $this->get("/$slug");
        $this->assertResponseOk();
        $this->assertResponseContains('attendanceInputConfig');
        $this->get("/$slug/get-options");
        self::assertNotEmpty($this->data());
        $this->post("/$slug/add", $input);
        $this->assertResponseCode(403);
        $this->grant($module, 'create');
        $this->post("/$slug/add", $input + ['code' => 'EX1', 'created_by' => 'x', 'is_deleted' => 1]);
        $id = $this->data()['id'];
        $this->get("/$slug/get-list?page=3&page_size=20&keyword=EX1&date_from=2025-12-10&date_to=2025-12-10$filters");
        $rows = $this->data();
        self::assertSame([$id], array_column($rows, 'id'));
        self::assertArrayNotHasKey('children_name', $rows[0]);
        $this->get("/$slug/get-list?date_to=2025-12-07&keyword=EX1");
        self::assertSame([], $this->data());
        $this->get("/$slug/get-list?date_from=2025-12-11&date_to=2025-12-10");
        $this->assertResponseCode(400);
        $this->post("/$slug/add", $input);
        $this->assertResponseCode(409);
        $this->put("/$slug/edit/$id", ['description' => 'x']);
        $this->assertResponseCode(403);
        $this->grant($module, 'edit');
        $this->put("/$slug/edit/$id", ['description' => '<b>text</b>', 'modified_by' => 'x']);
        $this->assertResponseOk();
        $this->get("/$slug/view/$id");
        self::assertSame('<b>text</b>', $this->data()['description']);
        $this->delete("/$slug/delete/$id");
        $this->assertResponseCode(403);
        $this->grant($module, 'delete');
        $stored = $this->db->selectQuery()->from($module)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
        self::assertSame('tester', $stored['created_by']);
        self::assertSame('tester', $stored['modified_by']);
        self::assertNotEmpty($stored['created']);
        self::assertNotEmpty($stored['modified']);

        return $id;
    }

    private function removeInput(string $module, int $id): void
    {
        $slug = str_replace('_', '-', $module);
        $this->delete("/$slug/delete/$id");
        $this->assertResponseOk();
        $this->get("/$slug/view/$id");
        $this->assertResponseCode(404);
        self::assertSame(1, (int)$this->db->selectQuery()->from($module)->select('is_deleted')
            ->where(['id' => $id])->execute()->fetchColumn(0));
    }

    public function testMaternities(): void
    {
        $id = $this->exercise('maternities', self::PERIOD + ['date_end_real' => '2025-12-12']);
        $this->put("/maternities/edit/$id", ['date_end_real' => '2025-12-07']);
        $this->assertResponseCode(422);
        $this->post('/maternities/add', ['date_start' => '2025-12-12', 'date_end' => '2025-12-13'] + self::PERIOD);
        $this->assertResponseCode(409);
        $days = $this->preview();
        foreach (range(8, 13) as $day) {
            self::assertSame($day >= 9 && $day <= 12 ? 3 : null, $days[$day]['leave_type_id']);
        }
        $this->put("/maternities/edit/$id", ['date_end_real' => '2025-12-10']);
        $this->assertResponseOk();
        self::assertSame(3, $this->preview()[11]['leave_type_id']);
        $this->removeInput('maternities', $id);
        self::assertSame([], $this->rows('leave_days'));
    }

    public function testBusinessTrips(): void
    {
        $input = [
            'employee_id' => 1, 'date_start_actual' => '2025-12-09 13:45:01', 'date_end_actual' => '2025-12-11',
            'country_id' => 1, 'province_id' => 3, 'total_business_cost' => '1234.56',
        ];
        $id = $this->exercise('business_trips', $input, '&status=unmarked');
        $this->get('/business-trips/address-options?type=provinces&parent_id=1');
        self::assertSame([3], array_column($this->data(), 'id'));
        foreach (['country_id' => 2, 'date_end_actual' => '', 'status' => 'Approved', 'total_business_cost' => '1.123'] as $key => $value) {
            $this->put("/business-trips/edit/$id", [$key => $value]);
            $this->assertResponseCode(422);
        }
        $this->post("/business-trips/approve/$id");
        $this->assertResponseCode(403);
        self::assertNull($this->preview()[10]['leave_type_id']);
        $this->grant('business_trips', 'approve');
        $this->post("/business-trips/approve/$id", ['current_approve_by' => 555]);
        $this->assertResponseOk();
        $this->get("/business-trips/view/$id");
        $row = $this->data();
        self::assertSame('Approved', $row['status']);
        self::assertSame(1, $row['current_approve_by']);
        self::assertSame($input['date_start_actual'], $row['date_start_actual']);
        $this->post("/business-trips/approve/$id");
        $this->assertResponseCode(409);
        $this->db->insert('holidays', ['holiday_date' => '2025-12-10 00:00:00']);
        $days = $this->preview();
        self::assertSame(2, $days[9]['leave_type_id']);
        self::assertNull($days[9]['in_time']);
        self::assertSame(1, $days[10]['leave_type_id']);
        self::assertSame(2, $days[11]['leave_type_id']);
        $this->removeInput('business_trips', $id);
        $this->post('/business-trips/add', [
            'employee_id' => 1, 'date_from_plan' => '2025-12-12', 'date_end_plan' => '2025-12-12',
        ]);
        $planned = $this->data()['id'];
        $this->post("/business-trips/approve/$planned");
        $this->assertResponseCode(422);
        Fixture::leave($this->db, 1, 'Full', '2025-12-10', '2025-12-10');
        $this->post('/business-trips/add', $input);
        $this->assertResponseCode(409);
        $this->db->insert('business_trip_costs', ['business_trip_id' => $planned]);
        $this->delete("/business-trips/delete/$planned");
        $this->assertResponseCode(409);
    }

    public function testHolidays(): void
    {
        $input = ['holiday_name' => 'Ngày nghỉ', 'country_id' => 1, 'holiday_date' => '2025-12-10'];
        $id = $this->exercise('holidays', $input, '&country_id=1&year=2025');
        $this->post('/holidays/add', ['country_id' => 2] + $input);
        $this->assertResponseCode(409);
        foreach (['holiday_name' => '', 'holiday_date' => '2025-12-10 12:00:00', 'country_id' => 50] as $key => $value) {
            $this->put("/holidays/edit/$id", [$key => $value]);
            $this->assertResponseCode(422);
        }
        Fixture::logs($this->db, 1, '2025-12-10', ['08:05:00', '17:05:00']);
        $days = $this->preview();
        self::assertSame('Workday', $days[9]['workday_type']);
        self::assertSame('Holiday', $days[10]['workday_type']);
        self::assertSame(1, $days[10]['leave_type_id']);
        self::assertNotNull($days[10]['in_time']);
        self::assertSame('Workday', $days[26]['workday_type']);
        $this->db->update('org_rosters', ['wed_shift_id1' => null, 'wed_shift_id2' => null], ['org_structure_id' => 11]);
        $day = $this->preview()[10];
        self::assertSame('Holiday', $day['workday_type']);
        self::assertSame(1, $day['shift_id']);
        self::assertSame('Extraordinary', $day['data_type']);
        $this->db->insert('holidays', ['holiday_date' => '2025-12-17 00:00:00']);
        $withoutLogs = $this->preview()[17];
        self::assertSame('Holiday', $withoutLogs['workday_type']);
        self::assertNull($withoutLogs['shift_id']);
        $this->removeInput('holidays', $id);
        self::assertSame('Weekend', $this->preview()[10]['workday_type']);
    }

    public function testPermissionsAndOverride(): void
    {
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'name' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 42]);
        $modules = ['pregnancies', 'maternities', 'business_trips', 'holidays'];
        foreach ($modules as $index => $module) {
            $slug = str_replace('_', '-', $module);
            $id = $index + 1;
            $this->db->insert('permissions', [
                'id' => $id, 'code' => "$module.view", 'name' => 'View', 'module' => $module,
            ]);
            $this->db->insert('role_permissions', ['permission_id' => $id, 'role_id' => 1]);
            $this->get("/$slug/get-list");
            $this->assertResponseOk();
            $this->db->insert('user_permissions', ['permission_id' => $id, 'user_id' => 42, 'is_allowed' => 0]);
            foreach (['view/1', 'get-options', 'get-list'] as $action) {
                $this->get("/$slug/$action");
                $this->assertResponseCode(403);
            }
            if ($slug !== 'holidays') {
                $this->get("/employees/lookup?context=$slug");
                $this->assertResponseCode(403);
            }
        }
        $this->get('/business-trips/address-options?type=wards&parent_id=1');
        $this->assertResponseCode(403);
        $this->db->update('roles', ['code' => 'ADMIN'], ['id' => 1]);
        foreach ($modules as $module) {
            $slug = str_replace('_', '-', $module);
            $this->get("/$slug");
            $this->assertResponseOk();
            $this->assertResponseContains('"create":true');
            $this->assertResponseContains('Nghiệp vụ chấm công');
            $this->assertResponseContains('Ngày lễ, ngày nghỉ');
        }
    }

    public function testProtectManualAndAttendance(): void
    {
        $this->grant('maternities');
        $this->grant('holidays');
        $this->post('/maternities/add', self::PERIOD);
        $id = $this->data()['id'];
        AttendanceFixture::workday($this->db, 1, '2025-12-10', ['status' => 'Manual']);
        $this->put("/maternities/edit/$id", ['date_start' => '2026-03-01', 'date_end' => '2026-03-03']);
        $this->assertResponseCode(409);
        $this->delete("/maternities/delete/$id");
        $this->assertResponseCode(409);
        $this->post('/holidays/add', ['holiday_name' => 'Test', 'holiday_date' => '2025-12-11']);
        $this->assertResponseCode(409);
        self::assertSame('Manual', $this->rows('workdays')[0]['status']);
        $this->db->insert('attendances', ['employee_id' => 1, 'attendance_month' => '2026-03-01']);
        $this->post('/maternities/add', ['date_start' => '2026-02-28', 'date_end' => '2026-02-28'] + self::PERIOD);
        $this->assertResponseCode(409);
        self::assertCount(1, $this->rows('maternities'));
    }

    public function testPagesAndMalformedInput(): void
    {
        $this->grant('pregnancies');
        foreach (range(1, 22) as $id) {
            $this->db->insert('pregnancies', ['id' => $id, 'employee_id' => 1, 'is_deleted' => null]);
        }
        $this->get('/pregnancies/get-list?page=2&page_size=20&period=unknown');
        self::assertCount(2, $this->data());
        $this->get('/pregnancies/get-list?page_size=20000');
        $this->assertResponseCode(400);
        $this->get('/pregnancies/add');
        $this->assertResponseCode(405);
        $this->put('/pregnancies/edit/2', ['created_by' => 'x', 'relative_id' => 3]);
        $this->assertResponseCode(400);
        $this->post('/pregnancies/add', ['date_start' => '2025-02-29'] + self::PERIOD);
        $this->assertResponseCode(422);
        $this->get('/employees/lookup?context=pregnancies&keyword=WD');
        self::assertSame([1], array_column($this->data(), 'id'));
    }

    public function testTripApprovalGuardsAndLegacyOverlap(): void
    {
        $this->grant('business_trips');
        $this->grant('business_trips', 'approve');
        $trip = ['employee_id' => 1, 'date_start_actual' => '2025-12-09', 'date_end_actual' => '2025-12-10'];
        $this->post('/business-trips/add', $trip);
        $id = $this->data()['id'];
        $this->db->update('users', ['employee_id' => null], ['id' => 42]);
        $this->post("/business-trips/approve/$id");
        $this->assertResponseCode(422);
        $this->db->update('users', ['employee_id' => 1], ['id' => 42]);
        $this->db->insert('maternities', ['date_end_real' => '2025-12-12'] + self::PERIOD);
        $this->post("/business-trips/approve/$id");
        $this->assertResponseCode(409);
        self::assertNull($this->rows('business_trips')[0]['status']);
        $this->db->update('business_trips', ['status' => 'Approved'], ['id' => $id]);
        $this->db->insert('holidays', ['holiday_date' => '2025-12-10 00:00:00']);
        self::assertSame(3, $this->preview()[10]['leave_type_id']);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 5]);
        $this->put("/business-trips/edit/$id", ['code' => 'blocked']);
        $this->assertResponseCode(403);
        $this->delete("/business-trips/delete/$id");
        $this->assertResponseCode(403);
    }

    public function testPregnancies(): void
    {
        $id = $this->exercise(
            'pregnancies',
            self::PERIOD + ['early_type' => 'Late', 'is_pregnant' => 0],
            '&employee_id=1&org_structure_id=11',
        );
        $this->get("/pregnancies/view/$id");
        $row = $this->data();
        self::assertSame(self::PERIOD['date_start'], $row['date_start']);
        self::assertFalse($row['is_pregnant']);
        foreach (['date_end' => '2025-12-07', 'early_type' => 'X', 'employee_id' => 77] as $key => $value) {
            $this->put("/pregnancies/edit/$id", [$key => $value]);
            $this->assertResponseCode(422);
        }
        foreach (range(8, 12) as $day) {
            Fixture::logs($this->db, 1, sprintf('2025-12-%02d', $day), ['08:30:00', '16:30:00']);
        }
        $this->db->update('pregnancies', ['is_deleted' => null], ['id' => $id]);
        $days = $this->preview();
        foreach (range(8, 12) as $day) {
            self::assertSame($day >= 9 && $day <= 11 ? 1 : null, $days[$day]['pregnancy_hours']);
        }
        self::assertNull($days[10]['late_min']);
        self::assertEquals(30, $days[10]['early_min']);
        $this->db->update('shifts', ['pregnancy_type' => 'Early', 'pregnancy_priority' => 1], ['id' => 1]);
        $day = $this->preview()[10];
        self::assertEquals(30, $day['late_min']);
        self::assertNull($day['early_min']);
        $this->removeInput('pregnancies', $id);
    }
}
