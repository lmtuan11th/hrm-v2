<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollCalculationService;
use App\Service\Report\PayrollReportService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PayrollPhase09Test extends TestCase
{
    use IntegrationTestTrait;
    use PayrollContextFixtureTrait {
        setUp as private sourceSetup;
    }

    private const PERMISSION = 'payroll_reports';
    private const FILTER = ['from' => '2026-11', 'to' => '2026-12'];
    private const URL = '/reports/payroll-';
    private const QUERY = '?from=2026-11&to=2026-12';
    private PayrollReportService $reports;

    protected function setUp(): void
    {
        $this->sourceSetup();
        $root = dirname(__DIR__, 3);
        AttendanceFixture::createSchema($this->db, ['payslip_visibilities', 'payroll_bonuses'],
            $root . '/docs/payroll/HRM_V2_Payroll_Business.sql');
        $ddl = file_get_contents($root . '/data/payroll_detail_snapshot_optional.sql');
        foreach (explode(',', substr($ddl, strpos($ddl, 'ADD COLUMN'))) as $column) {
            $this->db->execute('ALTER TABLE payroll_detail_items ' . trim($column));
        }
        $this->reports = new PayrollReportService($this->tables, 42, false);
    }

    private function save(int $id, int $employee, string $month, array $values, int $currency = 1): void
    {
        $header = [
            'id' => $id, 'employee_id' => $employee, 'work_history_id' => $employee,
            'status' => 'Locked', 'payroll_month' => $month . '-01',
        ];
        $slot = 0;
        foreach ($values as $code => $value) {
            $slot++;
            $header["element$slot"] = $code;
            $header["value$slot"] = $value;
        }
        $this->db->insert('payrolls', $header);
        $this->db->insert('payroll_details', ['id' => $id, 'payroll_id' => $id]);
        $slot = 0;
        foreach ($values as $code => $value) {
            $slot++;
            $meta = ['formula_id' => $slot, 'statistic_type' => 'SUM', 'currency_id' => $currency,
                'unit' => $code === 'RATE' ? 'tỷ lệ' : 'tiền'];
            $this->db->insert('payroll_detail_items', [
                'payroll_detail_id' => $id, 'slot_no' => $slot, 'element' => $code, 'value' => $value,
                'formula_name_snapshot' => 'Tên ' . $code, 'formula_type_snapshot' => $code === 'NOTE' ? 'Text' : 'Number',
                'formula_snapshot' => $code === 'BASE' ? 'BasicSalaryNew' : $code,
                'order_no_snapshot' => $slot, 'inputs_snapshot' => json_encode(['__report' => $meta]),
            ]);
        }
    }

    public function testHistoricalResultsAndScopedTotals(): void
    {
        $this->save(1, 2, '2026-11', ['F' => '100.1234', 'RATE' => '1', 'BASE' => '1000', 'NOTE' => 'A']);
        $this->save(2, 2, self::MONTH, ['F' => '0', 'RATE' => '2', 'BASE' => '2000', 'NOTE' => null]);
        $this->save(3, 1, self::MONTH, ['G' => '200'], 2);
        $this->save(4, 3, self::MONTH, ['F' => '500']);
        $this->db->update('work_histories', ['payroll_group_id' => 2], ['id' => 1]);
        $this->db->update('payroll_formulas', ['formula' => '9999', 'formula_name' => 'Mới'], ['id' => 1]);
        $this->db->update('basic_salaries', ['basic_salary' => '12000000'], ['id' => 1]);
        $summary = $this->reports->report('summary', self::FILTER);
        self::assertSame(2, $summary['total']);
        self::assertSame(1, $summary['rows'][0]['employees']);
        self::assertSame(2, $summary['rows'][0]['payroll_count']);
        self::assertSame('100.1234', $summary['rows'][0]['v_F']);
        self::assertSame('200', $summary['rows'][1]['v_G']);
        self::assertArrayNotHasKey('v_RATE', $summary['columns']);
        self::assertArrayNotHasKey('v_BASE', $summary['columns']);
        self::assertArrayNotHasKey('v_NOTE', $summary['columns']);
        self::assertCount(2, $summary['totals']);
        $detail = $this->reports->report('detail', self::FILTER + ['sort' => 'v_F']);
        self::assertSame(3, $detail['total']);
        self::assertSame('0', $detail['rows'][0]['v_F']);
        self::assertNull($detail['rows'][0]['v_NOTE']);
        self::assertSame('Tên F (F)', $detail['columns']['v_F']['label']);
        self::assertSame(1, $this->reports->report('summary', self::FILTER + ['group' => 'group', 'payroll_group_id' => 2])['total']);
        self::assertSame(0, $this->reports->report('detail', self::FILTER + ['employee_id' => 3])['total']);
    }

    public function testMultipleAssignmentsAndIncompleteAmounts(): void
    {
        $this->save(1, 2, '2026-11', ['F' => '4', 'YTD' => '14', 'G' => '0']);
        $this->save(2, 2, self::MONTH, ['F' => '6', 'YTD' => '20', 'G' => null]);
        $this->db->update('work_histories', ['date_expiry' => '2026-11-30'], ['id' => 2]);
        $this->db->insert('work_histories', [
            'id' => 4, 'employee_id' => 2, 'org_structure_id' => 1, 'date_effective' => '2026-12-01',
            'payroll_group_id' => 2, 'payroll_table_id' => 2,
        ]);
        $this->db->update('payrolls', ['work_history_id' => 4], ['id' => 2]);
        $summary = $this->reports->report('summary', self::FILTER + ['group' => 'employee']);
        self::assertSame(1, $summary['total']);
        self::assertSame(1, $summary['totals'][0]['employees']);
        self::assertSame(2, $summary['rows'][0]['payroll_count']);
        self::assertSame('10', $summary['rows'][0]['v_F']);
        self::assertArrayNotHasKey('v_YTD', $summary['columns']);
        self::assertArrayNotHasKey('v_G', $summary['totals'][0]);
        $summary = $this->reports->report('summary', self::FILTER + ['group' => 'group']);
        self::assertSame(2, $summary['total']);
        self::assertSame('0', $summary['rows'][0]['v_G']);
        self::assertArrayNotHasKey('v_G', $summary['rows'][1]);
        $detail = $this->reports->report('detail', self::FILTER + ['org_structure_id' => 1, 'exact_unit' => 1]);
        self::assertSame(1, $detail['total']);
        self::assertSame('2026-12', $detail['rows'][0]['month']);
    }

    public function testReportPermissionsAndLegacySnapshot(): void
    {
        $this->save(1, 2, self::MONTH, ['F' => '50']);
        $this->save(2, 1, self::MONTH, ['F' => '20']);
        $this->db->update('payrolls', ['status' => 'Approved'], ['id' => 2]);
        $this->db->update('payroll_detail_items', ['inputs_snapshot' => null], ['payroll_detail_id' => 1]);
        $url = self::URL . 'summary';
        $this->get($url);
        $this->assertResponseCode(403);
        $this->grant('summary_view');
        $this->get($url);
        $this->assertResponseOk();
        $this->get($url . '/data' . self::QUERY);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['total']);
        $this->get(self::URL . 'detail/data' . self::QUERY);
        $this->assertResponseCode(403);
        foreach (['&group=employee', '&employee_id=2'] as $filter) {
            $this->get($url . '/data' . self::QUERY . $filter);
            $this->assertResponseCode(403);
        }
        $this->get($url . '/employees' . self::QUERY);
        $this->assertResponseCode(403);
        $this->get($url . '/data' . self::QUERY . '&status=Approved');
        $this->assertResponseCode(403);
        $this->grant('detail_view', 'unlocked_view');
        $this->get(self::URL . 'detail/data' . self::QUERY);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame('F', $data['columns']['v_F']['label']);
        self::assertSame('50', $data['rows'][0]['v_F']);
        self::assertNotEmpty($data['warnings']);
        $this->get($url . '/data' . self::QUERY . '&status=Approved');
        self::assertSame(1, $this->body()['data']['total']);
        $this->get($url . '/data?from=2025-01&to=2026-12');
        $this->assertResponseCode(422);
    }

    public function testPerformanceReceiptsAndSeparateBonuses(): void
    {
        $this->save(1, 2, self::MONTH, ['F' => '125', 'G' => '125']);
        $inputs = [
            'ProductBonus' => '125', 'ProductSalary' => '50', 'ProductQuantity' => '2.5',
            '__product' => ['bonus:1' => ['origin' => '2026-11-01'], 'group:1' => [
                'origin' => '2026-12-01', 'weight' => '7', 'rate' => '1.5', 'kpi' => '1',
            ]],
        ];
        $this->db->update('payroll_detail_items', ['inputs_snapshot' => json_encode($inputs)], ['payroll_detail_id' => 1]);
        $this->db->insert('payroll_bonuses', [
            'employee_id' => 2, 'work_history_id' => 2, 'year' => 2026, 'month' => 12, 'payroll_month' => '2026-12-01',
            'status' => 'Separate', 'description' => 'HRM_V2_07D:fixture', 'value1' => '300',
            'element2' => 'CurrencyId', 'value2' => '1',
        ]);
        $report = $this->reports->report('performance', self::FILTER + ['mode' => 'Transfer']);
        self::assertSame(1, $report['total']);
        self::assertSame('125', $report['rows'][0]['ProductBonus']);
        self::assertSame('7', $report['rows'][0]['weight']);
        self::assertSame('2026-12', $report['rows'][0]['transfer']);
        self::assertArrayNotHasKey('separate', $report['rows'][0]);
        $report = $this->reports->report('performance', self::FILTER + ['mode' => 'Separate']);
        self::assertSame('300', $report['rows'][0]['separate']);
        self::assertArrayNotHasKey('ProductBonus', $report['rows'][0]);
        $this->grant('performance_view');
        $this->get(self::URL . 'performance/data' . self::QUERY);
        $this->assertResponseOk();
        $this->get(self::URL . 'tax/data' . self::QUERY);
        $this->assertResponseCode(403);
        $this->get(self::URL . 'insurance/data' . self::QUERY);
        $this->assertResponseCode(403);
    }

    public function testExcelFullRangeAndLiteralValues(): void
    {
        $this->grant('detail_view');
        $url = self::URL . 'detail/export' . self::QUERY;
        $this->get($url);
        $this->assertResponseCode(403);
        $this->grant('export');
        $this->db->update('employees', ['code' => '000102'], ['id' => 2]);
        $this->save(1, 2, self::MONTH, ['F' => '1234567890123456.1234', 'NOTE' => '=1+1']);
        $this->save(2, 3, self::MONTH, ['F' => '9']);
        foreach (range(3, 53) as $id) {
            $this->save($id, 2, self::MONTH, ['F' => '1.25', 'NOTE' => 'N']);
        }
        $this->get($url . '&page=2&employee_id=2');
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Disposition', 'BaoCaoChiTietLuong_2026_11_2026_12.xlsx');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'payroll-test-');
        try {
            file_put_contents($file, $bytes);
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
            $sheet = $book->getActiveSheet();
            self::assertSame(57, $sheet->getHighestRow());
            self::assertSame('000102', $sheet->getCell('B5')->getValue());
            self::assertSame('s', $sheet->getCell('B5')->getDataType());
            self::assertSame('1234567890123456.1234', $sheet->getCell('J5')->getValue());
            self::assertSame('s', $sheet->getCell('J5')->getDataType());
            self::assertSame('=1+1', $sheet->getCell('K5')->getValue());
            self::assertSame('s', $sheet->getCell('K5')->getDataType());
            self::assertSame('1234567890123519.8734', $sheet->getCell('J57')->getValue());
            self::assertSame('B5', $sheet->getFreezePane());
            self::assertSame('A4:K56', $sheet->getAutoFilter()->getRange());
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    private function grantSlip(string ...$actions): void
    {
        foreach ($actions as $action) {
            $id = $this->db->insert('permissions', [
                'code' => "payslips.$action", 'name' => $action, 'module' => 'payslips',
            ])->lastInsertId();
            $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
        }
    }

    public function testPayslipVisibilityAndPrintPermissions(): void
    {
        $this->save(1, 2, self::MONTH, ['F' => '120', 'HIDDEN' => '9876543', 'G' => '0']);
        $this->save(2, 3, self::MONTH, ['F' => '90']);
        $this->db->update('payroll_formulas', [
            'formula' => 'F', 'payslip_is_visible' => 1, 'payslip_order_no' => 3, 'payslip_tab_index' => 1,
        ], ['id' => 1]);
        foreach (['HIDDEN', 'G'] as $code) {
            $this->db->insert('payroll_formulas', [
                'code' => $code, 'formula' => $code, 'formula_type' => 'Number', 'payroll_group_id' => 1,
                'payslip_is_visible' => 1, 'payslip_order_no' => 1, 'payslip_tab_index' => 1, 'payslip_is_bold' => 1,
            ]);
        }
        foreach ([1 => '1', 2 => '0', 3 => 'true'] as $id => $flag) {
            $this->db->insert('payslip_visibilities', [
                'payroll_table_id' => 1, 'formula_id' => $id, 'payslip_is_visible' => $flag,
            ]);
        }
        $url = self::URL . 'payslips';
        $query = '?from=2026-12';
        $this->get("$url/slip/1$query");
        $this->assertResponseCode(403);
        $this->grantSlip('view');
        $this->get($url);
        $this->assertResponseOk();
        $this->get("$url/data$query");
        $this->assertResponseOk();
        $this->assertResponseNotContains('9876543');
        $this->assertResponseNotContains('120');
        $this->get("$url/slip/1$query");
        $this->assertResponseOk();
        $slip = $this->body()['data'];
        self::assertSame(['0', '120'], array_column($slip['groups'][1], 'value'));
        self::assertTrue($slip['groups'][1][0]['bold']);
        self::assertFalse($slip['published']);
        $this->assertResponseNotContains('9876543');
        $this->assertResponseNotContains('HIDDEN');
        $this->get("$url/slip/2$query");
        $this->assertResponseCode(404);
        $this->get("$url/print/1$query");
        $this->assertResponseCode(403);
        $this->grantSlip('print');
        foreach (['', '&download=1'] as $download) {
            $this->get("$url/print/1$query$download");
            $this->assertResponseOk();
            $this->assertResponseContains('Tên F');
            $this->assertResponseNotContains('9876543');
            $this->assertResponseNotContains('HIDDEN');
        }
        $this->db->update('payrolls', ['status' => 'Draft'], ['id' => 1]);
        $this->get("$url/slip/1$query&status=Draft");
        $this->assertResponseCode(403);
        $this->grantSlip('preview');
        $this->get("$url/slip/1$query&status=Draft");
        self::assertTrue($this->body()['data']['preview']);
        $this->get("$url/print/1$query&status=Draft");
        $this->assertResponseCode(404);
        $this->db->update('payslip_visibilities', ['payslip_is_visible' => 'unknown'], ['formula_id' => 1]);
        $this->db->update('payroll_formulas', ['payslip_is_visible' => 0], ['id' => 3]);
        $this->get("$url/slip/1$query&status=Draft");
        $this->assertResponseCode(409);
    }

    public function testPayslipGroupMatchingAndScope(): void
    {
        $this->save(1, 1, self::MONTH, ['F' => '15', 'G' => '100']);
        $this->save(2, 2, self::MONTH, ['F' => '17', 'G' => '200']);
        $this->db->update('work_histories', ['payroll_group_id' => 2, 'payroll_table_id' => 2], ['id' => 2]);
        $this->db->update('payroll_formulas', ['formula' => 'F', 'payslip_is_visible' => 1], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'G', 'formula' => 'G', 'formula_type' => 'Number', 'payroll_group_id' => 2,
            'payslip_is_visible' => 1, 'payslip_tab_index' => 2,
        ]);
        $this->grantSlip('view', 'print');
        $url = self::URL . 'payslips/slip/';
        $this->get($url . '1?from=2026-12');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Tên G');
        $this->get($url . '2?from=2026-12');
        $this->assertResponseOk();
        self::assertSame('200', $this->body()['data']['groups'][2][0]['value']);
        $this->assertResponseNotContains('Tên F');
        $this->get($url . '2?from=2026-11');
        $this->assertResponseCode(404);
        $this->get(self::URL . 'payslips/export?from=2026-12');
        $this->assertResponseCode(404);
    }

    public function testReadOnlyReportFromCalculatedSnapshots(): void
    {
        $this->db->update('payroll_formulas', [
            'formula' => 'PaidWorkDay', 'statistic_type' => 'SUM', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        $service = new PayrollCalculationService($this->tables, 42);
        $row = $service->preview(['payroll_month' => self::MONTH, 'employee_ids' => [2]])['data'][0];
        $service->save(self::MONTH, [2 => $row['token']], false);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        $this->db->update('attendances', ['paid_work_day' => 12], ['id' => 9]);
        $this->db->update('payroll_formulas', ['formula' => '1/0'], ['id' => 1]);
        $this->db->execute("CREATE TRIGGER read_only BEFORE UPDATE ON payrolls BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $report = $this->reports->report('detail', self::FILTER);
        self::assertSame('7', $report['rows'][0]['v_F']);
        self::assertSame('công', $report['columns']['v_F']['unit']);
        self::assertSame('7', $report['totals'][0]['v_F']);
        $this->db->update('payroll_formulas', ['payslip_is_visible' => 1], ['id' => 1]);
        $this->grantSlip('view');
        $this->get(self::URL . 'payslips/slip/1?from=2026-12');
        $this->assertResponseCode(409);
        $this->db->update('payroll_formulas', ['formula' => 'PaidWorkDay'], ['id' => 1]);
        $this->get(self::URL . 'payslips/slip/1?from=2026-12');
        $this->assertResponseOk();
        self::assertSame('7', array_values($this->body()['data']['groups'])[0][0]['value']);
    }
}
