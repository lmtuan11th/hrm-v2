<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Exception\ApiProblemException;
use App\Service\Payroll\PayrollBonusService;
use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollResultService;
use App\Service\Payroll\PayrollWorkflowService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\PayrollContextFixtureTrait;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class PayrollPhase08Test extends TestCase
{
    use IntegrationTestTrait;
    use PayrollContextFixtureTrait {
        setUp as private sourceSetup;
    }

    private const PERMISSION = 'payrolls';
    private const FILTER = ['payroll_month' => self::MONTH];
    private PayrollWorkflowService $workflow;
    private PayrollCalculationService $calculation;
    private PayrollResultService $results;

    protected function setUp(): void
    {
        $this->sourceSetup();
        $root = dirname(__DIR__, 3);
        $ddl = file_get_contents($root . '/data/payroll_detail_snapshot_optional.sql');
        foreach (explode(',', substr($ddl, strpos($ddl, 'ADD COLUMN'))) as $column) {
            $this->db->execute('ALTER TABLE payroll_detail_items ' . trim($column));
        }
        $ddl = file_get_contents($root . '/data/payroll_phase08_proposal.sql');
        $ddl = preg_replace('/,\s*KEY .*?\) ENGINE=.*/s', ')', $ddl);
        $this->db->execute(str_replace(['BIGINT UNSIGNED NOT NULL AUTO_INCREMENT', ' INT UNSIGNED NOT NULL'],
            ['INTEGER NOT NULL', ' INT NOT NULL'], $ddl));
        $this->db->update('payroll_formulas', ['is_save_payroll' => 1], ['id' => 1]);
        $this->workflow = new PayrollWorkflowService($this->tables, 42, false);
        $this->calculation = new PayrollCalculationService($this->tables, 42);
        $this->results = new PayrollResultService($this->tables, 42, false);
    }

    private function calculate(bool $again = false): array
    {
        $preview = $this->calculation->preview(self::FILTER + ['employee_ids' => [2]])['data'][0];

        return $this->calculation->save(self::MONTH, [2 => $preview['token']], $again);
    }

    private function transition(string $action, string $reason = ''): array
    {
        $preview = $this->workflow->preview($action, self::FILTER, [1]);
        self::assertSame(1, $preview['eligible'], json_encode($preview, JSON_UNESCAPED_UNICODE));

        return $this->workflow->apply($action, self::FILTER, [1 => $preview['data'][0]['token']], $reason);
    }

    public function testPhase09ReportsVerifySavedResultWithoutRecalculation(): void
    {
        $this->calculate();
        $this->transition('approve');
        $this->transition('lock');
        $this->db->update('payroll_formulas', ['formula' => '1/0'], ['id' => 1]);
        $service = new \App\Service\Report\PayrollReportService($this->tables, 42, false);
        $filters = ['from' => self::MONTH, 'to' => self::MONTH];
        $data = $service->report('detail', $filters);
        self::assertSame(1, $data['total']);
        self::assertSame('Đã khóa', $data['rows'][0]['status']);
        $this->db->update('payroll_detail_items', ['formula_name_snapshot' => 'Giả lập'], ['slot_no' => 1]);
        $this->expectException(\App\Exception\ApiProblemException::class);
        $this->expectExceptionMessage('Bảng lương không khớp lịch sử thao tác');
        $service->report('detail', $filters);
    }

    public function testUncalculatedAndMissingEvidenceCannotBeApproved(): void
    {
        $page = $this->results->page(self::FILTER + ['payroll_status' => 'new'], 1);
        self::assertSame(2, $page['total']);
        self::assertNull($page['data'][0]['id']);
        self::assertSame(0, $this->results->page(self::FILTER, 1)['total']);
        $preview = $this->calculation->preview(self::FILTER + ['employee_ids' => [2]])['data'][0];
        self::assertArrayNotHasKey('source_hash', $preview);
        self::assertArrayNotHasKey('projection', $preview);
        $this->calculate();
        $this->db->execute('DELETE FROM payroll_action_logs');
        self::assertSame('unverified', $this->results->detail(self::MONTH, 1)['sync']);
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER)['eligible']);
        $this->calculate(true);
        $this->db->execute('DROP TABLE payroll_action_logs');
        $this->expectException(ApiProblemException::class);
        $this->expectExceptionCode(409);
        (new PayrollWorkflowService($this->tables, 42, false))->preview('approve', self::FILTER);
    }

    public function testWorkflowPermissionsAndScope(): void
    {
        $this->calculate();
        $url = '/payrolls';
        $preview = ['filters' => self::FILTER, 'action' => 'approve', 'payroll_ids' => [1]];
        $this->grant('view', 'calculate', 'preview');
        $this->post("$url/workflow-preview", $preview);
        $this->assertResponseCode(403);
        $this->post("$url/approve", []);
        $this->assertResponseCode(403);
        $this->get("$url/audit/1?payroll_month=2026-12");
        $this->assertResponseCode(403);
        $this->grant('approve', 'lock', 'revoke_approval', 'audit_view');
        $this->get($url);
        $this->assertResponseOk();
        $this->assertResponseContains('data-workflow="approve"');
        $this->assertResponseNotContains('data-workflow="unlock"');
        $this->post("$url/workflow-preview", $preview);
        $this->assertResponseOk();
        $token = $this->body()['data'][0]['token'];
        $payload = ['filters' => self::FILTER, 'tokens' => [1 => $token]];
        $this->post("$url/approve", $payload + ['status' => 'Locked']);
        $this->assertResponseCode(422);
        $this->post("$url/approve", $payload);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['success_count']);
        $this->post("$url/revoke-approval", $payload);
        $this->assertResponseCode(422);
        $this->post("$url/lock", $payload);
        self::assertSame(1, $this->body()['error_count']);
        $this->post("$url/workflow-preview", ['action' => 'lock'] + $preview);
        $this->assertResponseOk();
        $payload['tokens'][1] = $this->body()['data'][0]['token'];
        $this->post("$url/lock", $payload);
        self::assertSame(1, $this->body()['success_count']);
        $this->post("$url/unlock", $payload);
        $this->assertResponseCode(403);
        $this->grant('unlock');
        $this->post("$url/unlock", $payload + ['reason' => '   ']);
        $this->assertResponseCode(422);
        $this->get("$url/audit/1?payroll_month=2026-12");
        $this->assertResponseOk();
        self::assertSame(['Lock', 'Approve', 'Calculate'], array_column($this->body()['data'], 'action_type'));
        $this->get("$url/audit/1?payroll_month=2026-11");
        $this->assertResponseCode(404);
        $this->db->update('work_histories', ['org_structure_id' => 3], ['id' => 2]);
        $this->get("$url/audit/1?payroll_month=2026-12");
        $this->assertResponseCode(404);
        $this->post("$url/workflow-preview", ['action' => 'unlock'] + $preview);
        self::assertSame(0, $this->body()['eligible']);
        $this->delete("$url/delete/1");
        $this->assertResponseCode(404);
    }

    public function testMixedSelectionAndFilterScope(): void
    {
        $this->calculate();
        $this->db->insert('payrolls', [
            'employee_id' => 1, 'work_history_id' => 1, 'payroll_month' => '2026-12-01', 'status' => 'Paid',
        ]);
        $this->db->insert('payrolls', [
            'employee_id' => 3, 'work_history_id' => 3, 'payroll_month' => '2026-12-01', 'status' => 'Draft',
        ]);
        $scope = self::FILTER + ['org_structure_id' => 1, 'payroll_group_id' => 1];
        $preview = $this->workflow->preview('approve', $scope);
        self::assertSame(2, $preview['total']);
        self::assertSame(1, $preview['eligible']);
        $tokens = array_column($preview['data'], 'token', 'id');
        $tokens[3] = $tokens[1];
        $result = $this->workflow->apply('approve', $scope, $tokens, '');
        self::assertSame([3, 1, 1, 1], [
            $result['total'], $result['success_count'], $result['skipped_count'], $result['error_count'],
        ]);
        self::assertSame(['Approved', 'Paid', 'Draft'], array_column(
            $this->db->execute('SELECT status FROM payrolls ORDER BY id')->fetchAll('assoc'),
            'status',
        ));
        self::assertSame(1, $this->results->page(self::FILTER + ['payroll_status' => 'Approved'], 1)['total']);
        self::assertSame(0, $this->results->page(self::FILTER + ['payroll_status' => 'new'], 1)['total']);
        self::assertSame(0, $this->workflow->preview('lock', self::FILTER + ['org_structure_id' => 3])['total']);
    }

    public function testStateMachineAndHistory(): void
    {
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER, [1])['eligible']);
        self::assertSame(1, $this->calculate()['success_count']);
        self::assertSame(0, $this->workflow->preview('lock', self::FILTER)['eligible']);
        $steps = $this->results->detail(self::MONTH, 1)['steps'];
        self::assertSame(1, $this->transition('approve')['success_count']);
        self::assertSame(1, $this->calculate(true)['error_count']);
        self::assertSame(1, $this->transition('lock')['success_count']);
        self::assertSame(1, $this->calculate(true)['error_count']);
        self::assertSame(1, $this->calculate()['error_count']);
        self::assertSame(0, $this->workflow->preview('revokeApproval', self::FILTER)['eligible']);
        $this->db->update('attendances', ['paid_work_day' => 6], ['id' => 9]);
        $detail = $this->results->detail(self::MONTH, 1);
        self::assertSame('frozen', $detail['sync']);
        self::assertSame($steps, $detail['steps']);
        self::assertSame(1, $this->transition('unlock', 'Đối soát công')['success_count']);
        self::assertSame('Approved', $this->results->detail(self::MONTH, 1)['status']);
        self::assertSame(0, $this->workflow->preview('lock', self::FILTER)['eligible']);
        self::assertSame(1, $this->transition('revokeApproval', 'Bổ sung công')['success_count']);
        self::assertSame($steps, $this->results->detail(self::MONTH, 1)['steps']);
        self::assertSame(1, $this->calculate(true)['success_count']);
        $events = $this->results->audit(self::MONTH, 1);
        self::assertSame(['Recalculate', 'RevokeApproval', 'Unlock', 'Lock', 'Approve', 'Calculate'],
            array_column($events, 'action_type'));
        self::assertSame('Bổ sung công', $events[1]['reason']);
        self::assertSame(42, $events[2]['created_by']);
        self::assertArrayNotHasKey('result_hash', $events[0]);
        self::assertSame(1, (int)$this->db->execute('SELECT COUNT(*) FROM payrolls')->fetchColumn(0));
    }

    public function testStaleSourcesAndInvalidSnapshots(): void
    {
        $this->calculate();
        $token = $this->workflow->preview('approve', self::FILTER)['data'][0]['token'];
        $this->db->update('basic_salaries', ['basic_salary' => '20000000'], ['id' => 1]);
        self::assertSame(1, $this->workflow->apply('approve', self::FILTER, [1 => $token], '')['error_count']);
        self::assertSame(1, $this->results->page(self::FILTER + ['payroll_status' => 'stale'], 1)['total']);
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER)['eligible']);
        $this->calculate(true);
        $this->db->update('payroll_detail_items', ['inputs_snapshot' => null], ['id' => 1]);
        self::assertSame('invalid', $this->results->detail(self::MONTH, 1)['sync']);
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER)['eligible']);
        $this->calculate(true);
        $this->db->update('payrolls', ['value1' => '100'], ['id' => 1]);
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER)['eligible']);
        $this->calculate(true);
        $this->transition('approve');
        $this->db->update('payroll_formulas', ['formula' => 'F + 1'], ['id' => 1]);
        self::assertSame('stale', $this->results->detail(self::MONTH, 1)['sync']);
        self::assertSame(0, $this->workflow->preview('lock', self::FILTER)['eligible']);
    }

    public function testDuplicateHistoryAndLegacyResultsAreProtected(): void
    {
        $this->calculate();
        $this->transition('approve');
        $this->transition('lock');
        $this->db->insert('payrolls', [
            'employee_id' => 2, 'work_history_id' => 3, 'payroll_month' => '2026-12-15', 'status' => 'Draft',
        ]);
        self::assertSame(1, $this->calculate()['error_count']);
        self::assertSame(1, $this->calculate(true)['error_count']);
        self::assertSame(0, $this->workflow->preview('unlock', self::FILTER, [1])['eligible']);
        self::assertSame('Locked', $this->results->detail(self::MONTH, 1)['status']);
        $this->db->update('payrolls', ['is_deleted' => 1], ['id' => 2]);
        $this->db->update('payrolls', ['status' => null], ['id' => 1]);
        self::assertSame(0, $this->workflow->preview('approve', self::FILTER)['eligible']);
        self::assertSame(1, $this->calculate(true)['error_count']);
        $this->db->update('payrolls', ['status' => 'Paid'], ['id' => 1]);
        self::assertSame(0, $this->workflow->preview('unlock', self::FILTER)['eligible']);
        self::assertSame(1, $this->calculate()['error_count']);
    }

    public function testProtectedBonusAndIndependentAward(): void
    {
        AttendanceFixture::createSchema($this->db, ['payroll_bonuses'], dirname(__DIR__, 3) . '/docs/payroll/HRM_V2_Payroll_Business.sql');
        $this->tables->setConfig('PayrollBonuses', ['connection' => $this->db]);
        $this->db->insert('payroll_formulas', [
            'code' => 'KPI', 'formula_type' => 'Number', 'formula' => 'KPIMonthFinalResult * 100',
            'order_no' => 20, 'payroll_group_id' => 1, 'is_bonus' => 1, 'is_save_payroll' => 1,
        ]);
        $bonus = new PayrollBonusService($this->tables, 42, false);
        $data = ['payroll_month' => self::MONTH, 'mode' => 'Monthly', 'currency_id' => 1, 'kpi' => '1.5'];
        $token = $bonus->preview(2, $data)['token'];
        $this->calculate();
        $this->transition('approve');
        $this->transition('lock');
        $before = $this->results->detail(self::MONTH, 1);
        try {
            $bonus->save(2, $data, $token);
            self::fail('Expected a protected receiving period.');
        } catch (ApiProblemException $error) {
            self::assertSame(409, $error->getCode());
        }
        $data['mode'] = 'Separate';
        $bonus->save(2, $data, $bonus->preview(2, $data)['token']);
        self::assertSame('Separate', $this->db->execute('SELECT status FROM payroll_bonuses')->fetchColumn(0));
        self::assertSame($before, $this->results->detail(self::MONTH, 1));
    }

    public function testAuditAndStatusFailuresRollBackRecalculationAndApproval(): void
    {
        $this->calculate();
        $before = $this->results->detail(self::MONTH, 1);
        $this->db->execute("CREATE TRIGGER fail_recalc BEFORE INSERT ON payroll_action_logs
            WHEN NEW.action_type = 'Recalculate' BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        self::assertSame(1, $this->calculate(true)['error_count']);
        $this->db->execute("CREATE TRIGGER fail_status BEFORE UPDATE ON payrolls
            WHEN NEW.status = 'Approved' BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        self::assertSame(1, $this->transition('approve')['error_count']);
        self::assertSame($before, $this->results->detail(self::MONTH, 1));
        self::assertCount(1, $this->results->audit(self::MONTH, 1));
    }

    public function testRollbackAndOldPreview(): void
    {
        $this->db->execute("CREATE TRIGGER fail_audit BEFORE INSERT ON payroll_action_logs
            WHEN NEW.action_type IN ('Calculate', 'Lock') BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        self::assertSame(1, $this->calculate()['error_count']);
        self::assertSame(0, $this->results->page(self::FILTER, 1)['total']);
        $this->db->execute('DROP TRIGGER fail_audit');
        $this->calculate();
        $preview = $this->calculation->preview(self::FILTER + ['employee_ids' => [2]])['data'][0];
        $this->transition('approve');
        $this->db->execute("CREATE TRIGGER fail_lock BEFORE INSERT ON payroll_action_logs
            WHEN NEW.action_type = 'Lock' BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        self::assertSame(1, $this->transition('lock')['error_count']);
        self::assertSame('Approved', $this->results->detail(self::MONTH, 1)['status']);
        self::assertCount(2, $this->results->audit(self::MONTH, 1));
        $this->transition('revokeApproval', 'Điều chỉnh');
        self::assertSame(1, $this->calculation->save(self::MONTH, [2 => $preview['token']], true)['error_count']);
    }
}
