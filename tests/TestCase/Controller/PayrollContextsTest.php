<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollContextService;
use App\Service\Payroll\PayrollFormulaEngine;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class PayrollContextsTest extends TestCase
{
    use IntegrationTestTrait;

    use PayrollContextFixtureTrait;

    private const URL = '/payroll-contexts';
    private const PERMISSION = 'payroll_contexts';

    private function service(): PayrollContextService
    {
        return new PayrollContextService($this->tables, 42);
    }

    public function testSavedAttendanceAndIndependentContext(): void
    {
        $service = $this->service();
        $context = $service->detail('2026-12-20', 2);
        self::assertSame('2026-12-01', $context['payroll_month']);
        self::assertSame('2026-12-31', $context['date_to']);
        self::assertSame('available', $context['status']);
        self::assertTrue($context['can_calculate']);
        $v = $context['variables'];
        self::assertSame('27', $v['StdWorkDay']);
        self::assertSame('12', $v['RealWorkDay']);
        self::assertSame('7', $v['PaidWorkDay']);
        self::assertSame('1', $v['DutyAdjustmentDays']);
        self::assertSame('1', $v['DutyDays']);
        self::assertSame('2', $v['DutyCount']);
        self::assertSame('8', $v['PaidLeaveHours']);
        self::assertSame('4', $v['UnPaidLeaveHours']);
        self::assertSame('8', $v['LeaveHours_P1']);
        self::assertSame('1', $v['LeaveCount_P1']);
        self::assertSame('2.5', $v['OvertimeHours_OT1']);
        self::assertSame('0', $v['OvertimeHours_OT2']);
        self::assertSame('0.5', $v['LateHours']);
        self::assertSame('0.25', $v['EarlyHours']);
        self::assertSame('2', $v['LateEarlyCount']);
        self::assertSame('0', $context['attendance']['formula_days'][0]['result']);
        self::assertSame('10', $v['WorkHours_1']);
        self::assertSame('15000000', $v['BasicSalaryNew']);
        self::assertSame('1200.25', $v['AllowanceValue1']);
        self::assertSame('8000000', $v['SalaryInsurance']);
        self::assertSame('0.125', $v['InsuranceRate']);
        self::assertSame('O2', $v['OrgStructureCode']);
        self::assertSame('G1', $v['PayrollGroupCode']);
        self::assertSame('T1', $v['PayrollTableCode']);
        self::assertSame('1990-01-01', $v['DOB']);
        self::assertSame('unsupported', $context['variable_sources']['EmpSocialInsAmount']['status']);
        self::assertFalse($context['variable_sources']['EmpSocialInsAmount']['required']);
        self::assertArrayNotHasKey('F', $v);
        $engine = new PayrollFormulaEngine();
        $plan = $engine->compile('[BasicSalaryNew] / StdWorkDay * PaidWorkDay', [
            'BasicSalaryNew' => 'Number', 'StdWorkDay' => 'Number', 'PaidWorkDay' => 'Number',
        ]);
        self::assertSame('3888888.8889', $engine->evaluate($plan, $v));
        $missing = $service->detail(self::MONTH, 1);
        self::assertFalse($missing['can_calculate']);
        self::assertSame('missing', $missing['variable_sources']['PaidWorkDay']['status']);
        self::assertArrayNotHasKey('PaidWorkDay', $missing['variables']);
        self::assertArrayNotHasKey('BasicSalaryNew', $missing['variables']);
        self::assertSame('7', (string)$this->db->execute('SELECT paid_work_day FROM attendances')->fetchColumn(0));
        foreach (['payrolls', 'payroll_details', 'payroll_detail_items'] as $table) {
            self::assertSame(0, (int)$this->db->execute("SELECT COUNT(*) FROM $table")->fetchColumn(0));
        }
    }

    public function testScopeAndReportEndpoints(): void
    {
        $url = self::URL;
        $month = '?payroll_month=' . self::MONTH;
        foreach (['', '/get-list', '/get-options', '/employee-lookup', '/detail/2', '/export'] as $path) {
            $this->get($url . $path . $month);
            $this->assertResponseCode(403);
        }
        $this->grant('view');
        $this->get($url);
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-export');
        $this->assertResponseNotContains('contextDetail');
        $this->get("$url/get-options");
        $this->assertResponseOk();
        self::assertSame([1, 2], array_map('intval', array_column($this->body()['data']['org_structure_id'], 'id')));
        $this->get("$url/employee-lookup$month");
        $this->assertResponseOk();
        self::assertSame(['E1', 'E2'], array_column($this->body()['data'], 'code'));
        self::assertSame(['id', 'code', 'name'], array_keys($this->body()['data'][0]));
        $this->get("$url/get-list$month&employee_ids[]=2&employee_ids[]=3");
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['total']);
        self::assertSame('7', $this->body()['data'][0]['PaidWorkDay']);
        self::assertArrayNotHasKey('variables', $this->body()['data'][0]);
        $this->get("$url/get-list$month&org_structure_id=3");
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['total']);
        $this->get("$url/get-list$month&status=missing");
        $this->assertResponseOk();
        self::assertSame(['E1'], array_column($this->body()['data'], 'employee_code'));
        $this->get("$url/detail/2$month");
        $this->assertResponseCode(403);
        $this->get("$url/export$month");
        $this->assertResponseCode(403);
        $this->grant('detail', 'export');
        $this->get("$url/detail/2$month");
        $this->assertResponseOk();
        self::assertSame('7', $this->body()['data']['variables']['PaidWorkDay']);
        $this->get("$url/detail/3$month");
        $this->assertResponseCode(404);
        $this->get("$url/export$month&status=available");
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'payroll-input-');
        try {
            file_put_contents($file, $bytes);
            $sheet = IOFactory::load($file)->getActiveSheet();
            self::assertSame(2, $sheet->getHighestRow());
            self::assertSame('E2', $sheet->getCell('A2')->getValue());
            self::assertSame('15000000', $sheet->getCell('F2')->getValue());
            self::assertSame('s', $sheet->getCell('F2')->getDataType());
        } finally {
            unlink($file);
        }
        foreach (['?payroll_month=2026-13', "$month&employee_id=-1", "$month&status=bad", "$month&page=0"] as $query) {
            $this->get("$url/get-list$query");
            $this->assertResponseCode(422);
        }
        $this->grant('scope_all');
        $this->get("$url/detail/3$month");
        $this->assertResponseOk();
        self::assertSame('E3', $this->body()['data']['employee_code']);
    }

    public function testTransfersAndEmploymentDates(): void
    {
        $this->db->update('employees', [
            'date_employment' => '2026-12-05', 'date_end_probation' => '2026-12-15', 'date_quit' => '2026-12-27',
        ], ['id' => 2]);
        $this->db->update('work_histories', ['date_effective' => '2026-12-05', 'date_expiry' => '2026-12-14'], ['id' => 2]);
        $this->db->insert('work_histories', [
            'id' => 4, 'employee_id' => 2, 'org_structure_id' => 1, 'date_effective' => '2026-12-15',
            'payroll_group_id' => 2, 'payroll_table_id' => 2, 'date_quit' => '2026-12-27',
        ]);
        $this->db->update('attendances', ['work_history_id' => 4], ['id' => 9]);
        $this->db->insert('payroll_formulas', [
            'code' => 'OTHER', 'formula_type' => 'Number', 'formula' => 'DutyCount', 'order_no' => 10,
            'payroll_group_id' => 2, 'is_all_payroll_group' => 0,
        ]);
        $service = $this->service();
        $data = $service->detail(self::MONTH, 2);
        self::assertSame(['F'], $data['formula_groups'][1]);
        self::assertSame(['OTHER'], $data['formula_groups'][2]);
        self::assertTrue($data['variable_sources']['BasicSalaryNew']['required']);
        self::assertTrue($data['variable_sources']['DutyCount']['required']);
        self::assertSame('conflict', $data['status']);
        self::assertFalse($data['can_calculate']);
        self::assertSame([1, 2], array_column($data['work_histories'], 'payroll_group_id'));
        self::assertSame([2, 1], array_column($data['work_histories'], 'org_structure_id'));
        self::assertSame('2026-12-27', $data['work_histories'][1]['to']);
        self::assertSame('7', $data['variables']['PaidWorkDay']);
        self::assertSame('1', $data['variables']['IsFirstMonth']);
        self::assertSame('1', $data['variables']['IsTerminal']);
        self::assertSame('2', $data['variables']['IsProbation']);
        self::assertSame('1', $data['variables']['SeniorityMonth']);
        self::assertSame(1, $service->page(['payroll_month' => self::MONTH, 'payroll_group_id' => 2], 1)['total']);
        self::assertSame(1, $service->page(['payroll_month' => '2027-01'], 1)['total']);
        $this->db->update('work_histories', ['org_structure_id' => 3], ['id' => 2]);
        self::assertSame([], $service->lookup(self::MONTH, 'E2'));
        $this->db->update('work_histories', ['is_deleted' => 1], ['id' => 1]);
        $this->db->update('work_histories', ['payroll_group_id' => null], ['id' => 4]);
        self::assertSame('missing', $service->detail(self::MONTH, 1)['status']);
        self::assertNull($service->detail(self::MONTH, 1)['work_history_id']);
        $this->db->update('work_histories', ['is_deleted' => 1], ['id' => 2]);
        self::assertNull($service->detail(self::MONTH, 2)['payroll_group_id']);
    }

    public function testSalaryIntervalsAndTraceReconciliation(): void
    {
        foreach (
            ['2026-10-01' => 12000000, '2026-12-15' => 18000000, '2026-12-25' => 20000000,
            '2027-01-01' => 25000000] as $day => $amount
        ) {
            $this->db->insert('basic_salaries', ['date_effective' => $day, 'basic_salary' => $amount] + self::SALARY);
        }
        $this->db->insert('basic_salaries', ['date_effective' => '2026-12-28', 'is_deleted' => 1] + self::SALARY);
        $service = $this->service();
        self::assertSame('12000000', $service->detail('2026-11', 2)['variables']['BasicSalaryOld']);
        $data = $service->detail(self::MONTH, 2);
        self::assertSame(['2026-12-01', '2026-12-15', '2026-12-25'], array_column($data['salary_periods'], 'from'));
        self::assertSame(['2026-12-14', '2026-12-24', '2026-12-31'], array_column($data['salary_periods'], 'to'));
        self::assertSame('18000000', $data['variables']['BasicSalaryOld']);
        self::assertSame('20000000', $data['variables']['BasicSalaryNew']);
        self::assertSame('15000000', $data['variables']['BasicSalary_1']);
        self::assertSame('18000000', $data['variables']['BasicSalary_2']);
        self::assertSame('20000000', $data['variables']['BasicSalary_3']);
        self::assertSame('4', $data['variables']['WorkHours_1']);
        self::assertSame('6', $data['variables']['WorkPaidHours_3']);
        self::assertSame('8', $data['variables']['PaidLeaveHours_2']);
        self::assertSame('30', $data['variables']['LateMinRound_1']);
        self::assertSame('15', $data['variables']['EarlyMinRound_1']);
        self::assertSame('conflict', $data['attendance']['allocation']);
        self::assertArrayNotHasKey('paid_days', $data['salary_periods'][0]);
        $this->db->update('attendance_items', ['paid_work_day_formula_result' => 3, 'paid_leave_hours' => 0], ['id' => 2]);
        $this->db->update('attendance_items', ['paid_work_day_formula_result' => 3], ['id' => 3]);
        $data = $service->detail(self::MONTH, 2);
        self::assertSame('available', $data['attendance']['allocation']);
        self::assertSame(['1.000000', '3.000000', '3.000000'], array_column($data['salary_periods'], 'paid_days'));
        self::assertSame('7', $data['variables']['PaidWorkDay']);
    }

    public function testAllowanceRulesAndMissingInputs(): void
    {
        $this->db->update('payroll_formulas', ['formula' => 'UsualAllowance_A + UnusualAllowance_A'], ['id' => 1]);
        $usual = [
            'employee_id' => 2, 'usual_allowance_id' => 1, 'date_start' => '2026-10-01',
            'amount_currency_id' => 1, 'amount' => '500000',
        ];
        $this->db->insert('employee_usual_allowances', $usual);
        $this->db->insert('employee_usual_allowances', ['date_start' => '2026-01-01', 'date_end' => '2026-10-01'] + $usual);
        $event = [
            'employee_id' => 2, 'unusual_allowance_id' => 1, 'date_start' => '2026-12-10',
            'date_end' => '2026-12-10', 'amount_currency_id' => 1, 'amount' => '500000',
        ];
        $this->db->insert('employee_unusual_allowances', $event);
        $this->db->insert('employee_unusual_allowances', ['amount' => '700000'] + $event);
        $service = $this->service();
        $data = $service->detail(self::MONTH, 2);
        self::assertSame('500000', $data['variables']['UsualAllowance_A']);
        self::assertSame('1200000', $data['variables']['UnusualAllowance_A']);
        self::assertSame('1200.25', $data['variables']['AllowanceValue1']);
        self::assertTrue($data['can_calculate']);
        $this->db->update('employee_usual_allowances', ['date_end' => '2026-12-15'], ['id' => 1]);
        $this->db->insert('employee_usual_allowances', ['date_start' => '2026-12-16'] + $usual);
        $this->db->update('employee_unusual_allowances', ['amount_currency_id' => 2], ['id' => 1]);
        $data = $service->detail(self::MONTH, 2);
        self::assertSame('conflict', $data['status']);
        self::assertCount(2, $data['allowance_periods']['usual']);
        self::assertArrayNotHasKey('UsualAllowance_A', $data['variables']);
        self::assertArrayNotHasKey('UnusualAllowance_A', $data['variables']);
        $this->db->update('employee_unusual_allowances', ['amount_currency_id' => 1, 'date_end' => '2027-01-02'], ['id' => 1]);
        $data = $service->detail(self::MONTH, 2);
        self::assertStringContainsString('nhiều kỳ', $data['variable_sources']['UnusualAllowance_A']['note']);
        $this->db->update('employee_unusual_allowances', ['date_end' => '2026-12-10'], ['id' => 1]);
        $this->db->update('unusual_allowances', ['formula' => 'A + 1'], ['id' => 1]);
        $data = $service->detail(self::MONTH, 2);
        self::assertStringContainsString('công thức', $data['variable_sources']['UnusualAllowance_A']['note']);
        $this->db->update('payroll_formulas', ['formula' => 'EmpSocialInsAmount'], ['id' => 1]);
        $data = $this->service()->detail(self::MONTH, 2);
        self::assertSame('unsupported', $data['status']);
        self::assertSame(['EmpSocialInsAmount'], $data['missing_variables']);
        self::assertFalse($data['can_calculate']);
    }

    public function testBatchedQueryCountAndPagination(): void
    {
        $service = $this->service();
        $filters = ['payroll_month' => self::MONTH];
        $service->page($filters, 1);
        $this->db->queries = 0;
        $service->page($filters, 1);
        $small = $this->db->queries;
        foreach (range(4, 53) as $id) {
            $this->db->insert('employees', ['id' => $id, 'code' => "E$id", 'employee_name' => "Mẫu $id", 'org_structure_id' => 1]);
            $this->db->insert('work_histories', [
                'employee_id' => $id, 'date_effective' => '2026-01-01', 'org_structure_id' => 1,
                'payroll_group_id' => 1, 'payroll_table_id' => 1,
            ]);
        }
        $this->db->queries = 0;
        $page = $service->page($filters, 1);
        self::assertSame(52, $page['total']);
        self::assertCount(50, $page['data']);
        self::assertGreaterThan(0, $small);
        self::assertSame($small, $this->db->queries);
        self::assertCount(2, $service->page($filters, 2)['data']);
        self::assertSame(51, $service->page($filters + ['status' => 'missing'], 2)['total']);
    }

    public function testIncompleteAndContradictoryAttendance(): void
    {
        $this->db->update('payroll_formulas', ['formula' => 'WorkPaidHours_1 + PaidWorkDay'], ['id' => 1]);
        $service = $this->service();
        $this->db->update('attendance_items', ['work_paid_hours' => null], ['id' => 1]);
        $context = $service->detail(self::MONTH, 2);
        self::assertSame('missing', $context['status']);
        self::assertSame(['WorkPaidHours_1'], $context['missing_variables']);
        self::assertSame('7', $context['variables']['PaidWorkDay']);
        $this->db->update('attendance_items', ['is_deleted' => 1], ['attendance_id' => 9]);
        $context = $service->detail(self::MONTH, 2);
        self::assertArrayNotHasKey('OvertimeHours_OT2', $context['variables']);
        self::assertArrayNotHasKey('DutyDays', $context['variables']);
        self::assertSame('7', $context['variables']['PaidWorkDay']);
        $this->db->insert('attendances', ['employee_id' => 2, 'attendance_month' => '2026-12-01']);
        $context = $service->detail(self::MONTH, 2);
        self::assertSame('conflict', $context['status']);
        self::assertArrayNotHasKey('PaidWorkDay', $context['variables']);
        self::assertFalse($context['can_calculate']);
    }

    public function testMissingInsuranceAndUnusedSources(): void
    {
        $this->db->update('insurance_salaries', ['is_deleted' => 1], ['employee_id' => 2]);
        $this->db->update('employees', ['date_quit' => '2027-02-01'], ['id' => 2]);
        $this->db->update('basic_salaries', ['date_effective' => '2026-12-16'], ['employee_id' => 2]);
        $context = $this->service()->detail(self::MONTH, 2);
        self::assertSame('0', $context['variables']['IsTerminal']);
        self::assertSame('15000000', $context['variables']['BasicSalary_1']);
        self::assertSame('6', $context['variables']['WorkHours_1']);
        self::assertArrayNotHasKey('BasicSalaryOld', $context['variables']);
        self::assertArrayNotHasKey('SalaryInsurance', $context['variables']);
        self::assertSame('missing', $context['variable_sources']['SalaryInsurance']['status']);
        self::assertSame('not_applicable', $context['variable_sources']['UsualAllowance_A']['status']);
        self::assertTrue($context['can_calculate']);
        $this->db->update('payroll_formulas', ['formula' => 'SalaryInsurance'], ['id' => 1]);
        $context = $this->service()->detail(self::MONTH, 2);
        self::assertFalse($context['can_calculate']);
        self::assertSame(['SalaryInsurance'], $context['missing_variables']);
    }

    public function testWrongLinkedHistoryAndSalaryBoundaries(): void
    {
        $this->db->update('attendances', ['work_history_id' => 3], ['id' => 9]);
        self::assertSame([], $this->service()->lookup(self::MONTH, 'E2'));
        $all = new PayrollContextService($this->tables, 42, true);
        self::assertSame('conflict', $all->detail(self::MONTH, 2)['status']);
        $this->db->update('attendances', ['work_history_id' => 2], ['id' => 9]);
        $this->db->insert('basic_salaries', [
            'date_effective' => '2026-12-16', 'basic_salary' => '18000000.0001', 'allowance_value1' => '900',
        ] + self::SALARY);
        $data = $this->service()->detail(self::MONTH, 2);
        self::assertCount(2, $data['salary_periods']);
        self::assertSame('18000000.0001', $data['variables']['BasicSalaryNew']);
        self::assertSame('1200.25', $data['variables']['AllowanceValue1Old']);
        self::assertSame('900', $data['variables']['AllowanceValue1']);
        self::assertSame('4', $data['variables']['WorkHours_1']);
        self::assertSame('6', $data['variables']['WorkHours_2']);
        self::assertSame('7', $data['variables']['PaidWorkDay']);
        self::assertSame('conflict', $data['attendance']['allocation']);
        $this->db->update('work_histories', ['payroll_group_id' => null], ['id' => 2]);
        self::assertSame('missing', $this->service()->detail(self::MONTH, 2)['status']);
    }

    public function testRequiredPreviousAndUnconfiguredInputs(): void
    {
        $this->db->update('payroll_formulas', ['is_save_payroll' => 1], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'PREVIOUS', 'formula_type' => 'Number', 'formula' => '[F]', 'order_no' => 20,
            'is_all_payroll_group' => 1, 'is_get_back' => 1, 'month_get_back' => 2,
        ]);
        $data = $this->service()->detail(self::MONTH, 2);
        self::assertSame('unsupported', $data['status']);
        self::assertSame(['previous:2:F'], $data['missing_variables']);
        self::assertArrayNotHasKey('previous:2:F', $data['variables']);
        $this->db->update('payroll_formulas', ['is_deleted' => 1], ['id' => 2]);
        $this->db->update('payroll_formulas', ['formula' => 'UsualAllowance_A'], ['id' => 1]);
        $data = $this->service()->detail(self::MONTH, 2);
        self::assertSame('not_applicable', $data['variable_sources']['UsualAllowance_A']['status']);
        self::assertFalse($data['can_calculate']);
        $this->db->update('payroll_formulas', ['formula' => 'F + 1'], ['id' => 1]);
        $data = $this->service()->detail(self::MONTH, 2);
        self::assertSame('conflict', $data['status']);
        self::assertStringContainsString('F -> F', $data['errors'][0]);
    }
}
