<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\LeaveBudgetAnalysisService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use DateTimeImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class LeaveBudgetsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private TableLocator $tables;
    private const BASE = '/leave-budgets';
    private const PERIOD = '?year=2026&month=3';
    private const SELECTION = [
        'year' => 2026, 'month' => 3, 'scope' => 'selected', 'employee_ids' => [1],
        'org_structure_ids' => [],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = AttendanceFixture::environment(extraAliases: [
            'Positions', 'JobTitles',
        ]);
        $this->tables = $tables;
        foreach (['LeaveBudgets', 'LeaveBudgetDetails'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        AttendanceFixture::createSchema(
            $this->db,
            ['leave_budgets', 'leave_budget_details'],
            ROOT . '/data/leave_budgets.sql',
        );
        AttendanceFixture::calendars($this->db);
        Configure::write('HRM.leaveBudgetWriteEnabled', false);
        $this->db->update('att_grade_types', [
            'annual_leave_on_year' => 12, 'annual_leave_formula' => '[Budget] / 12 * MonthNumber',
        ], ['id' => 1]);
        $this->db->update('leave_types', ['leave_type' => 'AnnualLeave'], ['id IN' => [4, 6]]);
        WorkdayFixture::employee($this->db, 1, ['code' => '00001', 'employee_name' => '=1+1']);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $action): void
    {
        $code = 'leave_budgets.' . $action;
        $id = (int)$this->db->execute('SELECT COUNT(*) FROM permissions')->fetchColumn(0) + 1;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'leave_budgets']);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(string $url): array
    {
        $this->get($url);
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    private function workbook(string $url): Spreadsheet
    {
        $this->get($url);
        $this->assertResponseOk();
        $this->assertHeaderContains('Content-Type', 'spreadsheetml');
        $this->assertHeaderContains('Cache-Control', 'no-store');
        ob_start();
        try {
            $this->_response->getBody()->getContents();
        } finally {
            $bytes = ob_get_clean();
        }
        $file = tempnam(sys_get_temp_dir(), 'leave-budget-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    protected function tearDown(): void
    {
        Configure::write('HRM.leaveBudgetWriteEnabled', false);
        parent::tearDown();
    }

    /** Post the same selection used by the modal. */
    private function analyse(bool $preview, array $selection = self::SELECTION): array
    {
        $this->post(self::BASE . '/analyse', $selection + ['preview' => $preview]);
        $this->assertResponseOk((string)$this->_response->getBody());

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    private function carry(array $fields, ?string $version = null): void
    {
        $row = $this->data(self::BASE . '/get-list' . self::PERIOD)['rows'][0];
        $this->put(self::BASE . '/edit', $fields + [
            'year' => 2026, 'month' => 3, 'employee_id' => 1, 'version' => $version ?? $row['version'],
        ]);
    }

    public function testAnalysisPermissionsAndWriteFlag(): void
    {
        foreach (['get-list', 'get-options', 'employees', 'view', 'export'] as $action) {
            $this->get(self::BASE . '/' . $action . self::PERIOD);
            $this->assertResponseCode(403);
        }
        $this->grant('analyse');
        $this->post(self::BASE . '/analyse', self::SELECTION + ['preview' => true]);
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get(self::BASE);
        $this->assertResponseOk();
        $this->assertResponseContains('lbOpenAnalysis');
        $this->assertResponseNotContains('id="lbSaveAnalysis"');
        self::assertNotEmpty($this->data(self::BASE . '/get-options')['orgs']);
        self::assertCount(1, $this->data(self::BASE . '/employees?keyword=00001'));
        $r = $this->analyse(true);
        self::assertSame(1, $r['calculated']);
        self::assertEquals(12, $r['details'][0]['months'][11]['budget']);
        self::assertEquals(0, $this->db->execute('SELECT COUNT(*) FROM leave_budgets')->fetchColumn(0));
        $this->post(self::BASE . '/analyse', self::SELECTION + ['preview' => false]);
        $this->assertResponseCode(403);
        $this->grant('edit');
        $this->carry(['addin_last_year' => '3', 'expire_last_year' => '2026-03-31']);
        $this->assertResponseCode(403);
        $this->get(self::BASE . '/export' . self::PERIOD);
        $this->assertResponseCode(403);
    }

    public function testCarryBeforeFormulaAndIdempotentSavedSnapshots(): void
    {
        foreach (['view', 'analyse', 'edit', 'export'] as $grant) {
            $this->grant($grant);
        }
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        $this->db->update('att_grade_types', ['annual_leave_formula' => null], ['id' => 1]);
        $this->carry(['addin_last_year' => '3']);
        $this->assertResponseCode(422);
        $this->carry(['addin_last_year' => '3', 'expire_last_year' => '2026-03-15', 'description' => '=1+2']);
        $this->assertResponseOk((string)$this->_response->getBody());
        $row = $this->data(self::BASE . '/get-list' . self::PERIOD)['rows'][0];
        self::assertEquals(3, $row['carry']);
        self::assertNull($row['budget']);
        self::assertSame(1, $this->analyse(false)['skipped']);
        self::assertEquals(0, $this->db->execute('SELECT COUNT(*) FROM leave_budget_details')->fetchColumn(0));
        $this->db->update('att_grade_types', ['annual_leave_formula' => 'Budget / 12 * MonthNumber'], ['id' => 1]);
        foreach (['2026-01-05', '2026-03-15', '2026-03-16', '2026-04-01'] as $date) {
            WorkdayFixture::leave($this->db, 1, 'Full', "$date 00:00:00", "$date 00:00:00");
        }
        WorkdayFixture::leave($this->db, 1, 'Full', '2026-02-05 00:00:00', '2026-02-05 00:00:00', 4, 'Cancelled');
        $preview = $this->analyse(true);
        self::assertSame(1, $preview['calculated']);
        self::assertEquals(0, $this->db->execute('SELECT COUNT(*) FROM leave_budget_details')->fetchColumn(0));
        $saved = $this->analyse(false);
        self::assertSame(1, $saved['calculated']);
        self::assertSame($preview['details'][0]['months'], $saved['details'][0]['months']);
        $firstIds = $this->db->execute('SELECT id FROM leave_budget_details ORDER BY month')->fetchAll('assoc');
        self::assertCount(12, $firstIds);
        $this->analyse(false);
        self::assertSame($firstIds, $this->db->execute('SELECT id FROM leave_budget_details ORDER BY month')->fetchAll('assoc'));
        $detail = $this->data(self::BASE . '/view' . self::PERIOD . '&employee_id=1');
        self::assertEquals(3, $detail['row']['budget']);
        self::assertEquals(2, $detail['row']['used_last_year']);
        self::assertEquals(1, $detail['row']['expired_last_year']);
        self::assertEquals(2, $detail['row']['remain']);
        self::assertEquals(2, $detail['months'][3]['remain']);
        self::assertEquals(4, $detail['months'][3]['used']);
        self::assertSame('=1+2', $detail['row']['description']);
        $book = $this->workbook(self::BASE . '/export' . self::PERIOD);
        self::assertSame(['Số dư phép năm', 'Chi tiết 12 tháng'], $book->getSheetNames());
        self::assertSame('00001', $book->getSheet(0)->getCell('A6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $book->getSheet(0)->getCell('B6')->getDataType());
        self::assertEquals(2, $book->getSheet(0)->getCell('L6')->getValue());
        $book->disconnectWorksheets();
        $version = $detail['row']['version'];
        $this->carry(['addin_last_year' => '0', 'expire_last_year' => null]);
        $this->assertResponseOk();
        $row = $this->data(self::BASE . '/get-list' . self::PERIOD)['rows'][0];
        self::assertEquals(0, $row['carry']);
        self::assertSame('Cần phân tích lại', $row['state']);
        $this->carry(['addin_last_year' => '1'], $version);
        $this->assertResponseCode(409);
        $this->analyse(false);
        $row = $this->data(self::BASE . '/get-list' . self::PERIOD)['rows'][0];
        self::assertEquals(0, $row['remain']);
        self::assertSame('Đã phân tích', $row['state']);
    }

    public function testScopeHistorySkippedEmployeesAndRollback(): void
    {
        foreach (['view', 'analyse', 'edit'] as $grant) {
            $this->grant($grant);
        }
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        WorkdayFixture::employee($this->db, 2, ['date_quit' => '2026-08-01 00:00:00'], grade: null, org: 12);
        WorkdayFixture::employee($this->db, 3, ['is_deleted' => 1]);
        $this->db->update('work_histories', ['date_expiry' => '2026-02-28 00:00:00'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2026-03-01 00:00:00',
        ]);
        $this->post(self::BASE . '/resolve-scope', [
            'year' => 2026, 'month' => 3, 'scope' => 'organization', 'org_structure_ids' => [12], 'employee_ids' => [],
        ]);
        $this->assertResponseOk();
        $selection = json_decode((string)$this->_response->getBody(), true)['data'];
        self::assertCount(2, $selection);
        $this->get(self::BASE . '/view' . self::PERIOD . '&employee_id=1&org_structure_ids[]=11');
        $this->assertResponseCode(404);
        $this->post(self::BASE . '/analyse', array_replace(self::SELECTION, ['employee_ids' => [3]]));
        $this->assertResponseCode(422);
        $r = $this->analyse(false, array_replace(self::SELECTION, ['employee_ids' => [1, 2]]));
        self::assertSame(1, $r['calculated']);
        self::assertSame(1, $r['skipped']);
        $before = $this->db->execute('SELECT * FROM leave_budget_details ORDER BY id')->fetchAll('assoc');
        $this->db->update('att_grade_types', ['annual_leave_formula' => 'IF(Budget, 1, 0)'], ['id' => 1]);
        self::assertSame(1, $this->analyse(false)['skipped']);
        self::assertSame($before, $this->db->execute('SELECT * FROM leave_budget_details ORDER BY id')->fetchAll('assoc'));
        $this->db->update('att_grade_types', ['annual_leave_formula' => 'Budget'], ['id' => 1]);
        // Force a database failure after the first monthly write and verify full rollback.
        $this->db->execute("CREATE TRIGGER reject_budget BEFORE UPDATE ON leave_budget_details
            WHEN NEW.month = '2026-02-01' BEGIN SELECT RAISE(ABORT, 'test'); END");
        self::assertSame(1, $this->analyse(false)['skipped']);
        self::assertSame($before, $this->db->execute('SELECT * FROM leave_budget_details ORDER BY id')->fetchAll('assoc'));
    }

    public function testRestoreSoftDeletedRowsAndRecalculateAfterCancelledLeave(): void
    {
        foreach (['view', 'analyse', 'edit'] as $permission) {
            $this->grant($permission);
        }
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        WorkdayFixture::leave($this->db, 1, 'Full', '2026-03-02 00:00:00', '2026-03-02 00:00:00');
        $this->db->insert('attendances', [
            'id' => 1, 'employee_id' => 1, 'attendance_month' => '2026-03-01 00:00:00',
            'anl_day_available' => 4, 'anl_day_addin' => 1, 'anl_day_using' => 2, 'anl_day_remain' => 3,
        ]);
        AttendanceFixture::workday($this->db, 1, '2026-03-02');
        $before = $this->db->execute('SELECT * FROM attendances')->fetchAll('assoc');
        $workdays = $this->db->execute('SELECT * FROM workdays')->fetchAll('assoc');
        self::assertSame(1, $this->analyse(false)['calculated']);
        $masterId = $this->db->execute('SELECT id FROM leave_budgets')->fetchColumn(0);
        $ids = $this->db->execute('SELECT id FROM leave_budget_details ORDER BY month')->fetchAll('assoc');
        $this->db->update('leave_budgets', ['is_deleted' => 1], ['id' => $masterId]);
        $this->db->update('leave_budget_details', ['is_deleted' => 1], ['leave_budget_id' => $masterId]);
        $this->db->update('leave_days', ['status' => 'Cancelled'], ['employee_id' => 1]);
        self::assertSame(1, $this->analyse(false)['calculated']);
        self::assertEquals($masterId, $this->db->execute('SELECT id FROM leave_budgets')->fetchColumn(0));
        self::assertSame($ids, $this->db->execute('SELECT id FROM leave_budget_details ORDER BY month')->fetchAll('assoc'));
        self::assertEquals(12, $this->db->execute('SELECT COUNT(*) FROM leave_budget_details WHERE is_deleted=0')->fetchColumn(0));
        self::assertEquals(0, $this->data(self::BASE . '/get-list' . self::PERIOD)['rows'][0]['used']);
        $this->db->execute('PRAGMA query_only=ON');
        self::assertSame(1, $this->analyse(true)['calculated']);
        self::assertSame($before, $this->db->execute('SELECT * FROM attendances')->fetchAll('assoc'));
        self::assertSame($workdays, $this->db->execute('SELECT * FROM workdays')->fetchAll('assoc'));
    }

    public function testAnnualTypesAndUnapprovedOrDeletedRowsAreDistinct(): void
    {
        $this->grant('view');
        $this->grant('analyse');
        foreach (
            [
            [4, 'Approved', 1],
            [6, 'Approved', 2],
            [5, 'Approved', 3],
            [4, 'Pending', 4],
            [4, 'Approved', 5],
            ] as [$type, $status, $day]
        ) {
            $date = '2026-02-0' . $day . ' 00:00:00';
            WorkdayFixture::leave($this->db, 1, 'Full', $date, $date, $type, $status);
        }
        $this->db->update('leave_days', ['is_deleted' => 1], ['date_start' => '2026-02-05 00:00:00']);
        $this->db->execute('PRAGMA query_only=ON');
        $r = $this->analyse(true);
        self::assertEquals(2, $r['details'][0]['months'][1]['used']);
    }

    public function testReadPaginationAndPreviewAcrossBatchBoundary(): void
    {
        $this->grant('view');
        $this->grant('analyse');
        $this->grant('export');
        for ($id = 2; $id <= 105; $id++) {
            WorkdayFixture::employee($this->db, $id, ['code' => sprintf('%05d', $id)]);
        }
        $this->db->execute('PRAGMA query_only=ON');
        $list = $this->data(self::BASE . '/get-list' . self::PERIOD . '&page=3');
        self::assertSame(105, $list['total']);
        self::assertCount(5, $list['rows']);
        self::assertSame('00101', $list['rows'][0]['employee_code']);
        $this->get(self::BASE . '/get-list' . self::PERIOD . '&format=grid&page=3');
        $this->assertResponseOk();
        $grid = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($list['total'], $grid['total']);
        self::assertSame($list['page_size'], $grid['page_size']);
        self::assertSame(3, $grid['page']);
        self::assertCount(5, $grid['data']);
        self::assertSame($list['rows'][0] + ['id' => $list['rows'][0]['employee_id']], $grid['data'][0]);
        $this->get(self::BASE . '/get-list' . self::PERIOD . '&format=grid&page=99');
        $this->assertResponseOk();
        $clamped = json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame($grid, $clamped);
        $all = ['year' => 2026, 'month' => 3, 'scope' => 'all', 'employee_ids' => [], 'org_structure_ids' => []];
        $r = $this->analyse(true, $all);
        self::assertSame(105, $r['requested']);
        self::assertSame(105, $r['calculated']);
        self::assertCount(105, $r['details']);
        self::assertEquals(12, $r['details'][104]['months'][11]['budget']);
        $book = $this->workbook(self::BASE . '/export' . self::PERIOD);
        self::assertSame('00001', $book->getSheet(0)->getCell('A6')->getValue());
        self::assertSame('00105', $book->getSheet(0)->getCell('A110')->getValue());
        self::assertSame('00105', $book->getSheet(1)->getCell('A1265')->getValue());
        $book->disconnectWorksheets();
    }

    public function testGradeCutoffUsesOneEffectiveGradeForTheYear(): void
    {
        $this->db->update('att_grade_types', [
            'annual_leave_on_year' => 18, 'annual_leave_formula' => 'Budget',
        ], ['id' => 2]);
        $this->db->insert('att_grades', [
            'employee_id' => 1, 'att_grade_type_id' => 2, 'date_effective' => '2026-08-01 00:00:00',
        ]);
        $this->db->execute('PRAGMA query_only=ON');
        $service = new LeaveBudgetAnalysisService($this->tables);
        $before = $service->analyse(2026, [1], 42, true, new DateTimeImmutable('2026-02-01'));
        self::assertEquals(12, $before['details'][0]['base_annual_entitlement']);
        self::assertEquals(1, $before['details'][0]['months'][0]['budget']);
        $after = $service->analyse(2026, [1], 42, true, new DateTimeImmutable('2026-09-01'));
        self::assertEquals(18, $after['details'][0]['base_annual_entitlement']);
        self::assertEquals(18, $after['details'][0]['months'][0]['budget']);
        $future = $service->analyse(2026, [1], 42, true, new DateTimeImmutable('2025-12-22'));
        self::assertSame('2026-12-31 23:59:59', $future['grade_cutoff']);
        self::assertEquals(18, $future['details'][0]['base_annual_entitlement']);
    }

    public function testAccruedBudgetReanalysisReplacesMonthlySnapshotsWithoutChangingKeys(): void
    {
        foreach (['view', 'analyse', 'export'] as $permission) {
            $this->grant($permission);
        }
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        $this->db->update('employees', [
            'date_employment' => '2026-10-01 00:00:00',
            'date_end_probation' => '2026-12-01 00:00:00',
        ], ['id' => 1]);
        $this->db->update('work_histories', ['date_effective' => '2026-10-01 00:00:00'], ['employee_id' => 1]);
        $this->db->update('att_grades', ['date_effective' => '2026-12-01 00:00:00'], ['employee_id' => 1]);
        WorkdayFixture::leave($this->db, 1, 'Full', '2026-12-07 00:00:00', '2026-12-07 00:00:00');
        $service = new LeaveBudgetAnalysisService($this->tables);
        $asOf = new DateTimeImmutable('2026-12-23');

        $beforeGrade = $service->analyse(2026, [1], 42, true, new DateTimeImmutable('2026-11-30'));
        self::assertSame(1, $beforeGrade['skipped']);
        self::assertSame('Thiếu phương thức tính công hợp lệ.', $beforeGrade['details'][0]['message']);

        $old = $service->analyse(2026, [1], 42, false, $asOf);
        self::assertSame(1, $old['calculated']);
        self::assertEquals(3, $old['details'][0]['base_annual_entitlement']);
        self::assertEquals(0.25, $old['details'][0]['months'][0]['budget']);
        $masterId = $this->db->execute('SELECT id FROM leave_budgets')->fetchColumn(0);
        $oldRows = $this->db->execute('SELECT * FROM leave_budget_details ORDER BY month')->fetchAll('assoc');
        self::assertCount(12, $oldRows);

        // This is an explicit configuration change on the isolated fixture, not an automatic migration.
        $this->db->update('att_grade_types', ['annual_leave_formula' => '[AccruedBudget]'], ['id' => 1]);
        $this->db->execute('PRAGMA query_only=ON');
        try {
            $preview = $service->analyse(2026, [1], 42, true, $asOf);
            self::assertSame(1, $preview['calculated']);
            self::assertSame($oldRows, $this->db->execute('SELECT * FROM leave_budget_details ORDER BY month')->fetchAll('assoc'));
        } finally {
            $this->db->execute('PRAGMA query_only=OFF');
        }
        $expected = [0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 2, 3];
        self::assertEquals($expected, array_column($preview['details'][0]['months'], 'budget'));
        self::assertEquals(2, $preview['details'][0]['months'][11]['remain']);

        $saved = $service->analyse(2026, [1], 42, false, $asOf);
        self::assertSame(1, $saved['calculated']);
        self::assertSame($preview['details'][0]['months'], $saved['details'][0]['months']);
        self::assertSame(1, $service->analyse(2026, [1], 42, false, $asOf)['calculated']);
        self::assertEquals($masterId, $this->db->execute('SELECT id FROM leave_budgets')->fetchColumn(0));
        self::assertEquals(1, $this->db->execute('SELECT COUNT(*) FROM leave_budgets')->fetchColumn(0));
        $newRows = $this->db->execute('SELECT * FROM leave_budget_details ORDER BY month')->fetchAll('assoc');
        self::assertSame(array_column($oldRows, 'id'), array_column($newRows, 'id'));
        self::assertEquals($expected, array_column($newRows, 'budget'));

        $period = '?year=2026&month=12&employee_id=1';
        $detail = $this->data(self::BASE . '/view' . $period);
        self::assertEquals($expected, array_column($detail['months'], 'budget'));
        self::assertEquals(3, $detail['row']['budget']);
        self::assertEquals(1, $detail['row']['used']);
        self::assertEquals(2, $detail['row']['remain']);
        $book = $this->workbook(self::BASE . '/export' . $period);
        self::assertEquals(3, $book->getSheet(0)->getCell('D6')->getValue());
        self::assertEquals(2, $book->getSheet(0)->getCell('L6')->getValue());
        self::assertEquals(0, $book->getSheet(1)->getCell('E6')->getValue());
        self::assertEquals(1, $book->getSheet(1)->getCell('E15')->getValue());
        self::assertEquals(3, $book->getSheet(1)->getCell('E17')->getValue());
        self::assertEquals(2, $book->getSheet(1)->getCell('L17')->getValue());
        $book->disconnectWorksheets();
    }

    public function testApiValidationCsrfAuthenticationAndAuditAllowlist(): void
    {
        foreach (['view', 'analyse', 'edit'] as $permission) {
            $this->grant($permission);
        }
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        $this->get(self::BASE . '/analyse');
        $this->assertResponseCode(405);
        $this->get(self::BASE . '/get-list?year=2026&month=13');
        $this->assertResponseCode(422);
        $this->get(self::BASE . '/get-list' . self::PERIOD . '&org_structure_ids[]=99999');
        $this->assertResponseCode(422);
        $this->post(self::BASE . '/analyse', array_replace(self::SELECTION, ['employee_ids' => []]));
        $this->assertResponseCode(422);
        $this->carry(['addin_last_year' => '0.12345']);
        $this->assertResponseCode(422);
        $this->carry(['budget' => 999]);
        $this->assertResponseCode(400);
        $this->post(self::BASE . '/analyse', self::SELECTION + ['preview' => false, '_csrfToken' => 'bad']);
        $this->assertResponseCode(403);
        self::assertEquals(0, $this->db->execute('SELECT COUNT(*) FROM leave_budgets')->fetchColumn(0));
        $this->carry(['addin_last_year' => '0', 'created_by' => 999, 'modified_by' => 999, 'budget' => 999]);
        $this->assertResponseOk();
        $header = $this->db->execute('SELECT * FROM leave_budgets')->fetch('assoc');
        self::assertEquals(42, $header['created_by']);
        self::assertEquals(42, $header['modified_by']);
        self::assertNull($header['budget']);
        $this->session(['Auth' => null]);
        $this->get(self::BASE . '/get-list' . self::PERIOD);
        $this->assertResponseCode(401);
    }

    public function testGridPreservesNullZeroAndModalPermissions(): void
    {
        $url = self::BASE . '/get-list' . self::PERIOD . '&format=grid';
        $this->get($url);
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get(self::BASE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="gridLeaveBudgets"');
        $this->assertResponseContains('id="gridLeaveBudgetMonths"');
        $this->assertResponseContains('data-control="jqx-date" data-field="expire_last_year"');
        $this->assertResponseNotContains('id="lbOpenAnalysis"');
        $this->assertResponseNotContains('Lưu phép tồn</');
        $this->db->insert('leave_budgets', [
            'id' => 1, 'employee_id' => 1, 'year_budget' => 2026, 'leave_type' => 'AnnualLeave',
            'month_start' => '2026-01-01', 'month_end' => '2026-12-01', 'addin_last_year' => 0,
        ]);
        $this->db->insert('leave_budget_details', [
            'leave_budget_id' => 1, 'month' => '2026-03-01', 'budget' => 0, 'remain' => -0.125,
        ]);
        $row = $this->data($url)[0];
        self::assertEquals(0, $row['carry']);
        self::assertEquals(0, $row['budget']);
        self::assertEquals(-0.125, $row['remain']);
        self::assertNull($row['used_last_year']);
        $this->grant('analyse');
        $this->grant('edit');
        $this->get(self::BASE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="lbOpenAnalysis"');
        $this->assertResponseNotContains('id="lbSaveAnalysis"');
        Configure::write('HRM.leaveBudgetWriteEnabled', true);
        $this->get(self::BASE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="lbSaveAnalysis"');
        $this->assertResponseContains('Lưu phép tồn');
    }
}
