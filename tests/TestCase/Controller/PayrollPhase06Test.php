<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollBonusService;
use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollResultService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/** Synthetic policy values exercise the graph. They are not statutory rates or production defaults. */
final class PayrollPhase06Test extends TestCase
{
    use IntegrationTestTrait;
    use PayrollContextFixtureTrait {
        setUp as private sourceSetup;
    }

    private const PERMISSION = 'payroll_policies';
    private const URL = '/payroll-policies';
    private const EMPLOYEE = ['employee_id' => 2, 'date_effective' => '2026-01-01'];
    private const CONFIRMED = ['confirmed_by' => 42, 'confirmed_at' => '2026-12-31'];
    private const INSURANCE = [
        'currency_id' => 1, 'employee_rate' => '10', 'employer_rate' => '20',
        'floor' => '100', 'cap' => '1000', 'precision' => 2,
    ];
    private const TAX = [
        'currency_id' => 1, 'precision' => 2, 'method' => 'Progressive', 'residency' => 'Resident',
        'contract_types' => [1], 'personal' => '100', 'dependent' => '50', 'eligible_insurance' => ['SI', 'HI'],
        'income' => ['F' => 'taxable', 'EX' => ['limit' => '100']], 'deductions' => ['A' => 'advance'],
        'gross' => 'G', 'total' => 'D', 'net' => 'N',
        'brackets' => [['upper' => '500', 'rate' => '10'], ['upper' => null, 'rate' => '20']],
        'rate' => null, 'threshold' => '0',
    ];
    private const CONDITIONS = [
        'dependents_reviewed' => true, 'maternity' => false, 'insurance' => ['SI' => true, 'HI' => true, 'UI' => false],
        'basis_date' => null, 'reason' => 'Dữ liệu giả lập',
    ];

    protected function setUp(): void
    {
        $this->sourceSetup();
        $root = dirname(__DIR__, 3) . '/data/';
        $sql = file_get_contents($root . 'payroll_phase06_proposal.sql');
        preg_match_all('/CREATE TABLE (payroll_\w+) \((.*?)\) ENGINE=/s', $sql, $tables, PREG_SET_ORDER);
        foreach ($tables as [, $name, $body]) {
            $columns = [];
            foreach (explode("\n", $body) as $line) {
                if (!preg_match('/^    ([a-z_]+) (INT|TINYINT|VARCHAR|CHAR|LONGTEXT|DATE)/', $line, $match)) {
                    continue;
                }
                $columns[] = $match[1] . match (true) {
                    $match[1] === 'id' => ' INTEGER PRIMARY KEY',
                    $match[1] === 'is_deleted' => ' BOOLEAN DEFAULT 0',
                    $match[1] === 'status' => $name === 'payroll_policies' ? " TEXT DEFAULT 'Draft'" : " TEXT DEFAULT 'Pending'",
                    $match[2] === 'TINYINT' => ' BOOLEAN',
                    $match[2] === 'INT' => ' INTEGER',
                    in_array($match[1], ['created', 'modified', 'approved_at', 'confirmed_at'], true) => ' DATETIME',
                    $match[2] === 'DATE' => ' DATE',
                    default => ' TEXT',
                };
            }
            $this->db->execute("CREATE TABLE $name (" . implode(', ', $columns) . ')');
        }
        $ddl = file_get_contents($root . 'payroll_detail_snapshot_optional.sql');
        foreach (explode(',', substr($ddl, strpos($ddl, 'ADD COLUMN'))) as $column) {
            $this->db->execute('ALTER TABLE payroll_detail_items ' . trim($column));
        }
        AttendanceFixture::createSchema($this->db, ['contracts', 'contract_types']);
        foreach (['PayrollPolicies', 'PayrollEmployeeProfiles', 'PayrollPeriodConfirmations', 'PayrollDependents'] as $alias) {
            $this->tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->db->insert('contract_types', [
            'id' => 1, 'code' => 'T', 'is_social_ins' => 1, 'is_health_ins' => 1, 'is_un_employ_ins' => 0,
        ]);
        $this->db->insert('contracts', [
            'id' => 5, 'employee_id' => 2, 'work_history_id' => 2, 'contract_type_id' => 1, 'date_start' => '2026-01-01',
        ]);
    }

    private function policy(string $kind, array $rules): array
    {
        return [
            'payroll_group_id' => 1, 'policy_kind' => $kind, 'scope_code' => 'TEST', 'date_effective' => '2026-01-01',
            'legal_reference' => 'Giả lập', 'rules_json' => json_encode($rules, JSON_THROW_ON_ERROR),
        ];
    }

    private function configure(): void
    {
        foreach (['SI' => self::INSURANCE, 'HI' => ['cap' => '500'] + self::INSURANCE, 'Tax' => self::TAX] as $kind => $rules) {
            $this->db->insert('payroll_policies', $this->policy($kind, $rules) + [
                'status' => 'Approved', 'approved_by' => 42, 'approved_at' => '2026-01-01',
            ]);
        }
        $this->db->insert('payroll_employee_profiles', self::EMPLOYEE + self::CONFIRMED + [
            'contract_id' => 5, 'social_insured' => 1, 'health_insured' => 1, 'unemployment_insured' => 0,
            'insurance_scope' => 'TEST', 'tax_scope' => 'TEST', 'residency' => 'Resident',
            'withholding_method' => 'Progressive',
        ]);
        $this->db->insert('payroll_period_confirmations', self::CONFIRMED + [
            'employee_id' => 2, 'payroll_month' => '2026-12-01', 'payment_date' => '2027-01-05',
            'conditions_json' => json_encode(self::CONDITIONS), 'deduction_refs_json' => '[1]',
        ]);
        $this->db->insert('payroll_dependents', self::EMPLOYEE + self::CONFIRMED + [
            'dependent_key' => str_repeat('a', 64), 'status' => 'Confirmed',
        ]);
        $this->db->update('insurance_salaries', ['ins_sal_currency_id' => 1, 'date_effective' => '2026-01-01'], ['id' => 1]);
        $this->db->insert('employee_unusual_allowances', [
            'employee_id' => 2, 'unusual_allowance_id' => 1, 'amount' => '200', 'amount_currency_id' => 1,
            'date_start' => '2026-12-01', 'date_end' => '2026-12-01',
        ]);
        $this->db->update('payroll_formulas', ['formula' => '1000'], ['id' => 1]);
        $formulas = [
            'EX' => '150', 'G' => 'F + EX',
            'D' => 'EmployeeInsuranceTotal + PersonalIncomeTax + SalaryAdvance + OtherDeductions',
            'N' => 'G - D',
        ];
        $order = 10;
        foreach ($formulas as $code => $formula) {
            $this->db->insert('payroll_formulas', [
                'code' => $code, 'formula_type' => 'Number', 'formula' => $formula, 'order_no' => ++$order,
                'payroll_group_id' => 1, 'is_save_payroll' => 1,
            ]);
        }
    }

    private function service(): PayrollCalculationService
    {
        return new PayrollCalculationService($this->tables, 42);
    }

    private function preview(): array
    {
        return $this->service()->preview(['payroll_month' => self::MONTH, 'employee_ids' => [2]])['data'][0];
    }

    public function testPhase09ReportsUseOnlySavedPolicyAndPaymentEvidence(): void
    {
        $this->configure();
        $preview = $this->preview();
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $preview['token']], false)['success_count']);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        $this->db->update('payroll_policies', ['rules_json' => '{}'], ['id' => 3]);
        $this->db->update('payroll_period_confirmations', ['payment_date' => '2027-03-01'], ['id' => 1]);
        $this->db->update('insurance_salaries', ['insurance_salary' => '500'], ['id' => 1]);
        $reports = new \App\Service\Report\PayrollReportService($this->tables, 42, false);
        $filters = ['from' => self::MONTH, 'to' => self::MONTH];
        $insurance = $reports->report('insurance', $filters)['rows'][0];
        self::assertSame('1000', $insurance['si_basis']);
        self::assertSame('500', $insurance['hi_basis']);
        self::assertSame('Không áp dụng', $insurance['ui_state']);
        self::assertArrayNotHasKey('ui_employee', $insurance);
        self::assertSame('450.0000', $insurance['contribution']);
        $tax = $reports->report('tax', $filters)['rows'][0];
        self::assertSame('2027-01', $tax['tax_month']);
        self::assertSame('2027-01-05', $tax['payment_date']);
        self::assertSame('100', $tax['PersonalIncomeTax']);
        self::assertSame('100', $tax['TaxExemptIncome']);
        self::assertSame('1', $tax['DependantCount']);
        $summary = $reports->report('summary', $filters)['rows'][0];
        self::assertSame('1150', $summary['gross']);
        self::assertSame('700', $summary['net']);
        self::assertSame('450', $summary['deductions']);
    }

    public function testConfirmedPolicyGraphPreviewAndHistoricalSnapshot(): void
    {
        $this->configure();
        $preview = $this->preview();
        self::assertSame([], $preview['errors']);
        $values = array_column($preview['steps'], 'result', 'code');
        self::assertSame('150', $values['EmployeeInsuranceTotal']);
        self::assertSame('300', $values['EmployerInsuranceTotal']);
        self::assertSame('100', $values['TaxExemptIncome']);
        self::assertSame('750', $values['TaxableAssessableIncome']);
        self::assertSame('100', $values['PersonalIncomeTax']);
        self::assertSame('450', $values['D']);
        self::assertSame('700', $values['N']);
        self::assertSame('0', $values['EmpUnemployAmount']);
        self::assertSame(0, (int)$this->db->execute('SELECT COUNT(*) FROM payrolls')->fetchColumn(0));
        $saved = $this->service()->save(self::MONTH, [2 => $preview['token']], false);
        self::assertSame(1, $saved['success_count']);
        $results = new PayrollResultService($this->tables, 42, false);
        $detail = $results->detail(self::MONTH, 1);
        $this->db->update('payroll_policies', ['rules_json' => json_encode(['personal' => '200'] + self::TAX)], ['id' => 3]);
        self::assertSame($detail, $results->detail(self::MONTH, 1));
        $steps = array_column($detail['steps'], null, 'code');
        self::assertSame('2027-01-05', $steps['D']['evidence']['payment_date']);
        self::assertSame('100', $steps['D']['evidence']['policies']['Tax']['rules']['personal']);
        self::assertSame('Lương thực lĩnh', $steps['N']['group']);
        self::assertSame('700', $steps['N']['result']);
        $draft = $this->preview();
        self::assertSame('720', $draft['totals']['N']);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $draft['token']], true)['success_count']);
    }

    public function testProductBonusUsesConfiguredTaxClassOnceAndKeepsInsuranceBasis(): void
    {
        $this->configure();
        AttendanceFixture::createSchema($this->db, ['payroll_bonuses'], dirname(__DIR__, 3) . '/docs/payroll/HRM_V2_Payroll_Business.sql');
        $this->tables->setConfig('PayrollBonuses', ['connection' => $this->db]);
        $this->db->insert('payroll_formulas', [
            'code' => 'KPI', 'formula_type' => 'Number', 'formula' => 'KPIMonthFinalResult * 100',
            'order_no' => 20, 'payroll_group_id' => 1, 'is_bonus' => 1, 'is_save_payroll' => 1,
        ]);
        $bonus = new PayrollBonusService($this->tables, 42, false);
        $data = ['payroll_month' => self::MONTH, 'mode' => 'Monthly', 'currency_id' => 1, 'kpi' => '1.5'];
        $bonus->save(2, $data, $bonus->preview(2, $data)['token']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus'], ['code' => 'EX']);
        $preview = $this->preview();
        self::assertSame([], $preview['errors']);
        $values = array_column($preview['steps'], 'result', 'code');
        self::assertSame('1150', $values['G']);
        self::assertSame('100', $values['TaxExemptIncome']);
        self::assertSame('100', $values['PersonalIncomeTax']);
        self::assertSame('150', $values['EmployeeInsuranceTotal']);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $preview['token']], false)['success_count']);
        $detail = (new PayrollResultService($this->tables, 42, false))->detail(self::MONTH, 1);
        self::assertSame('KPI', $detail['product_sources']['bonus:1']['code']);
        $this->db->update('payroll_formulas', ['formula' => 'ProductBonus'], ['code' => 'F']);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('payroll_formulas', ['formula' => '1000'], ['code' => 'F']);
        $this->db->update('payroll_policies', [
            'rules_json' => json_encode(['income' => ['F' => 'taxable', 'EX' => 'taxable']] + self::TAX),
        ], ['id' => 3]);
        $values = array_column($this->preview()['steps'], 'result', 'code');
        self::assertSame('120', $values['PersonalIncomeTax']);
        self::assertSame('150', $values['EmployeeInsuranceTotal']);
    }

    public function testStalePolicyAndDeductionChangesCannotBeSaved(): void
    {
        $this->configure();
        $first = $this->preview();
        $this->db->update('payroll_policies', ['rules_json' => json_encode(['cap' => '1100'] + self::INSURANCE)], ['id' => 1]);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $first['token']], false)['error_count']);
        $row = $this->preview();
        $this->db->update('employee_unusual_allowances', ['amount' => '199'], ['id' => 1]);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $row['token']], false)['error_count']);
        $this->db->execute("CREATE TRIGGER fail_item BEFORE INSERT ON payroll_detail_items
            WHEN NEW.element = 'PersonalIncomeTax' BEGIN SELECT RAISE(ABORT, 'test'); END");
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $this->preview()['token']], false)['error_count']);
        foreach (['payrolls', 'payroll_details', 'payroll_detail_items'] as $table) {
            self::assertSame(0, (int)$this->db->execute("SELECT COUNT(*) FROM $table")->fetchColumn(0));
        }
        $this->db->execute('DROP TRIGGER fail_item');
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $this->preview()['token']], false)['success_count']);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testTaxEffectiveAtPaymentAndDependentRegistration(): void
    {
        $this->configure();
        $this->db->update('payroll_policies', ['date_expiry' => '2026-12-31'], ['id' => 3]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->insert('payroll_policies', [
            'date_effective' => '2027-01-01', 'status' => 'Approved', 'approved_by' => 42, 'approved_at' => '2026-12-01',
        ] + $this->policy('Tax', ['personal' => '200'] + self::TAX));
        self::assertSame('720', $this->preview()['totals']['N']);
        $this->db->update('payroll_dependents', ['date_effective' => '2027-01-06'], ['id' => 1]);
        self::assertSame('710', $this->preview()['totals']['N']);
        $this->db->update('payroll_dependents', ['date_effective' => '2027-01-05', 'status' => 'Pending'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('payroll_dependents', ['status' => 'Confirmed'], ['id' => 1]);
        $this->db->insert('payroll_dependents', ['employee_id' => 3, 'dependent_key' => str_repeat('a', 64),
            'status' => 'Confirmed'] + self::EMPLOYEE + self::CONFIRMED);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testInsuranceChangesAndExceptionalPeriodsRequireConfirmation(): void
    {
        $this->configure();
        $this->db->update('insurance_salaries', ['date_effective' => '2026-12-15'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
        $conditions = ['basis_date' => '2026-12-16', 'maternity' => true] + self::CONDITIONS;
        $this->db->update('payroll_period_confirmations', ['conditions_json' => json_encode($conditions)], ['id' => 1]);
        self::assertSame('ok', $this->preview()['status']);
        $conditions['reason'] = '';
        $this->db->update('payroll_period_confirmations', ['conditions_json' => json_encode($conditions)], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
        $conditions['reason'] = 'Đã xác nhận miễn đóng trong kỳ';
        $conditions['insurance']['SI'] = false;
        $this->db->update('payroll_period_confirmations', ['conditions_json' => json_encode($conditions)], ['id' => 1]);
        self::assertSame('50', array_column($this->preview()['steps'], 'result', 'code')['EmployeeInsuranceTotal']);
        $this->db->update('payroll_policies', ['status' => 'Draft'], ['id' => 2]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testContractStatusAndRepeatedPaymentMonthAreChecked(): void
    {
        $this->configure();
        $this->db->update('contracts', ['status' => 'VALID'], ['id' => 5]);
        self::assertSame('error', $this->preview()['status']);
        $rules = ['contract_statuses' => ['VALID']] + self::TAX;
        $this->db->update('payroll_policies', ['rules_json' => json_encode($rules)], ['id' => 3]);
        self::assertSame('ok', $this->preview()['status']);
        $this->db->insert('payroll_period_confirmations', self::CONFIRMED + [
            'employee_id' => 2, 'payroll_month' => '2027-01-01', 'payment_date' => '2027-01-25',
            'conditions_json' => json_encode(self::CONDITIONS), 'deduction_refs_json' => '[]',
        ]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testInvalidDeductionsAndGraphAreBlocked(): void
    {
        $this->configure();
        foreach (['G - D - EmployeeInsuranceTotal', 'G - D - EmployerInsuranceTotal', 'G + D'] as $expression) {
            $this->db->update('payroll_formulas', ['formula' => $expression], ['id' => 5]);
            self::assertSame('error', $this->preview()['status']);
        }
        $this->db->update('payroll_formulas', ['formula' => 'G - D'], ['id' => 5]);
        $this->db->update('payroll_formulas', ['formula' => 'F + EX + F'], ['id' => 3]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('payroll_formulas', ['formula' => 'F + EX'], ['id' => 3]);
        $this->db->update('payroll_period_confirmations', ['deduction_refs_json' => '[1,1]'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('payroll_period_confirmations', ['deduction_refs_json' => '[1]'], ['id' => 1]);
        $this->db->update('employee_unusual_allowances', ['amount' => '-1'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('employee_unusual_allowances', ['amount' => '100'], ['id' => 1]);
        $this->db->update('payroll_employee_profiles', ['withholding_method' => null], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testOtherGroupsAndDraftPoliciesKeepPhase05Behavior(): void
    {
        $this->db->insert('payroll_policies', $this->policy('SI', self::INSURANCE));
        self::assertSame('15000007', $this->preview()['steps'][0]['result']);
        $this->db->update('payroll_policies', ['status' => 'Approved', 'payroll_group_id' => 2], ['id' => 1]);
        self::assertSame('15000007', $this->preview()['steps'][0]['result']);
        $this->db->update('payroll_formulas', ['formula' => 'EmployeeInsuranceTotal'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testEmployeeScreensAreScopedAndHideRegistrationKeys(): void
    {
        $records = [
            'payroll_employee_profiles' => self::EMPLOYEE + [
                'contract_id' => 5, 'social_insured' => 1, 'health_insured' => 1, 'unemployment_insured' => 0,
                'insurance_scope' => 'TEST', 'tax_scope' => 'TEST', 'residency' => 'Resident',
                'withholding_method' => 'Progressive',
            ],
            'payroll_dependents' => self::EMPLOYEE + ['dependent_key' => str_repeat('a', 64)],
            'payroll_period_confirmations' => [
                'employee_id' => 2, 'payroll_month' => '2026-12-01', 'payment_date' => '2027-01-05',
                'conditions_json' => json_encode(self::CONDITIONS), 'deduction_refs_json' => '[]',
            ],
        ];
        foreach ($records as $module => $input) {
            $url = '/' . str_replace('_', '-', $module);
            $this->get($url);
            $this->assertResponseCode(403);
            foreach (['view', 'create', 'edit', 'confirm', 'delete'] as $action) {
                $code = "$module.$action";
                $id = $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => $module])->lastInsertId();
                $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
            }
            $this->get($url);
            $this->assertResponseOk();
            $this->get("$url/get-options");
            $this->assertResponseOk();
            $this->get("$url/employee-lookup");
            self::assertSame(['E1', 'E2'], array_column($this->body()['data'], 'code'));
            $this->post("$url/add", ['employee_id' => 3] + $input);
            $this->assertResponseCode(403);
            $this->post("$url/add", $input + ['confirmed_by' => 42]);
            $this->assertResponseOk();
            $this->get("$url/get-list?date_from=2026-12-01&date_to=2026-12-31");
            $this->assertResponseOk();
            self::assertSame(1, $this->body()['total']);
            self::assertArrayNotHasKey('dependent_key', $this->body()['data'][0]);
            self::assertArrayNotHasKey('conditions_json', $this->body()['data'][0]);
            $this->get("$url/view/1");
            $this->assertResponseOk();
            $row = $this->body()['data'];
            self::assertNull($row['confirmed_by']);
            $this->post("$url/confirm/1", ['version' => $row['version']]);
            $this->assertResponseOk();
            $this->delete("$url/delete/1");
            $this->assertResponseCode(409);
            $this->db->update('employees', ['org_structure_id' => 3], ['id' => 2]);
            $this->get("$url/view/1");
            $this->assertResponseCode(404);
            $this->db->update('employees', ['org_structure_id' => 2], ['id' => 2]);
        }
    }

    public function testDeductionTypesAreAssignedOnce(): void
    {
        $this->configure();
        $kinds = ['A' => 'advance', 'B' => 'recovery', 'C' => 'other', 'D' => 'pre_tax', 'E' => 'employer'];
        foreach (['B', 'C', 'D', 'E'] as $index => $code) {
            $this->db->insert('unusual_allowances', ['code' => $code, 'unusual_allowance_name' => $code]);
            $this->db->insert('employee_unusual_allowances', [
                'employee_id' => 2, 'unusual_allowance_id' => $index + 2, 'amount' => '10', 'amount_currency_id' => 1,
                'date_start' => '2026-12-05', 'date_end' => '2026-12-05',
            ]);
        }
        $this->db->update('payroll_policies', ['rules_json' => json_encode(['deductions' => $kinds] + self::TAX)], ['id' => 3]);
        $this->db->update('payroll_period_confirmations', ['deduction_refs_json' => '[1,2,3,4,5]'], ['id' => 1]);
        $row = $this->preview();
        self::assertSame([], $row['errors']);
        $values = array_column($row['steps'], 'result', 'code');
        self::assertSame('30', $values['OtherDeductions']);
        self::assertSame('10', $values['OtherTaxDeductions']);
        self::assertSame('98', $values['PersonalIncomeTax']);
        self::assertSame('672', $values['N']);
    }

    public function testConfirmationAndScope(): void
    {
        $url = self::URL;
        $payload = $this->policy('SI', self::INSURANCE);
        $this->post("$url/add", $payload);
        $this->assertResponseCode(403);
        $this->grant('view', 'create', 'edit');
        $this->get($url);
        $this->assertResponseOk();
        $this->post("$url/add", $payload + ['status' => 'Approved', 'approved_by' => 42]);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        $record = $this->body()['data'];
        self::assertSame('Draft', $record['status']);
        $this->post("$url/confirm/1", ['version' => $record['version']]);
        $this->assertResponseCode(403);
        $this->grant('confirm');
        $this->post("$url/confirm/1", ['version' => str_repeat('0', 64)]);
        $this->assertResponseCode(409);
        $this->post("$url/confirm/1", ['version' => $record['version']]);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        self::assertSame('Approved', $this->body()['data']['status']);
        $this->post("$url/add", $payload);
        $this->assertResponseCode(409);
        $this->put("$url/edit/1", ['scope_code' => 'CHANGE']);
        $this->assertResponseCode(409);
        $this->post("$url/confirm/1", ['version' => $record['version'], 'date_expiry' => '2026-12-31']);
        $this->assertResponseOk();
        $this->get("$url/view/1");
        self::assertSame('2026-12-31', $this->body()['data']['date_expiry']);
        $this->post("$url/add", ['date_effective' => '2027-01-01'] + $payload);
        $this->assertResponseOk();
        $this->get("$url/view/2");
        self::assertSame('Draft', $this->body()['data']['status']);
    }
}
