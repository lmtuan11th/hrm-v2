<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollBonusService;
use App\Service\Payroll\PayrollResultService;
use App\Service\Payroll\ProductAnalysisService;
use App\Service\Payroll\ProductGroupService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PayrollPhase07Test extends TestCase
{
    use IntegrationTestTrait;
    use PayrollContextFixtureTrait {
        setUp as private sourceSetup;
    }

    private const PERMISSION = 'product_personals';
    private const RATE = [
        'code' => 'R1', 'org_structure_id' => 2, 'product_id' => 1, 'revision_no' => 1,
        'total_unit_price' => '20', 'date_effective' => '2026-12-01',
    ];
    private const OUTPUT = [
        'code' => 'P1', 'employee_id' => 2, 'org_structure_id' => 2, 'product_id' => 1,
        'work_date' => '2026-12-05', 'revision_no' => 1, 'quantity' => '2.5',
    ];

    protected function setUp(): void
    {
        $this->sourceSetup();
        $root = dirname(__DIR__, 3);
        AttendanceFixture::createSchema($this->db, [
            'product_personals', 'product_analyses', 'product_groups', 'product_group_details',
            'product_bonus_rates', 'efficiencies', 'payroll_bonuses',
        ], $root . '/docs/payroll/HRM_V2_Payroll_Business.sql');
        AttendanceFixture::createSchema($this->db, [
            'products', 'procedures', 'product_group_types',
        ], $root . '/data/reference/payroll/HRM_V2_Payroll_Catalogs.sql');
        foreach ([
            'Products', 'Procedures', 'ProductGroupTypes', 'ProductPersonals', 'ProductAnalyses',
            'ProductGroups', 'ProductBonusRates', 'Efficiencies', 'PayrollBonuses',
        ] as $alias) {
            $this->tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->db->insert('products', ['id' => 1, 'code' => 'A', 'product_name' => 'Mẫu', 'currency_id' => 1]);
    }

    private function permit(string $module, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = "$module.$action";
            $id = $this->db->insert('permissions', [
                'code' => $code, 'name' => $code, 'module' => $module,
            ])->lastInsertId();
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    public function testProductEntryScopeAndHistory(): void
    {
        $url = '/product-personals';
        $this->post("$url/add", self::OUTPUT);
        $this->assertResponseCode(403);
        $this->grant('view', 'create', 'edit', 'delete');
        $this->get($url);
        $this->assertResponseOk();
        $this->get("$url/get-options");
        $this->assertResponseOk();
        $this->post("$url/add", self::OUTPUT + ['amount1' => '5000', 'work_history_id' => 3]);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        $this->assertResponseOk();
        self::assertSame(2, $this->body()['data']['work_history_id']);
        self::assertNull($this->body()['data']['amount1']);
        $this->post("$url/add", ['code' => 'P2', 'quantity' => '0'] + self::OUTPUT);
        $this->assertResponseOk();
        $this->get("$url/get-list?date_from=2026-12-05&date_to=2026-12-05");
        self::assertSame(2, $this->body()['total']);
        $this->post("$url/add", ['code' => 'P3', 'product_id' => 999] + self::OUTPUT);
        $this->assertResponseCode(422);
        $this->post("$url/add", ['code' => 'P3', 'org_structure_id' => 3] + self::OUTPUT);
        $this->assertResponseCode(403);
        $this->post("$url/add", ['code' => 'P3', 'quantity' => '-1'] + self::OUTPUT);
        $this->assertResponseCode(422);
        $this->db->insert('procedures', ['product_id' => 1, 'operation_id' => 2, 'date_effective' => '2026-01-01']);
        $this->post("$url/add", ['code' => 'P3'] + self::OUTPUT);
        $this->assertResponseCode(422);
    }

    public function testUnitAnalysisAndSourceChanges(): void
    {
        $this->db->insert('product_bonus_rates', self::RATE);
        $this->db->insert('product_bonus_rates', [
            'code' => 'R2', 'date_effective' => '2026-12-10', 'total_unit_price' => '40',
        ] + self::RATE);
        $this->db->insert('product_personals', self::OUTPUT + ['work_history_id' => 2]);
        $this->db->insert('product_personals', [
            'code' => 'P2', 'work_date' => '2026-12-26', 'quantity' => '2',
        ] + self::OUTPUT + ['work_history_id' => 2]);
        $this->db->insert('efficiencies', [
            'efficiency_year' => 2026, 'seniority_month' => 24, 'month1' => '0.4', 'month12' => '1',
            'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
        ]);
        $url = '/product-analyses';
        $data = ['payroll_month' => self::MONTH, 'org_structure_id' => 2];
        $this->post("$url/preview", $data);
        $this->assertResponseCode(403);
        $this->permit('product_analyses', 'view', 'preview', 'calculate');
        $this->post("$url/preview", $data);
        $this->assertResponseOk();
        $preview = $this->body()['data'];
        self::assertSame(['50', '80'], array_column($preview['items'], 'amount1'));
        $rows = array_column($preview['summaries'], null, 'analysis_type');
        self::assertSame('0.500000', $rows['EmployeeGroup']['efficiency']);
        self::assertSame('0.4', $rows['EmployeeGroup']['efficiency_request']);
        self::assertSame('0.833333', $rows['EmployeeGroup']['efficiency_week1']);
        self::assertSame('130.000000', $rows['Department']['amount1']);
        self::assertSame(0, (int)$this->db->execute('SELECT COUNT(*) FROM product_analyses')->fetchColumn(0));
        $this->post("$url/calculate", $data + ['token' => $preview['token']]);
        $this->assertResponseOk();
        $this->get("$url/get-list?payroll_month=2026-12&org_structure_id=2");
        $this->assertResponseOk();
        self::assertSame(3, $this->body()['total']);
        $this->get("$url/detail/1?payroll_month=2026-12");
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']['warnings']);
        $this->db->update('product_personals', ['quantity' => '0'], ['id' => 1]);
        $this->post("$url/calculate", $data + ['token' => $preview['token']]);
        $this->assertResponseCode(409);
        $this->post("$url/preview", $data);
        $this->post("$url/calculate", $data + ['token' => $this->body()['data']['token']]);
        $this->assertResponseOk();
        self::assertSame(3, (int)$this->db->execute('SELECT COUNT(*) FROM product_analyses')->fetchColumn(0));
    }

    public function testAnalysisUsesAllEmployeesAndRejectsUnverifiedFormulas(): void
    {
        $this->db->insert('product_bonus_rates', self::RATE);
        $this->db->insert('product_personals', self::OUTPUT + ['work_history_id' => 2]);
        $this->db->insert('product_personals', [
            'code' => 'P2', 'employee_id' => 1, 'work_history_id' => 1, 'quantity' => '1',
        ] + self::OUTPUT);
        $this->db->insert('procedures', [
            'product_id' => 1, 'date_effective' => '2026-01-01', 'formula_price' => 'ProductPrice + TotalQuality',
            'formula_amount1' => 'Quality * ProductPrice',
        ]);
        $service = new \App\Service\Payroll\ProductAnalysisService($this->tables, 42, false);
        $preview = $service->preview(self::MONTH, 2, 2);
        self::assertCount(1, $preview['items']);
        self::assertSame('77.250000', $preview['summaries'][2]['amount1']);
        $service->save(self::MONTH, 2, $preview['token']);
        $this->db->update('attendance_items', ['work_paid_hours' => 0], ['attendance_id' => 9]);
        $preview = $service->preview(self::MONTH, 2, 2);
        self::assertNull($preview['summaries'][1]['efficiency']);
        $service->save(self::MONTH, 2, $preview['token']);
        self::assertSame(5, (int)$this->db->execute('SELECT COUNT(*) FROM product_analyses')->fetchColumn(0));
        $this->db->update('procedures', ['formula_price' => 'UnknownVariable'], ['id' => 1]);
        $this->expectException(\App\Exception\ApiProblemException::class);
        $service->preview(self::MONTH, 2);
    }

    private function group(): void
    {
        $this->db->insert('product_group_types', [
            'id' => 1, 'code' => 'TEAM', 'product_group_type_name' => 'Nhóm mẫu', 'product_group_type' => 'Full',
            'formula_work_day' => 'PaidWorkDay * PersonalRate * Point',
            'formula_amount' => 'SalaryBudget * ConversedWorkHours / TotalConversedWorkHours',
            'formula_amount2' => 'SalaryBudget2 * ConversedWorkHours / TotalConversedWorkHours',
        ]);
        $this->db->insert('product_groups', [
            'code' => 'G1', 'org_structure_id' => 2, 'currency_id' => 1, 'product_group_type_id' => 1,
            'month_year' => '2026-12-01', 'date_from' => '2026-12-01', 'date_to' => '2026-12-31',
            'salary_budget' => '100', 'salary_budget2' => '200',
        ]);
        $this->db->update('work_histories', ['org_structure_id' => 2], ['id' => 1]);
        $this->db->insert('attendances', [
            'employee_id' => 1, 'work_history_id' => 1, 'attendance_month' => '2026-12-01', 'paid_work_day' => 7,
        ]);
        $this->permit('product_groups', 'view', 'edit', 'preview', 'calculate');
    }

    public function testGroupFundAndMemberScope(): void
    {
        $this->group();
        $url = '/product-groups';
        $this->get($url);
        $this->assertResponseOk();
        $data = ['product_group_id' => 1];
        $this->post("$url/populate", $data);
        $this->assertResponseOk();
        self::assertSame(2, $this->body()['data']['count']);
        foreach ([1 => '1', 2 => '2'] as $id => $rate) {
            $this->post("$url/member", $data + ['employee_id' => $id, 'rate' => $rate, 'kpi' => '1']);
            $this->assertResponseOk();
        }
        $this->post("$url/preview", $data + ['employee_id' => 2]);
        $this->assertResponseOk();
        $preview = $this->body()['data'];
        self::assertSame('21.000000', $preview['total']);
        self::assertSame(['33.3333', '66.6667'], array_column($preview['members'], 'amount_salary'));
        self::assertSame(['66.6667', '133.3333'], array_column($preview['members'], 'amount_salary2'));
        $this->post("$url/calculate", $data + ['token' => $preview['token']]);
        $this->assertResponseOk();
        $this->get("$url/get-list");
        $this->assertResponseOk();
        self::assertSame('100.0000', $this->body()['data'][0]['allocated']);
        $this->post("$url/preview", $data);
        $this->post("$url/calculate", $data + ['token' => $this->body()['data']['token']]);
        $this->assertResponseOk();
        self::assertSame(2, (int)$this->db->execute('SELECT COUNT(*) FROM product_group_details')->fetchColumn(0));
        $this->db->update('product_group_details', ['status' => 'Manual'], ['employee_id' => 1]);
        $this->post("$url/member", $data + ['employee_id' => 1, 'rate' => '4']);
        $this->assertResponseCode(409);
        $this->db->update('product_group_details', ['rate' => 0, 'status' => 'AddNew'], ['product_group_id' => 1]);
        $this->post("$url/preview", $data);
        $this->assertResponseCode(422);
        $this->db->update('work_histories', ['org_structure_id' => 3], ['id' => 1]);
        $this->get("$url/detail/1");
        $this->assertResponseCode(403);
    }

    public function testGroupRoundingAndRollback(): void
    {
        $this->group();
        $this->db->update('attendances', ['paid_work_day' => 14], ['employee_id' => 2]);
        $service = new \App\Service\Payroll\ProductGroupService($this->tables, 42, false);
        $service->members(1, null, []);
        foreach ([1, 2] as $id) {
            $service->members(1, $id, ['rate' => '1', 'kpi' => '1']);
        }
        $this->db->update('product_groups', ['salary_budget' => '0.0001'], ['id' => 1]);
        $this->db->update('attendances', ['paid_work_day' => 7], ['employee_id' => 2]);
        $result = $service->preview(1);
        self::assertSame([1 => '-0.0001'], $result['funds'][1]['adjustments']);
        $this->db->execute("CREATE TRIGGER fail_group BEFORE UPDATE ON product_group_details
            WHEN NEW.employee_id = 2 BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        try {
            $service->save(1, $result['token']);
            self::fail('Expected a failed detail write.');
        } catch (\PDOException) {
            self::assertSame(0, (int)$this->db->execute(
                'SELECT COUNT(*) FROM product_group_details WHERE amount_salary IS NOT NULL',
            )->fetchColumn(0));
        }
        $this->db->update('product_group_types', ['formula_amount' => 'AmountSalary'], ['id' => 1]);
        $this->expectException(\App\Exception\ApiProblemException::class);
        $service->preview(1);
    }

    private function monthly(string $month = self::MONTH): array
    {
        $service = new PayrollCalculationService($this->tables, 42);
        return $service->preview(['payroll_month' => $month, 'employee_ids' => [2]])['data'][0];
    }

    public function testSavedProductionAndStaleMonthlyResults(): void
    {
        $this->db->update('payroll_formulas', [
            'formula' => 'ProductSalary + PaidWorkDay + CountProduct_A', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        $this->db->insert('product_bonus_rates', self::RATE);
        $this->db->insert('product_personals', self::OUTPUT + ['work_history_id' => 2]);
        self::assertSame('error', $this->monthly()['status']);
        $analysis = new ProductAnalysisService($this->tables, 42, false);
        $analysis->save(self::MONTH, 2, $analysis->preview(self::MONTH, 2)['token']);
        $preview = $this->monthly();
        self::assertSame([], $preview['errors']);
        self::assertSame('59.5', $preview['totals']['F']);
        $service = new PayrollCalculationService($this->tables, 42);
        self::assertSame(1, $service->save(self::MONTH, [2 => $preview['token']], false)['success_count']);
        $results = new PayrollResultService($this->tables, 42, false);
        self::assertSame([], $results->detail(self::MONTH, 1)['warnings']);
        $this->db->update('product_personals', ['quantity' => '0'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        self::assertContains(PayrollResultService::PRODUCT_WARNING, $results->detail(self::MONTH, 1)['warnings']);
        $analysis->save(self::MONTH, 2, $analysis->preview(self::MONTH, 2)['token']);
        $preview = $this->monthly();
        self::assertContains(PayrollResultService::PRODUCT_WARNING, $preview['warnings']);
        self::assertSame('7', $preview['totals']['F']);
        self::assertSame('59.5', $results->detail(self::MONTH, 1)['steps'][0]['result']);
        self::assertSame(1, $service->save(self::MONTH, [2 => $preview['token']], true)['success_count']);
        self::assertSame([], $results->detail(self::MONTH, 1)['warnings']);
        $this->db->update('product_analyses', ['amount1' => '999'], ['analysis_type' => 'Employee']);
        self::assertSame('error', $this->monthly()['status']);
        $this->db->update('payroll_formulas', ['formula' => 'PaidWorkDay'], ['id' => 1]);
        self::assertSame('7', $this->monthly()['totals']['F']);
    }

    public function testRevisionAndStandaloneProductionWithoutAttendance(): void
    {
        $this->db->insert('product_bonus_rates', self::RATE);
        $this->db->insert('product_bonus_rates', ['code' => 'R2', 'revision_no' => 2, 'total_unit_price' => '35'] + self::RATE);
        $this->db->insert('product_personals', ['revision_no' => 2] + self::OUTPUT + ['work_history_id' => 2]);
        $this->db->update('attendances', ['is_deleted' => 1], ['id' => 9]);
        $this->db->update('payroll_formulas', ['formula' => 'ProductSalary', 'is_save_payroll' => 1], ['id' => 1]);
        $analysis = new ProductAnalysisService($this->tables, 42, false);
        $preview = $analysis->preview(self::MONTH, 2);
        self::assertNull($preview['summaries'][1]['efficiency']);
        $analysis->save(self::MONTH, 2, $preview['token']);
        $row = $this->monthly();
        self::assertSame('87.5', $row['totals']['F']);
        $this->db->update('product_bonus_rates', ['total_unit_price' => '40'], ['id' => 2]);
        $analysis->save(self::MONTH, 2, $analysis->preview(self::MONTH, 2)['token']);
        $service = new PayrollCalculationService($this->tables, 42);
        self::assertSame(1, $service->save(self::MONTH, [2 => $row['token']], false)['error_count']);
        $row = $this->monthly();
        self::assertSame('100', $row['totals']['F']);
        self::assertSame(1, $service->save(self::MONTH, [2 => $row['token']], false)['success_count']);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        self::assertSame(1, $service->save(self::MONTH, [2 => $row['token']], true)['error_count']);
        self::assertSame('Locked', $this->db->execute('SELECT status FROM payrolls')->fetchColumn(0));
    }

    public function testMultipleGroupsTransferAndManualAmount(): void
    {
        $this->group();
        $groups = new ProductGroupService($this->tables, 42, false);
        $groups->members(1, 2, ['rate' => '1', 'kpi' => '1']);
        $this->db->insert('product_group_details', [
            'product_group_id' => 1, 'employee_id' => 1, 'status' => 'Manual', 'currency_id' => 1,
            'date_from' => '2026-12-01', 'date_to' => '2026-12-31', 'conversed_work_hours' => '7',
            'amount_salary' => '50', 'amount_salary2' => '100', 'description' => 'Nhập tay',
        ]);
        $groups->save(1, $groups->preview(1)['token']);
        $this->db->insert('product_groups', [
            'code' => 'G2', 'org_structure_id' => 2, 'currency_id' => 1, 'product_group_type_id' => 1,
            'month_year' => '2026-12-01', 'date_from' => '2026-12-01', 'date_to' => '2026-12-31',
            'salary_budget' => '20', 'salary_budget2' => '40', 'month_transfer' => '2027-01-01',
        ]);
        $groups->members(2, 2, ['rate' => '1', 'kpi' => '1']);
        $groups->save(2, $groups->preview(2)['token']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductGroupSalary', 'is_save_payroll' => 1], ['id' => 1]);
        self::assertSame('50', $this->monthly()['totals']['F']);
        $this->db->update('payroll_formulas', ['formula' => 'TotalAmoutSalaryTransfer_TEAM'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        self::assertSame('60', $this->monthly('2027-01')['totals']['F']);
        self::assertSame('Nhập tay', $this->db->execute('SELECT description FROM product_group_details WHERE employee_id=1')->fetchColumn(0));
        $this->db->update('work_histories', ['date_expiry' => '2026-12-15'], ['id' => 2]);
        $this->db->insert('work_histories', [
            'employee_id' => 2, 'org_structure_id' => 1, 'date_effective' => '2026-12-16', 'payroll_group_id' => 1,
        ]);
        $this->expectException(\App\Exception\ApiProblemException::class);
        $groups->preview(1);
    }

    public function testPhase09ReportsUseFrozenGroupInputs(): void
    {
        $ddl = file_get_contents(dirname(__DIR__, 3) . '/data/payroll_detail_snapshot_optional.sql');
        foreach (explode(',', substr($ddl, strpos($ddl, 'ADD COLUMN'))) as $column) {
            $this->db->execute('ALTER TABLE payroll_detail_items ' . trim($column));
        }
        $this->group();
        $groups = new ProductGroupService($this->tables, 42, false);
        foreach ([1 => '1', 2 => '2'] as $id => $rate) {
            $groups->members(1, $id, ['rate' => $rate, 'kpi' => '1']);
        }
        $groups->save(1, $groups->preview(1)['token']);
        $this->db->update('payroll_formulas', [
            'formula' => 'ProductGroupSalary + ProductGroup2Type_TEAM + KPIMonthFinalResult', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        $preview = $this->monthly();
        $service = new PayrollCalculationService($this->tables, 42);
        self::assertSame(1, $service->save(self::MONTH, [2 => $preview['token']], false)['success_count']);
        $results = new PayrollResultService($this->tables, 42, false);
        self::assertSame([], $results->detail(self::MONTH, 1)['warnings']);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        $this->db->update('product_group_details', ['rate' => '99'], ['employee_id' => 2]);
        $report = new \App\Service\Report\PayrollReportService($this->tables, 42, false);
        $row = $report->report('performance', ['from' => self::MONTH, 'to' => self::MONTH])['rows'][0];
        self::assertSame('2', $row['rate']);
        self::assertSame('14', $row['weight']);
        self::assertSame('2026-12', $row['origin']);
        self::assertSame(0, bccomp('200', bcadd($row['ProductGroupSalary'], $row['ProductGroupSalary2'], 4), 4));
        self::assertArrayNotHasKey('ProductBonus', $row);
    }

    public function testGroupProviderUsesAllMembersAndChecksSourceOverlap(): void
    {
        $this->group();
        $groups = new ProductGroupService($this->tables, 42, false);
        foreach ([1 => '1', 2 => '2'] as $id => $rate) {
            $groups->members(1, $id, ['rate' => $rate, 'kpi' => '1']);
        }
        $this->db->update('payroll_formulas', [
            'formula' => 'ProductGroupSalary + ProductGroup2Type_TEAM + KPIMonthFinalResult', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        $groups->save(1, $groups->preview(1)['token']);
        $preview = $this->monthly();
        self::assertSame([], $preview['errors']);
        self::assertSame('201', $preview['totals']['F']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductGroupSalary + ProductGroupType_TEAM'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        $this->db->insert('product_bonus_rates', self::RATE);
        $this->db->insert('product_personals', self::OUTPUT + ['work_history_id' => 2]);
        $analysis = new ProductAnalysisService($this->tables, 42, false);
        $analysis->save(self::MONTH, 2, $analysis->preview(self::MONTH, 2)['token']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductSalary + ProductGroupSalary'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        $this->db->update('product_group_details', ['rate' => '5'], ['employee_id' => 1]);
        $this->db->update('payroll_formulas', ['formula' => 'ProductGroupSalary'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
    }

    private function bonusInputs(string $mode): array
    {
        $this->db->update('payroll_formulas', [
            'formula' => 'PaidWorkDay + ProductBonus', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'KPI', 'formula_type' => 'Number', 'formula' => 'KPIMonthFinalResult * 100',
            'order_no' => 15, 'payroll_group_id' => 1, 'is_bonus' => 1, 'is_save_payroll' => 1,
        ]);
        return ['employee_id' => 2, 'payroll_month' => self::MONTH, 'mode' => $mode, 'kpi' => '1.25', 'currency_id' => 1];
    }

    public function testBonusPermissionsAndRecalculation(): void
    {
        $data = $this->bonusInputs('Monthly');
        $url = '/payroll-bonuses';
        $this->post("$url/preview", $data);
        $this->assertResponseCode(403);
        $this->permit('payroll_bonuses', 'view', 'preview');
        $this->get($url);
        $this->assertResponseOk();
        $this->get("$url/get-options");
        $this->assertResponseOk();
        $this->post("$url/preview", ['employee_id' => 3] + $data);
        $this->assertResponseCode(404);
        $this->post("$url/preview", ['kpi' => '-1'] + $data);
        $this->assertResponseCode(422);
        $this->post("$url/preview", $data);
        $this->assertResponseOk();
        $preview = $this->body()['data'];
        self::assertSame('125', $preview['summaries'][0]['amount1']);
        $this->post("$url/calculate", $data + ['token' => $preview['token']]);
        $this->assertResponseCode(403);
        $this->permit('payroll_bonuses', 'calculate');
        $this->post("$url/calculate", $data + ['token' => $preview['token'], 'value1' => '9999']);
        $this->assertResponseOk();
        $this->post("$url/calculate", $data + ['token' => $preview['token']]);
        $this->assertResponseCode(409);
        $this->get("$url/get-list?payroll_month=2026-12");
        self::assertSame(1, $this->body()['total']);
        $this->get("$url/detail/1?payroll_month=2026-12");
        self::assertSame('125', $this->body()['data']['items'][0]['result']);
        self::assertSame('132', $this->monthly()['totals']['F']);
        $this->post("$url/preview", ['mode' => 'Separate'] + $data);
        $this->assertResponseCode(409);
        $this->post("$url/preview", $data);
        $this->post("$url/calculate", $data + ['token' => $this->body()['data']['token']]);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->db->execute('SELECT COUNT(*) FROM payroll_bonuses')->fetchColumn(0));
        $this->db->update('payroll_formulas', ['formula' => 'KPIMonthFinalResult * 150'], ['code' => 'KPI']);
        self::assertSame('error', $this->monthly()['status']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus'], ['code' => 'KPI']);
        $this->post("$url/preview", $data);
        $this->assertResponseCode(422);
    }

    public function testBonusChangesAndDuplicateAdditionsAreBlocked(): void
    {
        $input = $this->bonusInputs('Monthly');
        $service = new PayrollBonusService($this->tables, 42, false);
        $preview = $service->preview(2, $input);
        $this->db->update('payroll_formulas', ['formula' => 'KPIMonthFinalResult * 50'], ['code' => 'KPI']);
        try {
            $service->save(2, $input, $preview['token']);
            self::fail('Expected a stale bonus preview.');
        } catch (\App\Exception\ApiProblemException $error) {
            self::assertSame(409, $error->getCode());
        }
        self::assertSame(0, (int)$this->db->execute('SELECT COUNT(*) FROM payroll_bonuses')->fetchColumn(0));
        $service->save(2, $input, $service->preview(2, $input)['token']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus + ProductBonus'], ['id' => 1]);
        self::assertSame('error', $this->monthly()['status']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus'], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'G', 'formula_type' => 'Number', 'formula' => 'F + ProductBonus', 'order_no' => 11,
            'payroll_group_id' => 1, 'is_save_payroll' => 1,
        ]);
        self::assertSame('error', $this->monthly()['status']);
    }

    public function testBonusTransferAndSeparateDoNotCountTwice(): void
    {
        $data = $this->bonusInputs('Transfer') + ['transfer_month' => '2027-01'];
        $this->permit('payroll_bonuses', 'view', 'preview', 'calculate');
        $url = '/payroll-bonuses';
        $this->post("$url/preview", ['transfer_month' => self::MONTH] + $data);
        $this->assertResponseCode(422);
        $this->post("$url/preview", $data);
        $this->assertResponseOk();
        $this->post("$url/calculate", $data + ['token' => $this->body()['data']['token']]);
        $this->assertResponseOk();
        self::assertSame('error', $this->monthly()['status']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus'], ['id' => 1]);
        self::assertSame('125', $this->monthly('2027-01')['totals']['F']);
        $duplicate = $this->db->execute('SELECT * FROM payroll_bonuses')->fetch('assoc');
        unset($duplicate['id']);
        $this->db->insert('payroll_bonuses', $duplicate);
        self::assertSame('error', $this->monthly('2027-01')['status']);
        $this->db->update('payroll_bonuses', ['is_deleted' => 1], ['id' => 2]);
        $data = ['payroll_month' => '2027-01', 'mode' => 'Separate'] + $data;
        $this->post("$url/preview", $data);
        $this->assertResponseOk();
        $this->post("$url/calculate", $data + ['token' => $this->body()['data']['token']]);
        $this->assertResponseOk();
        self::assertSame('125', $this->monthly('2027-01')['totals']['F']);
    }

    public function testEffectiveCatalogsAndConflicts(): void
    {
        foreach (['efficiencies', 'product_bonus_rates'] as $module) {
            $this->permit($module, 'view', 'create', 'edit', 'delete');
            $this->get('/' . str_replace('_', '-', $module));
            $this->assertResponseOk();
        }
        $target = [
            'code' => 'E', 'efficiency_year' => 2026, 'seniority_month' => 24, 'month1' => '1.25',
            'date_from' => '2026-01-01', 'date_to' => '2026-12-31',
        ];
        $this->post('/efficiencies/add', $target);
        $this->assertResponseOk();
        $this->post('/efficiencies/add', ['code' => 'E2'] + $target);
        $this->assertResponseCode(409);
        $this->post('/product-bonus-rates/add', self::RATE);
        $this->assertResponseOk();
        $this->post('/product-bonus-rates/add', ['code' => 'R2'] + self::RATE);
        $this->assertResponseCode(409);
        $this->post('/product-bonus-rates/add', ['code' => 'R2', 'revision_no' => 2] + self::RATE);
        $this->assertResponseOk();
        $this->post('/product-bonus-rates/add', ['code' => 'R3', 'org_structure_id' => 3] + self::RATE);
        $this->assertResponseCode(403);
    }
}
