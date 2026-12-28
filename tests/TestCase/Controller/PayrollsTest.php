<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollResultService;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PayrollsTest extends TestCase
{
    use IntegrationTestTrait;
    use PayrollContextFixtureTrait;

    private const PERMISSION = 'payrolls';
    private const URL = '/payrolls';

    private function service(): PayrollCalculationService
    {
        return new PayrollCalculationService($this->tables, 42);
    }

    private function preview(int $id = 2): array
    {
        return $this->service()->preview(['payroll_month' => self::MONTH, 'employee_ids' => [$id]])['data'][0];
    }

    private function countRows(string $table): int
    {
        return (int)$this->db->execute("SELECT COUNT(*) FROM $table WHERE is_deleted = 0")->fetchColumn(0);
    }

    public function testPreviewSaveReadAndRecalculate(): void
    {
        $this->db->update('payroll_formulas', [
            'formula' => 'BasicSalaryNew * PaidWorkDay / StdWorkDay', 'is_save_payroll' => 1,
        ], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'G', 'formula_type' => 'Number', 'formula' => 'IF(PaidWorkDay > 0, F + 1, 0)',
            'order_no' => 20, 'is_all_payroll_group' => 1, 'is_save_payroll' => 1,
        ]);
        $this->formula('0');
        $this->db->update('payroll_formulas', ['code' => 'ZERO', 'order_no' => 30], ['id' => 3]);
        $row = $this->preview();
        self::assertSame([], $row['errors']);
        self::assertSame(['F' => '3888888.8889', 'G' => '3888889.8889'], $row['totals']);
        self::assertSame('7', $row['steps'][0]['inputs']['PaidWorkDay']);
        foreach (['payrolls', 'payroll_details', 'payroll_detail_items'] as $table) {
            self::assertSame(0, $this->countRows($table));
        }
        $tokens = [2 => $row['token']];
        $save = $this->service()->save(self::MONTH, $tokens, false);
        self::assertSame(1, $save['success_count'], json_encode($save));
        self::assertSame(1, $this->service()->save(self::MONTH, $tokens, false)['error_count']);
        $results = new PayrollResultService($this->tables, 42, false);
        $list = $results->page(['payroll_month' => self::MONTH], 1);
        self::assertSame($row['totals'], $list['data'][0]['values']);
        $detail = $results->detail(self::MONTH, 1);
        self::assertFalse($detail['snapshot']);
        self::assertSame(['3888888.8889', '3888889.8889', '0'], array_column($detail['steps'], 'result'));
        $this->db->update('payroll_formulas', ['is_deleted' => 1], ['id IN' => [2, 3]]);
        $this->db->update('payroll_formulas', ['formula' => '10'], ['id' => 1]);
        self::assertSame($detail, $results->detail(self::MONTH, 1));
        $draft = $this->preview();
        self::assertSame('recalculate', $draft['action']);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $draft['token']], true)['success_count']);
        self::assertSame(1, $this->countRows('payrolls'));
        self::assertSame(1, $this->countRows('payroll_detail_items'));
        self::assertSame(['F' => '10'], $results->page(['payroll_month' => self::MONTH], 1)['data'][0]['values']);
        self::assertSame(1, $this->service()->save(self::MONTH, [2 => $draft['token']], true)['error_count']);
        $this->db->update('payrolls', ['status' => 'Locked'], ['id' => 1]);
        self::assertSame('error', $this->preview()['status']);
    }

    public function testNoChangesWhenPreviewIsStaleOrDetailFails(): void
    {
        $token = $this->preview()['token'];
        $this->db->update('attendances', ['paid_work_day' => 6], ['id' => 9]);
        $save = $this->service()->save(self::MONTH, [2 => $token], false);
        self::assertSame(1, $save['error_count']);
        self::assertSame(0, $this->countRows('payrolls'));
        $this->db->execute("CREATE TRIGGER fail_detail BEFORE INSERT ON payroll_detail_items
            BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $save = $this->service()->save(self::MONTH, [2 => $this->preview()['token']], false);
        self::assertSame(1, $save['error_count']);
        foreach (['payrolls', 'payroll_details', 'payroll_detail_items'] as $table) {
            self::assertSame(0, $this->countRows($table));
        }
    }

    public function testPermissionsAndScope(): void
    {
        $month = '?payroll_month=' . self::MONTH;
        $this->get(self::URL . '/get-list' . $month);
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get(self::URL);
        $this->assertResponseOk();
        $this->assertResponseNotContains('data-calculate');
        $this->get(self::URL . '/detail/1' . $month);
        $this->assertResponseCode(403);
        $data = ['payroll_month' => self::MONTH, 'employee_ids' => [2, 3]];
        $this->post(self::URL . '/preview', $data);
        $this->assertResponseCode(403);
        $this->grant('preview');
        $this->post(self::URL . '/preview', $data);
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->body()['data'], 'employee_id'));
        $payload = ['payroll_month' => self::MONTH, 'tokens' => [2 => $this->body()['data'][0]['token']]];
        $this->post(self::URL . '/calculate', $payload);
        $this->assertResponseCode(403);
        $this->grant('calculate', 'detail');
        $this->post(self::URL . '/calculate', $payload + ['value' => 1]);
        $this->assertResponseCode(422);
        $this->post(self::URL . '/calculate', $payload);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['success_count']);
        $this->post(self::URL . '/recalculate', $payload);
        $this->assertResponseCode(403);
        $this->get(self::URL . '/detail/1' . $month);
        $this->assertResponseOk();
        $this->db->update('work_histories', ['org_structure_id' => 3], ['id' => 2]);
        $this->get(self::URL . '/detail/1' . $month);
        $this->assertResponseCode(404);
        $this->get(self::URL . '/get-list' . $month);
        self::assertSame(0, $this->body()['total']);
    }

    public function testConfigurationAndScopeAreCheckedAgainOnSave(): void
    {
        $service = $this->service();
        $filters = ['payroll_month' => self::MONTH, 'employee_ids' => [2]];
        $old = $service->preview($filters)['data'][0]['token'];
        $this->db->update('payroll_formulas', ['formula' => 'PaidWorkDay + 1'], ['id' => 1]);
        self::assertSame(1, $service->save(self::MONTH, [2 => $old], false)['error_count']);
        $current = $service->preview($filters)['data'][0]['token'];
        $this->db->update('employees', ['org_structure_id' => 3], ['id' => 1]);
        self::assertSame(1, $service->save(self::MONTH, [2 => $current], false)['error_count']);
        self::assertSame(0, $this->countRows('payrolls'));
        $this->db->update('employees', ['org_structure_id' => 1], ['id' => 1]);
        $this->db->update('payroll_formulas', ['formula' => 'PaidWorkDay'], ['id' => 1]);
        $this->db->insert('payrolls', [
            'employee_id' => 2, 'payroll_month' => '2026-12-15', 'work_history_id' => 2, 'status' => 'Draft',
        ]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->insert('payrolls', [
            'employee_id' => 2, 'payroll_month' => '2026-12-01', 'work_history_id' => 2, 'status' => 'Paid',
        ]);
        self::assertStringContainsString('nhiều bảng lương', $this->preview()['errors'][0]);
        $results = new PayrollResultService($this->tables, 42, false);
        $page = $results->page(['payroll_month' => self::MONTH, 'payroll_status' => 'Paid'], 1);
        self::assertSame(['Draft', 'Paid'], $page['statuses']);
        self::assertSame(1, $page['total']);
        self::assertFalse($page['data'][0]['recalculable']);
    }

    public function testMonthlyInputsIncludeAllowancesAndExcludeBonusFormulas(): void
    {
        $this->db->insert('employee_usual_allowances', [
            'employee_id' => 2, 'usual_allowance_id' => 1, 'amount' => '500000', 'amount_currency_id' => 1,
            'date_start' => '2026-10-01',
        ]);
        $this->db->insert('employee_unusual_allowances', [
            'employee_id' => 2, 'unusual_allowance_id' => 1, 'amount' => '700000', 'amount_currency_id' => 1,
            'date_start' => '2026-12-10', 'date_end' => '2026-12-10',
        ]);
        $this->db->update('payroll_formulas', [
            'formula' => 'UsualAllowance_A + UnusualAllowance_A + PaidWorkDay',
        ], ['id' => 1]);
        $this->db->insert('payroll_formulas', [
            'code' => 'BONUS', 'formula_type' => 'Number', 'formula' => '1 / 0', 'order_no' => 20,
            'is_all_payroll_group' => 1, 'is_bonus' => 1,
        ]);
        $row = $this->preview();
        self::assertSame(['1200007'], array_column($row['steps'], 'result'));
        self::assertSame('skipped', $this->preview(1)['status']);
        $this->db->update('attendances', ['paid_work_day' => 0], ['id' => 9]);
        self::assertSame('1200000', $this->preview()['steps'][0]['result']);
        $this->db->update('attendances', ['paid_work_day' => null], ['id' => 9]);
        self::assertSame('error', $this->preview()['status']);
        $this->db->update('attendances', ['paid_work_day' => 7], ['id' => 9]);
        $this->db->update('employee_usual_allowances', ['is_deleted' => 1], ['id' => 1]);
        self::assertStringContainsString('F (UsualAllowance_A)', $this->preview()['errors'][0]);
    }

    public function testInvalidConfigurationsAndPriorPeriodBlockTheEntireEmployee(): void
    {
        foreach (['UnknownVariable', 'IF(', 'F + 1', '1 / 0', '9999999999999999 + 1', 'TRUE'] as $expression) {
            $this->db->update('payroll_formulas', ['formula' => $expression], ['id' => 1]);
            $row = $this->preview();
            self::assertSame('error', $row['status'], $expression);
            self::assertNull($row['token']);
            self::assertStringContainsString('F', $row['errors'][0]);
        }
        $this->db->update('payroll_formulas', ['formula' => '1', 'is_save_payroll' => 1], ['id' => 1]);
        $this->formula('2');
        self::assertStringContainsString('Trùng mã', $this->preview()['errors'][0]);
        $this->db->update('payroll_formulas', [
            'code' => 'OLD', 'formula' => '[F]', 'order_no' => 20, 'month_get_back' => 1, 'is_get_back' => 1,
        ], ['id' => 2]);
        self::assertStringContainsString('previous:1:F', $this->preview()['errors'][0]);
        self::assertSame(0, $this->countRows('payrolls'));
    }

    public function testEmploymentAndChangesInPeriod(): void
    {
        $this->db->update('employees', ['date_employment' => '2026-12-01', 'date_quit' => '2026-12-31'], ['id' => 2]);
        $this->db->update('payroll_formulas', ['formula' => 'IsFirstMonth + IsTerminal'], ['id' => 1]);
        self::assertSame('2', $this->preview()['steps'][0]['result']);
        $this->db->insert('basic_salaries', ['date_effective' => '2026-12-15', 'basic_salary' => 16000000] + self::SALARY);
        $this->db->update('payroll_formulas', ['formula' => 'BasicSalaryNew * PaidWorkDay / StdWorkDay'], ['id' => 1]);
        self::assertStringContainsString('giữa kỳ', $this->preview()['errors'][0]);
        $this->db->update('work_histories', ['date_expiry' => '2026-12-14'], ['id' => 2]);
        $this->db->insert('work_histories', [
            'employee_id' => 2, 'date_effective' => '2026-12-15', 'org_structure_id' => 1,
            'payroll_group_id' => 2, 'payroll_table_id' => 2,
        ]);
        $row = $this->preview();
        self::assertSame('error', $row['status']);
        self::assertStringContainsString('Thay đổi nhóm lương', implode(' ', $row['warnings']));
        self::assertNull($row['token']);
    }

    public function testDifferentGroupsAndFailureIsolation(): void
    {
        $this->db->update('work_histories', ['payroll_group_id' => 2], ['id' => 1]);
        $this->db->insert('attendances', [
            'id' => 10, 'employee_id' => 1, 'work_history_id' => 1, 'attendance_month' => '2026-12-01',
            'std_work_day' => 27, 'real_work_day' => 1, 'paid_work_day' => 1,
        ]);
        $this->db->insert('attendance_items', ['attendance_id' => 10, 'attendance_date' => '2026-12-02']);
        $this->db->insert('payroll_formulas', [
            'code' => 'G', 'formula_type' => 'Number', 'formula' => 'PaidWorkDay', 'order_no' => 1,
            'payroll_group_id' => 2, 'is_all_payroll_group' => 0, 'is_save_payroll' => 1,
        ]);
        $this->db->update('payroll_formulas', ['is_save_payroll' => 1], ['id' => 1]);
        $preview = $this->service()->preview(['payroll_month' => self::MONTH]);
        self::assertSame(2, $preview['success_count']);
        $tokens = array_column($preview['data'], 'token', 'employee_id');
        $this->db->execute("CREATE TRIGGER fail_detail BEFORE INSERT ON payroll_detail_items
            WHEN NEW.element = 'F' BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $save = $this->service()->save(self::MONTH, $tokens, false);
        self::assertSame(1, $save['error_count']);
        self::assertSame(1, $save['success_count']);
        self::assertSame(1, $this->countRows('payrolls'));
        self::assertSame(1, $this->countRows('payroll_detail_items'));
        $this->db->execute('DROP TRIGGER fail_detail');
        $this->service()->save(self::MONTH, [2 => $tokens[2]], false);
        $results = new PayrollResultService($this->tables, 42, false);
        $list = $results->page(['payroll_month' => self::MONTH], 1);
        self::assertSame(['G', 'F'], array_column($list['columns'], 'code'));
        self::assertSame([['G' => '1'], ['F' => '15000007']], array_column($list['data'], 'values'));
    }

    public function testSplitAndReuseSlotsAcrossRecalculations(): void
    {
        foreach (range(2, 201) as $i) {
            $this->db->insert('payroll_formulas', [
                'code' => "N$i", 'formula_type' => 'Number', 'formula' => '0', 'order_no' => $i + 10,
                'is_all_payroll_group' => 1, 'is_save_payroll' => $i <= 31,
            ]);
        }
        $this->db->update('payroll_formulas', ['is_save_payroll' => 1], ['id' => 1]);
        self::assertStringContainsString('30', $this->preview()['errors'][0]);
        $this->db->update('payroll_formulas', ['is_save_payroll' => 0], ['id' => 31]);
        $this->db->execute('CREATE UNIQUE INDEX fixture_slots ON payroll_detail_items(payroll_detail_id, slot_no)');
        foreach ([201, 1, 201] as $iteration => $size) {
            $this->db->update('payroll_formulas', ['is_deleted' => (int)($size === 1)], ['id >' => 1]);
            $row = $this->preview();
            $saved = $this->service()->save(self::MONTH, [2 => $row['token']], $iteration > 0);
            self::assertSame(1, $saved['success_count'], json_encode($saved));
            self::assertSame($size, $this->countRows('payroll_detail_items'));
            self::assertSame($size === 1 ? 1 : 2, $this->countRows('payroll_details'));
            self::assertSame(1, $this->countRows('payrolls'));
        }
        $results = new PayrollResultService($this->tables, 42, false);
        $steps = $results->detail(self::MONTH, 1)['steps'];
        self::assertSame(200, $steps[199]['slot_no']);
        self::assertSame(1, $steps[200]['slot_no']);
        self::assertSame('N201', $steps[200]['code']);
    }

    public function testOptionalSnapshotsAndRecalculationRollback(): void
    {
        $ddl = file_get_contents(dirname(__DIR__, 3) . '/data/payroll_detail_snapshot_optional.sql');
        foreach (explode(',', substr($ddl, strpos($ddl, 'ADD COLUMN'))) as $column) {
            $this->db->execute('ALTER TABLE payroll_detail_items ' . trim($column));
        }

        $this->service()->save(self::MONTH, [2 => $this->preview()['token']], false);
        $results = new PayrollResultService($this->tables, 42, false);
        $first = $results->detail(self::MONTH, 1);
        self::assertTrue($first['snapshot']);
        self::assertSame('7', $first['steps'][0]['inputs']['PaidWorkDay']);
        $this->db->update('payroll_formulas', ['formula' => '10'], ['id' => 1]);
        $this->db->execute("CREATE TRIGGER fail_update BEFORE UPDATE ON payroll_detail_items
            BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $save = $this->service()->save(self::MONTH, [2 => $this->preview()['token']], true);
        self::assertSame(1, $save['error_count']);
        self::assertSame($first, $results->detail(self::MONTH, 1));
    }

    public function testBoundedPreviewAndQueryCount(): void
    {
        $service = $this->service();
        $filters = ['payroll_month' => self::MONTH];
        $service->preview($filters);
        $this->db->queries = 0;
        $service->preview($filters);
        $small = $this->db->queries;
        foreach (range(4, 53) as $id) {
            $this->db->insert('employees', [
                'id' => $id, 'code' => "E$id", 'employee_name' => "Mẫu $id", 'org_structure_id' => 1,
            ]);
            $this->db->insert('work_histories', [
                'employee_id' => $id, 'date_effective' => '2026-01-01', 'org_structure_id' => 1,
                'payroll_group_id' => 1, 'payroll_table_id' => 1,
            ]);
        }
        $this->db->queries = 0;
        $page = $service->preview($filters);
        self::assertSame(52, $page['total']);
        self::assertCount(50, $page['data']);
        self::assertSame($small, $this->db->queries);
        self::assertCount(2, $service->preview($filters, 2)['data']);
    }
}
