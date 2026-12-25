<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Command\CalculateAttendancesCommand;
use App\Service\AttendanceCalculationService;
use App\Service\WorkdayAnalysisService;
use App\Test\Support\AttendanceFixture as Fixture;
use App\Test\Support\WorkdayFixture as Workdays;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\Type\DateTimeType;
use Cake\Database\TypeFactory;
use Cake\Database\TypeInterface;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

require_once dirname(__DIR__, 2) . '/Support/AttendanceFixture.php';

final class AttendancesTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private TableLocator $tables;
    private string $timezone;
    private TypeInterface $datetimeType;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for the isolated Attendance fixture.');
        }
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        $this->datetimeType = TypeFactory::build('datetime');
        TypeFactory::set('datetime', new DateTimeType('datetime'));
        [$this->db, $this->tables] = Fixture::environment(
            direct: $this->name() === 'testAttendanceListAndDetailReadMergedSnapshotOnce',
        );
        Fixture::calendars($this->db);
        Workdays::employee($this->db, 1, ['org_structure_id' => 11]);
        Workdays::employee($this->db, 2, ['org_structure_id' => 12, 'date_quit' => '2025-12-29 00:00:00'], org: 12);
        Workdays::employee($this->db, 3, ['org_structure_id' => 12, 'date_quit' => '2025-11-30 00:00:00'], org: 12);
        Workdays::employee($this->db, 4, ['org_structure_id' => 12, 'is_deleted' => 1], org: 12);
        Fixture::workday($this->db, 1, '2025-12-17');
        Fixture::workday($this->db, 2, '2025-12-18');
        $this->db->insert('users', [
            'id' => 42, 'username' => 'offline-test', 'password' => 'not-used', 'full_name' => 'Test User', 'is_active' => 1,
        ]);
        $this->configApplication(AttendanceTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42]]);
        $this->enableCsrfToken();
        Configure::write([
            'HRM.workdayWriteEnabled' => false,
            'HRM.attendanceWriteEnabled' => false,
            'HRM.attendanceReplaceEnabled' => false,
            'HRM.dutyCreditEnabled' => false,
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->timezone)) {
            date_default_timezone_set($this->timezone);
            TypeFactory::set('datetime', $this->datetimeType);
        }
        $flags = ['workdayWriteEnabled', 'attendanceWriteEnabled', 'attendanceReplaceEnabled', 'dutyCreditEnabled'];
        foreach ($flags as $flag) {
            Configure::delete('HRM.' . $flag);
        }
        parent::tearDown();
    }

    public function testAttendanceListAndDetailReadMergedSnapshotOnce(): void
    {
        $this->grant('view');
        $this->db->insert('attendances', [
            'id' => 15, 'employee_id' => 1, 'attendance_month' => '2025-12-01 00:00:00', 'paid_work_day' => 15,
        ]);
        $this->db->insert('duty_daily_adjustments', [
            'employee_duty_id' => 10, 'source_duty_ids' => '10,11', 'employee_id' => 1,
            'work_date' => '2025-12-17', 'attendance_id' => 15, 'verified_mask' => 3,
            'duty_policy_id' => 1, 'base_paid_days' => 1, 'duty_credit_rule_id' => 5,
            'target_paid_days' => 1, 'adjustment_paid_days' => 0, 'calculated_at' => '2025-12-18 00:00:00',
            'verification_snapshot' => json_encode(['turns' => [
                ['id' => 10, 'duty_type_code' => 'A'], ['id' => 11, 'duty_type_code' => 'B'],
            ]]),
        ]);
        $this->get('/attendances/get-list?month=2025-12');
        $this->assertResponseOk();
        $row = $this->body()['data'][0];
        self::assertSame(1, $row['duty_days']);
        self::assertSame(2, $row['duty_turns']);
        self::assertEquals(0, $row['duty_adjustment']);
        $this->get('/attendances/view/15');
        $this->assertResponseOk();
        self::assertSame(['A', 'B'], array_column($this->body()['duty'][0]['turns'], 'duty_type_code'));
        self::assertSame(2, $this->body()['data']['duty_turns']);
    }

    public function testReadPermissionDoesNotAuthorizeCalculationOrManualWrites(): void
    {
        $this->get('/attendances/get-list?month=2025-12');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/attendances');
        $this->assertResponseOk();
        $this->assertResponseContains('href="/attendances"');
        $this->assertResponseContains('/js/common/tree-dropdown.js');
        $this->get('/attendances/get-options');
        $this->assertResponseOk();
        self::assertContains(12, array_column($this->body()['data']['org_structures'], 'id'));
        $this->get('/employees/lookup?context=attendances&keyword=WD-2');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->body()['data'], 'id'));
        $this->post('/attendances/calculate', ['month' => Fixture::MONTH, 'employee_ids' => [1]]);
        $this->assertResponseCode(403);
        $this->post('/attendances/add', ['attendance_month' => Fixture::MONTH, 'employee_id' => 1]);
        $this->assertResponseCode(403);
        $this->grant('calculate');
        $this->get('/attendances/calculate?month=2025-12');
        $this->assertResponseCode(405);
    }

    public function testPreviewRequiresExplicitScopeAndLeavesAllResultTablesEmpty(): void
    {
        $this->grant('calculate');
        $request = ['month' => Fixture::MONTH, 'scope' => 'selected', 'employee_ids' => [1]];
        foreach ([
            ['month' => '2025-13'], ['month' => ['2025-12']], ['employee_ids' => '1'], ['employee_ids' => []],
            ['employee_ids' => [0]], ['employee_ids' => [1, 4]], ['employee_ids' => [1, 99]], ['scope' => 'all'],
            ['preview' => 'maybe'], ['org_structure_ids' => [12]],
        ] as $invalid) {
            $this->post('/attendances/calculate', array_replace($request, $invalid));
            $this->assertResponseCode(422);
        }
        $this->post('/attendances/calculate', ['month' => Fixture::MONTH]);
        $this->assertResponseCode(422);
        $this->post('/attendances/calculate', $request + ['preview' => false]);
        $this->assertResponseCode(403);
        $this->post('/attendances/calculate', $request);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        self::assertTrue($this->body()['data']['preview']);

        foreach ([
            ['scope' => 'all'],
            ['scope' => 'organization', 'org_structure_ids' => [10]],
        ] as $scope) {
            $this->post('/attendances/calculate', ['month' => Fixture::MONTH] + $scope);
            $this->assertResponseOk();
            self::assertSame(2, $this->body()['data']['requested']);
            self::assertSame([1, 2], array_column($this->body()['data']['details'], 'employee_id'));
        }
        $this->post('/attendances/calculate', [
            'month' => Fixture::MONTH, 'scope' => 'organization', 'org_structure_ids' => [999],
        ]);
        $this->assertResponseCode(422);
        foreach (['attendances', 'attendance_items', 'duty_daily_adjustments'] as $table) {
            self::assertSame(0, $this->countRows($table));
        }
    }

    public function testDutyTargetsProduceSignedDeltasInsteadOfBonuses(): void
    {
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2025-12-16', '2025-12-17', 0);
        $key = ['duty_policy_id' => 1, 'rest_type' => 0, 'worked_mask' => 3];
        $this->db->insert('duty_credit_rules', $key + ['target_paid_days' => 2]);
        $service = new AttendanceCalculationService($this->tables);
        $preview = static fn() => $service->calculate(Fixture::MONTH, [1], 42, true)['details'][0];
        self::assertEquals(1, $preview()['paid_work_day']);
        Configure::write('HRM.dutyCreditEnabled', true);
        foreach ([[2, 1], [1, 0], [0.5, -0.5], [0, -1]] as [$target, $delta]) {
            $this->db->update('duty_credit_rules', ['target_paid_days' => $target], $key);
            $detail = $preview();
            self::assertSame('success', $detail['status'], $detail['message']);
            self::assertCount(1, $detail['duty_adjustments']);
            self::assertEquals(1, $detail['duty_adjustments'][0]['base_paid_days']);
            self::assertEquals($delta, $detail['duty_adjustment_days']);
            self::assertEquals($target, $detail['paid_work_day']);
        }
        self::assertSame(0, $this->countRows('duty_daily_adjustments'));
    }

    public function testPreviousMonthNightUsesOnlyTheNextPeriodsHalfDayRest(): void
    {
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2025-11-30', '2025-12-01', 2);
        Fixture::workday($this->db, 1, '2025-12-01', [
            'out_time' => '2025-12-01 12:00:00',
            'early_min_round' => 240,
        ]);
        Configure::write('HRM.dutyCreditEnabled', true);
        $service = new AttendanceCalculationService($this->tables);
        $detail = $service->calculate(Fixture::MONTH, [1], 42, true)['details'][0];
        self::assertSame('success', $detail['status'], $detail['message']);
        self::assertCount(1, $detail['duty_adjustments']);
        $snapshot = $detail['duty_adjustments'][0];
        self::assertSame('2025-12-01', $snapshot['work_date']);
        self::assertSame(1, $snapshot['worked_mask']);
        self::assertEquals(0.5, $snapshot['base_paid_days']);
        self::assertEquals(0.5, $snapshot['adjustment_paid_days']);
        self::assertEquals(2, $detail['paid_work_day']);
    }

    public function testConfirmedNightAndNextDayCreditAreIdempotentAndRespectReplacementGate(): void
    {
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        Workdays::logs($this->db, 1, '2025-12-10', [['08:00:00', 'In', 'UAT'], ['17:00:00', 'Out', 'UAT']]);
        Configure::write([
            'HRM.workdayWriteEnabled' => true,
            'HRM.attendanceWriteEnabled' => true,
            'HRM.dutyAnalysisEnabled' => true,
            'HRM.dutyCreditEnabled' => true,
        ]);
        $workdays = new WorkdayAnalysisService($this->tables);
        $attendance = new AttendanceCalculationService($this->tables);
        $paid = null;
        try {
            foreach ([false, true] as $replace) {
                Configure::write('HRM.attendanceReplaceEnabled', $replace);
                $analysis = $workdays->analyse(Fixture::MONTH, [1], 42, false);
                self::assertSame(1, $analysis['details'][0]['duty_summary']['verified_duties']);
                $result = $attendance->calculate(Fixture::MONTH, [1], 42, false);
                $detail = $result['details'][0];
                self::assertSame(1, $result['calculated'], $detail['message']);
                self::assertSame(1, $detail['duty_summary']['verified_duties']);
                self::assertCount(1, $detail['duty_adjustments']);
                self::assertSame('2025-12-11', $detail['duty_adjustments'][0]['work_date']);
                self::assertSame(1, $this->countRows('duty_daily_adjustments', ['is_deleted' => 0]));
                self::assertSame(1, $this->countRows('employee_duties'));
                $paid ??= $detail['paid_work_day'];
                self::assertSame($paid, $detail['paid_work_day']);
            }
            Configure::write('HRM.attendanceReplaceEnabled', false);
            $before = $this->db->execute('SELECT * FROM duty_daily_adjustments')->fetchAll('assoc');
            self::assertSame(1, $attendance->calculate(Fixture::MONTH, [1], 42, false)['skipped']);
            self::assertSame($before, $this->db->execute('SELECT * FROM duty_daily_adjustments')->fetchAll('assoc'));
        } finally {
            Configure::delete('HRM.dutyAnalysisEnabled');
        }
    }

    public function testMonthlyWorkflowCarriesAnOvernightLogIntoAttendanceAndProtectsTheExistingResult(): void
    {
        $this->grant('view', 'calculate');
        Workdays::employee($this->db, 20);
        Workdays::roster($this->db, 20, 2, 'Daily', '2025-12-01 00:00:00');
        Workdays::logs($this->db, 20, '2025-12-17', [['22:00:11', 'In', 'UAT']]);
        Workdays::logs($this->db, 20, '2025-12-18', [['06:00:22', 'Out', 'UAT']]);
        $scope = ['month' => Fixture::MONTH, 'employee_ids' => [20]];
        $employee = ['employee_id' => 20];

        $this->post('/workdays/analyse', $scope);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        self::assertSame(0, $this->countRows('workdays', $employee));
        $this->post('/workdays/analyse', $scope + ['preview' => false]);
        $this->assertResponseCode(403);

        Configure::write('HRM.workdayWriteEnabled', true);
        $this->post('/workdays/analyse', $scope + ['preview' => false]);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        $workday = $this->db->selectQuery()->from('workdays')->select('*')
            ->where($employee + ['work_date' => '2025-12-17 00:00:00', 'is_deleted' => 0])
            ->execute()->fetch('assoc');
        self::assertIsArray($workday);
        self::assertSame(2, (int)$workday['shift_id']);
        self::assertSame('2025-12-17 22:00:11', $workday['in_time_root']);
        self::assertSame('2025-12-18 06:00:22', $workday['out_time_root']);

        $scope += ['scope' => 'selected'];
        $this->post('/attendances/calculate', $scope);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        self::assertSame(0, $this->countRows('attendances', $employee));
        $this->post('/attendances/calculate', $scope + ['preview' => false]);
        $this->assertResponseCode(403);

        Configure::write('HRM.attendanceWriteEnabled', true);
        $this->post('/attendances/calculate', $scope + ['preview' => false]);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        $headers = $this->db->selectQuery()->from('attendances')->select('id')
            ->where($employee + ['attendance_month' => '2025-12-01 00:00:00', 'is_deleted' => 0])
            ->execute()->fetchAll('assoc');
        self::assertCount(1, $headers);
        $id = (int)$headers[0]['id'];
        $this->get('/attendances/view/' . $id);
        $this->assertResponseOk();
        $items = array_column($this->body()['items'], null, 'attendance_date');
        $overnight = $items['2025-12-17 00:00:00'] ?? null;
        self::assertIsArray($overnight);
        self::assertSame('2025-12-17 22:00:11', $overnight['first_time_in']);
        self::assertSame('2025-12-18 06:00:22', $overnight['last_time_out']);

        $this->post('/attendances/calculate', $scope + ['preview' => false]);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['skipped']);
        self::assertSame(0, (int)$this->byId('attendances', $id)['is_deleted']);
        self::assertSame(1, $this->countRows('attendances', $employee));
        self::assertSame(2, $this->countRows('attendance_logs', $employee));
    }

    public function testMissingWriteFlagAllowsHttpPreviewButBlocksCalculationSave(): void
    {
        Configure::delete('HRM.attendanceWriteEnabled');
        $this->grant('calculate');
        $request = ['month' => Fixture::MONTH, 'scope' => 'selected', 'employee_ids' => [1]];

        $this->post('/attendances/calculate', $request);
        $this->assertResponseOk();
        self::assertTrue($this->body()['data']['preview']);
        self::assertSame(1, $this->body()['data']['calculated']);

        $this->post('/attendances/calculate', $request + ['preview' => false]);
        $this->assertResponseCode(403);
        foreach (['attendances', 'attendance_items', 'duty_daily_adjustments'] as $table) {
            self::assertSame(0, $this->countRows($table));
        }
    }

    public static function manualWriteActions(): array
    {
        return [['add', 'post'], ['edit', 'put'], ['delete', 'delete']];
    }

    #[DataProvider('manualWriteActions')]
    public function testMissingWriteFlagBlocksManualSave(string $action, string $method): void
    {
        Configure::delete('HRM.attendanceWriteEnabled');
        $this->grant('create', 'edit', 'delete');
        $id = $this->oldHeader(1);
        $original = $this->byId('attendances', $id);
        $url = '/attendances/' . $action . ($action === 'add' ? '' : '/' . $id);
        $payload = match ($action) {
            'add' => ['attendance_month' => Fixture::MONTH, 'employee_id' => 2, 'paid_work_day' => '0.00'],
            'edit' => ['paid_work_day' => '0.00'],
            'delete' => [],
        };

        $this->{$method}($url, $payload);
        $this->assertResponseCode(403);
        self::assertSame(1, $this->countRows('attendances'));
        self::assertSame($original, $this->byId('attendances', $id));
        self::assertSame(1, $this->countRows('attendance_items', ['attendance_id' => $id, 'is_deleted' => 0]));
    }

    public function testListAndDetailKeepHistoryDatePrecisionAndServerPagination(): void
    {
        $this->grant('view');
        $history = (int)$this->db->execute('SELECT id FROM work_histories WHERE employee_id = 2')->fetchColumn(0);
        $this->db->execute('UPDATE employees SET org_structure_id = 11 WHERE id = 2');
        for ($i = 1; $i <= 12; $i++) {
            $this->db->insert('attendances', [
                'id' => $i, 'employee_id' => 2, 'work_history_id' => $history, 'attendance_month' => '2025-12-01 00:00:00',
                'paid_work_day' => 0, 'is_deleted' => $i === 12 ? 1 : null,
            ]);
        }
        $this->db->insert('attendance_items', [
            'attendance_id' => 1, 'attendance_date' => '2025-12-15 00:00:00',
            'first_time_in' => '2025-12-15 22:00:11', 'last_time_out' => '2025-12-16 06:00:22',
            'is_deleted' => null,
        ]);
        $this->db->insert('attendance_items', [
            'attendance_id' => 1, 'attendance_date' => '2025-12-16 00:00:00', 'is_deleted' => 1,
        ]);
        $this->get('/attendances/get-list?month=2025-12&org_structure_ids[]=12&pagenum=1&pagesize=10');
        $this->assertResponseOk();
        self::assertSame(11, $this->body()['total']);
        self::assertSame([1], array_column($this->body()['data'], 'id'));
        $this->get('/attendances/get-list?month=2025-12&org_structure_ids[]=11');
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['total']);
        $this->get('/attendances/view/1');
        $this->assertResponseOk();
        $view = $this->body();
        self::assertSame(0.0, (float)$view['data']['paid_work_day']);
        self::assertSame(1, count($view['items']));
        self::assertSame('2025-12-16 06:00:22', $view['items'][0]['last_time_out']);
        self::assertArrayNotHasKey('created_by', $view['data']);
        $this->get('/attendances/view/12');
        $this->assertResponseCode(404);
    }

    public function testManualCrudChecksGateDuplicateWhitelistAuditAndSnapshotProtection(): void
    {
        $this->grant('create', 'edit', 'delete');
        $data = ['attendance_month' => Fixture::MONTH, 'employee_id' => 1, 'code' => 'MANUAL', 'paid_work_day' => '0.00'];
        $this->post('/attendances/add', $data);
        $this->assertResponseCode(403);
        Configure::write('HRM.attendanceWriteEnabled', true);
        $this->post('/attendances/add', $data + ['created_by' => '999', 'is_deleted' => 1]);
        $this->assertResponseOk();
        $id = (int)$this->body()['data']['id'];
        $row = $this->byId('attendances', $id);
        self::assertSame('42', $row['created_by']);
        self::assertSame(0, $row['is_deleted']);
        self::assertSame(0.0, (float)$row['paid_work_day']);
        $this->post('/attendances/add', $data);
        $this->assertResponseCode(409);
        $this->put('/attendances/edit/' . $id, ['description' => 'Keeping manual notes', 'modified_by' => '999']);
        $this->assertResponseOk();
        self::assertSame('42', $this->byId('attendances', $id)['modified_by']);

        $this->db->insert('attendance_items', ['attendance_id' => $id, 'attendance_date' => '2025-12-17 00:00:00']);
        $this->put('/attendances/edit/' . $id, ['employee_id' => 2]);
        $this->assertResponseCode(422);
        $this->db->insert('duty_daily_adjustments', [
            'duty_rest_id' => 1, 'employee_id' => 1, 'work_date' => '2025-12-17', 'attendance_id' => $id,
            'duty_policy_id' => 1, 'worked_mask' => 0, 'base_paid_days' => 0,
            'target_paid_days' => 1, 'adjustment_paid_days' => 1, 'calculated_at' => '2025-12-18 00:00:00',
        ]);
        $this->delete('/attendances/delete/' . $id);
        $this->assertResponseCode(409);
        self::assertSame(0, $this->byId('attendances', $id)['is_deleted']);
        $this->db->execute('UPDATE duty_daily_adjustments SET is_deleted = 1');
        $this->delete('/attendances/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, $this->byId('attendances', $id)['is_deleted']);
        self::assertSame(1, $this->countRows('attendance_items', ['attendance_id' => $id, 'is_deleted' => 1]));
    }

    public function testWriteUsesEmployeeTransactionsAndRetriesCleanlyAfterRollback(): void
    {
        Configure::write('HRM.attendanceWriteEnabled', true);
        Configure::write('HRM.attendanceReplaceEnabled', true);
        $this->grant('calculate');
        $old = $this->oldHeader(2);
        $otherPeriod = $this->oldHeader(2, '2025-11-01 00:00:00');
        $this->db->execute("CREATE TRIGGER stop_employee_2 BEFORE INSERT ON attendance_items
            WHEN (SELECT employee_id FROM attendances WHERE id = NEW.attendance_id) = 2
            BEGIN SELECT RAISE(ABORT, 'offline injected failure'); END");
        $request = ['month' => Fixture::MONTH, 'employee_ids' => [1, 2], 'preview' => false];
        $this->post('/attendances/calculate', $request);
        $this->assertResponseOk();
        $body = $this->body()['data'];
        self::assertSame(1, $body['calculated']);
        self::assertSame(1, $body['skipped']);
        $this->assertResponseNotContains('offline injected failure');
        self::assertSame(0, $this->byId('attendances', $old)['is_deleted']);
        self::assertSame(1, $this->countRows('attendance_items', ['attendance_id' => $old, 'is_deleted' => 0]));
        self::assertSame(1, $this->countRows('attendances', ['employee_id' => 1, 'is_deleted' => 0]));
        $this->db->execute('DROP TRIGGER stop_employee_2');
        foreach ([0, 1] as $attempt) {
            $this->post('/attendances/calculate', $request);
            $this->assertResponseOk();
            self::assertSame(2, $this->body()['data']['calculated']);
            self::assertSame(2, $this->countRows('attendances', [
                'attendance_month' => '2025-12-01 00:00:00', 'is_deleted' => 0,
            ]));
        }
        self::assertSame('42', $this->byId('attendances', $old)['modified_by']);
        self::assertSame(1, $this->byId('attendances', $old)['is_deleted']);
        self::assertSame(0, $this->byId('attendances', $otherPeriod)['is_deleted']);
        self::assertSame(2, $this->countRows('workdays'));
    }

    public function testReplacementRequiresGateAndProtectsManualOrAmbiguousRows(): void
    {
        $service = new AttendanceCalculationService($this->tables);
        Configure::write('HRM.attendanceWriteEnabled', true);
        $header = $this->oldHeader(1);
        $blocked = $service->calculate(Fixture::MONTH, [1], 42, false);
        self::assertSame(1, $blocked['skipped']);
        self::assertSame(0, $this->byId('attendances', $header)['is_deleted']);

        Configure::write('HRM.attendanceReplaceEnabled', true);
        $this->db->execute('UPDATE attendances SET anl_day_remain = 0 WHERE id = :id', ['id' => $header]);
        self::assertSame(1, $service->calculate(Fixture::MONTH, [1], 42, false)['skipped']);
        self::assertSame(0, $this->byId('attendances', $header)['anl_day_remain']);
        $this->db->execute('UPDATE attendances SET anl_day_remain = NULL WHERE id = :id', ['id' => $header]);
        $duplicate = $this->oldHeader(1);
        self::assertSame(1, $service->calculate(Fixture::MONTH, [1], 42, false)['skipped']);
        self::assertSame(0, $this->byId('attendances', $duplicate)['is_deleted']);
        self::assertSame(2, $this->countRows('attendances', ['is_deleted' => 0]));
    }

    public function testWriterRejectsWorkdayChangesDetectedAfterCalculation(): void
    {
        Configure::write('HRM.attendanceWriteEnabled', true);
        $service = new AttendanceCalculationService($this->tables);
        $result = $service->calculate(Fixture::MONTH, [1], 42, false, function (): void {
            $this->db->execute("UPDATE workdays SET out_time = '2025-12-17 14:00:00' WHERE employee_id = 1");
        });
        self::assertSame(1, $result['skipped']);
        self::assertStringContainsString('Ngày công đã thay đổi', $result['details'][0]['message']);
        self::assertSame(0, $this->countRows('attendances'));
        self::assertSame(1, $service->calculate(Fixture::MONTH, [1], 42, false)['calculated']);
    }

    public function testWriterStopsIfEmployeeWasArchivedAfterSelection(): void
    {
        Configure::write('HRM.attendanceWriteEnabled', true);
        Configure::write('HRM.attendanceReplaceEnabled', true);
        $header = $this->oldHeader(1);
        $result = (new AttendanceCalculationService($this->tables))->calculate(
            Fixture::MONTH,
            [1],
            42,
            false,
            fn() => $this->db->update('employees', ['is_deleted' => 1], ['id' => 1])
        );
        self::assertSame(0, $result['calculated']);
        self::assertSame(1, $result['skipped']);
        self::assertStringContainsString('đã lưu trữ', $result['details'][0]['message']);
        self::assertSame(0, $this->byId('attendances', $header)['is_deleted']);
        self::assertSame(1, $this->countRows('attendances', ['employee_id' => 1]));
        self::assertSame(1, $this->countRows('attendance_items', ['attendance_id' => $header, 'is_deleted' => 0]));
    }

    private function configureDailyFormula(string $expression): void
    {
        $this->db->execute('ALTER TABLE att_grade_types ADD COLUMN paid_work_day_formula TEXT');
        $this->db->execute('ALTER TABLE attendance_items ADD COLUMN paid_work_day_formula_result NUMERIC');
        $this->db->update('att_grade_types', ['paid_work_day_formula' => $expression], ['id' => 1]);
    }

    public function testDailyFormulaRequiresTraceColumnEvenForPreview(): void
    {
        $this->db->execute('ALTER TABLE att_grade_types ADD COLUMN paid_work_day_formula TEXT');
        $this->db->update('att_grade_types', ['paid_work_day_formula' => '0'], ['id' => 1]);
        $service = new AttendanceCalculationService($this->tables);
        $detail = $service->calculate(Fixture::MONTH, [1], 42, true)['details'][0];
        self::assertSame('skipped', $detail['status']);
        self::assertStringContainsString('Thiếu cột', $detail['message']);
        self::assertSame(0, $this->countRows('attendances'));
    }

    public function testDailyFormulaPreviewSaveReplacementAndInvalidExpression(): void
    {
        $this->configureDailyFormula('IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)');
        $this->db->update('workdays', ['late_min' => 15, 'late_min_round' => 30], ['employee_id' => 1]);
        Fixture::workday($this->db, 1, '2025-12-18');
        $service = new AttendanceCalculationService($this->tables);
        $calculate = fn(bool $preview) => $service->calculate(Fixture::MONTH, [1], 42, $preview)['details'][0];
        $preview = $calculate(true);
        self::assertSame('success', $preview['status'], $preview['message']);
        self::assertEquals(1, $preview['paid_work_day']);
        self::assertSame(0, $this->countRows('attendances'));
        Configure::write(['HRM.attendanceWriteEnabled' => true, 'HRM.attendanceReplaceEnabled' => true]);
        $save = $calculate(false);
        self::assertSame('success', $save['status'], $save['message']);
        self::assertSame($preview['paid_work_day'], $save['paid_work_day']);
        $rows = $this->db->execute('SELECT * FROM attendance_items ORDER BY attendance_date')->fetchAll('assoc');
        self::assertEquals(7.5, $rows[0]['work_paid_hours']);
        self::assertEquals(7.5, $rows[0]['work_hours']);
        self::assertEquals(15, $rows[0]['late_min']);
        self::assertEquals(30, $rows[0]['late_min_round']);
        self::assertEquals(0, $rows[0]['paid_work_day_formula_result']);
        self::assertEquals(1, $rows[1]['paid_work_day_formula_result']);
        $this->db->update('att_grade_types', ['paid_work_day_formula' => 'BasePaidDays / 2'], ['id' => 1]);
        self::assertEquals(0.97, $calculate(true)['paid_work_day']);
        self::assertEquals(0.97, $calculate(false)['paid_work_day']);
        $this->db->update('att_grade_types', ['paid_work_day_formula' => '1 / EarlyMin'], ['id' => 1]);
        foreach ([true, false] as $mode) {
            $bad = $calculate($mode);
            self::assertSame('skipped', $bad['status']);
            self::assertStringContainsString('chia cho 0', $bad['message']);
        }
        self::assertSame(2, $this->countRows('attendance_items', ['is_deleted' => 0]));
        self::assertSame(1, $this->countRows('attendances', ['is_deleted' => 0]));
    }

    public function testDailyFormulaMonthlyPreviewAndSaveWithMissingPunchesAndDuty(): void
    {
        $this->configureDailyFormula('IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)');
        $this->db->update('att_grade_types', ['std_work_day' => 'CountDay - CountSun'], ['id' => 1]);
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2025-12-15', '2025-12-16');
        for ($day = 1; $day <= 31; $day++) {
            $date = sprintf('2025-12-%02d', $day);
            $fields = match (true) {
                $day <= 7 => ['late_min' => 25, 'late_min_round' => 25],
                $day <= 12 => [],
                default => ['in_time' => null, 'out_time' => null],
            };
            if ($day === 17) {
                $this->db->update('workdays', $fields, ['employee_id' => 1, 'work_date' => "$date 00:00:00"]);
            } else {
                Fixture::workday($this->db, 1, $date, $fields);
            }
        }
        Configure::write(['HRM.dutyCreditEnabled' => true, 'HRM.attendanceWriteEnabled' => true]);
        $service = new AttendanceCalculationService($this->tables);
        foreach ([true, false] as $preview) {
            $result = $service->calculate(Fixture::MONTH, [1], 42, $preview);
            $detail = $result['details'][0];
            self::assertSame('success', $detail['status'], $detail['message']);
            self::assertEquals(27, $detail['std_work_day']);
            self::assertEquals(12, $detail['real_work_day']);
            self::assertEquals(1, $detail['duty_adjustment_days']);
            self::assertEquals(6, $detail['paid_work_day']);
            if ($preview) {
                self::assertSame(0, $this->countRows('attendance_items'));
            }
        }
        self::assertSame(31, $this->countRows('attendance_items'));
        self::assertSame(19, $this->countRows('attendance_items', ['paid_work_day_formula_result IS' => null]));
        self::assertSame(7, $this->countRows('attendance_items', ['paid_work_day_formula_result' => 0]));
        self::assertSame(5, $this->countRows('attendance_items', ['paid_work_day_formula_result' => 1]));
        self::assertEquals(6, $this->db->execute('SELECT paid_work_day FROM attendances')->fetchColumn(0));
    }

    public function testMonthlyPaidLeaveCreditWithDailyFormulaAndDuty(): void
    {
        $this->configureDailyFormula('IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)');
        $this->db->update('att_grade_types', ['std_work_day' => 'CountDay - CountSun'], ['id' => 1]);
        $this->db->update('leave_types', [
            'code' => 'P', 'leave_type' => 'AnnualLeave', 'company_rate' => '1.00', 'insurance_rate' => null,
        ], ['id' => 1]);
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2026-12-15', '2026-12-16');
        Workdays::leave($this->db, 1, 'Full', '2026-12-23 00:00:00', '2026-12-23 23:59:59', 1);
        Fixture::overtime($this->db, 1, '2026-12-01', ['approved_hours' => 2]);
        for ($day = 1; $day <= 31; $day++) {
            $fields = match (true) {
                $day <= 2 => ['late_min' => 40, 'late_min_round' => 40],
                $day <= 7 => ['early_min' => 120, 'early_min_round' => 120],
                $day <= 12 => [],
                $day >= 28 => ['workday_type' => 'Weekend', 'in_time' => null, 'out_time' => null],
                default => ['in_time' => null, 'out_time' => null],
            };
            Fixture::workday($this->db, 1, sprintf('2026-12-%02d', $day), $fields);
        }
        Configure::write(['HRM.dutyCreditEnabled' => true, 'HRM.attendanceWriteEnabled' => true]);
        $service = new AttendanceCalculationService($this->tables);
        foreach ([true, false] as $preview) {
            $detail = $service->calculate('2026-12', [1], 42, $preview)['details'][0];
            self::assertSame('success', $detail['status'], $detail['message']);
            self::assertEquals(27, $detail['std_work_day']);
            self::assertEquals(12, $detail['real_work_day']);
            self::assertEquals(1, $detail['duty_adjustment_days']);
            self::assertEquals(7, $detail['paid_work_day']);
        }
        $header = $this->db->execute('SELECT * FROM attendances')->fetch('assoc');
        self::assertEquals(7, $header['paid_work_day']);
        self::assertEquals(8, $header['paid_leave_hours']);
        self::assertEquals(112, $header['un_paid_leave_hours']);
        self::assertEquals(2, $header['overtime_hours1']);
        self::assertEquals(1.33, round((float)$header['late_hours'], 2));
        self::assertEquals(10, $header['early_hours']);
        self::assertSame(31, $this->countRows('attendance_items'));
        self::assertSame(7, $this->countRows('attendance_items', ['paid_work_day_formula_result' => 0]));
        self::assertSame(5, $this->countRows('attendance_items', ['paid_work_day_formula_result' => 1]));
        $item = $this->db->execute("SELECT * FROM attendance_items WHERE attendance_date = '2026-12-23 00:00:00'")
            ->fetch('assoc');
        self::assertNull($item['work_hours']);
        self::assertEquals(0, $item['work_paid_hours']);
        self::assertEquals(1, $item['leave_type_id1']);
        self::assertEquals(8, $item['leave_hours1']);
        self::assertEquals(8, $item['paid_leave_hours']);
        self::assertNull($item['un_paid_leave_hours']);
        self::assertNull($item['paid_work_day_formula_result']);
    }

    public function testDailyFormulaExcludesDutyAndRestWithOrWithoutCredit(): void
    {
        $this->configureDailyFormula('0');
        Fixture::dutyConfiguration($this->db);
        Fixture::rest($this->db, 1, '2025-12-16', '2025-12-17', 0);
        Fixture::workday($this->db, 1, '2025-12-16');
        Fixture::workday($this->db, 1, '2025-12-18');
        $this->db->insert('duty_credit_rules', [
            'duty_policy_id' => 1, 'rest_type' => 0, 'worked_mask' => 3, 'target_paid_days' => 2,
        ]);
        $service = new AttendanceCalculationService($this->tables);
        foreach ([false, true] as $credit) {
            Configure::write('HRM.dutyCreditEnabled', $credit);
            $detail = $service->calculate(Fixture::MONTH, [1], 42, true)['details'][0];
            self::assertSame('success', $detail['status'], $detail['message']);
            self::assertEquals($credit ? 3 : 2, $detail['paid_work_day']);
            self::assertEquals($credit ? 1 : 0, $detail['duty_adjustment_days']);
        }
    }

    public function testAdditionPreservesQuarterDayCreditsAndZeroWithoutRounding(): void
    {
        $lastMinutes = [360, 240, 120, 480, 0, 0.5];
        foreach ($lastMinutes as $index => $minutes) {
            Fixture::workday($this->db, 1, sprintf('2025-12-%02d', $index + 1), [
                'late_min_round' => $minutes,
            ]);
        }
        $items = [];
        $result = (new AttendanceCalculationService($this->tables))->calculate(
            Fixture::MONTH,
            [1],
            42,
            true,
            static function (int $employeeId, array $data) use (&$items): void {
                $items = $data['items'];
            }
        );
        self::assertSame(1, $result['calculated']);
        $credits = array_map(static fn(array $item): float => $item['work_paid_hours'] / 8, $items);
        self::assertSame([0.25, 0.5, 0.75, 0.0, 1.0], array_slice($credits, 0, 5));
        self::assertEqualsWithDelta(1 - 0.5 / 60 / 8, $credits[5], 1.0e-12);
        self::assertEqualsWithDelta(4.5 - 0.5 / 60 / 8, $result['details'][0]['paid_work_day'], 1.0e-12);
        self::assertSame(0, $this->countRows('attendances'));
    }

    public function testCalculationPostRequiresCsrfEvenWithCalculationPermission(): void
    {
        $this->grant('calculate');
        $this->_csrfToken = false;
        $this->post('/attendances/calculate', ['month' => Fixture::MONTH, 'employee_ids' => [1]]);
        $this->assertResponseCode(403);
        self::assertSame(0, $this->countRows('attendances'));
    }

    public function testEachApprovedRegistrationIsAllocatedOnceAcrossShiftsAndRecalculation(): void
    {
        Configure::write('HRM.attendanceWriteEnabled', true);
        Configure::write('HRM.attendanceReplaceEnabled', true);
        $this->db->insert('overtime_types', ['id' => 101, 'overtime_rate' => 1.5]);
        Fixture::workday($this->db, 1, '2025-12-17');
        Fixture::overtime($this->db, 1, '2025-12-17', [
            'in_time' => '2025-12-17 22:00:00', 'out_time' => '2025-12-18 02:00:00',
        ]);
        Fixture::overtime($this->db, 1, '2025-12-17', ['approved_hours' => 0.5]);
        Fixture::overtime($this->db, 1, '2025-12-17', ['status' => 'Pending']);
        Fixture::overtime($this->db, 1, '2025-12-17', ['work_date' => '2025-12-17 18:00:00']);
        Fixture::overtime($this->db, 1, '2025-12-17', ['approved_hours' => 0]);
        foreach (['2025-12-20' => 'Weekend', '2025-12-21' => 'Holiday'] as $date => $type) {
            Fixture::workday($this->db, 1, $date, ['workday_type' => $type, 'in_time' => null, 'out_time' => null]);
            Fixture::overtime($this->db, 1, $date, ['approved_hours' => 1.25]);
        }
        $service = new AttendanceCalculationService($this->tables);
        foreach ([1, 2] as $attempt) {
            $result = $service->calculate(Fixture::MONTH, [1], 42, false);
            self::assertSame(1, $result['calculated']);
            $headers = $this->db->execute('SELECT * FROM attendances WHERE is_deleted = 0')->fetchAll('assoc');
            self::assertCount(1, $headers);
            self::assertSame(5.0, (float)$headers[0]['overtime_hours1']);
            self::assertSame(1.25, (float)$headers[0]['overtime_hours2']);
            $items = $this->db->execute(
                'SELECT overtime_hours1, overtime_hours2 FROM attendance_items WHERE is_deleted = 0 ORDER BY id',
            )->fetchAll('assoc');
            self::assertSame([2.5, 0.0, 1.25, 1.25], array_map('floatval', array_column($items, 'overtime_hours1')));
            self::assertSame(1.25, (float)$items[0]['overtime_hours2']);
        }
    }

    public function testLegacyNegativeOvertimeSlotCanIncreaseLaterAllocation(): void
    {
        // PHP V1 records 2h in type 102 for 1h approved because the first slot subtracts from $running.
        Fixture::overtime($this->db, 1, '2025-12-17', [
            'approved_hours' => 1, 'register_hours1' => -1, 'register_hours2' => 2,
        ]);
        Configure::write('HRM.attendanceWriteEnabled', true);
        $result = (new AttendanceCalculationService($this->tables))->calculate(Fixture::MONTH, [1], 42, false);
        self::assertSame(1, $result['calculated']);
        $row = $this->db->execute(
            'SELECT overtime_type_id1, overtime_hours1 FROM attendances WHERE employee_id = 1'
        )->fetch('assoc');
        self::assertSame(102, $row['overtime_type_id1']);
        self::assertSame(2.0, (float)$row['overtime_hours1']);
    }

    public function testCliExplicitScopePreviewAndRuntimeWriteGateOnIsolatedDatasource(): void
    {
        $command = (new CalculateAttendancesCommand())->setTableLocator($this->tables);
        $io = $this->createMock(ConsoleIo::class);
        $selection = ['employee-id' => '1', 'user-id' => '42', 'preview' => true];
        self::assertSame(0, $command->execute(new Arguments([Fixture::MONTH], $selection, ['month']), $io));
        self::assertSame(0, $command->execute(new Arguments([Fixture::MONTH], [
            'all' => true, 'user-id' => '42', 'preview' => true,
        ], ['month']), $io));
        foreach ([
            ['employee-id' => null], ['all' => true], ['employee-id' => '3'], ['employee-id' => 'bad'],
            ['employee-id' => '99'], ['preview' => false], ['user-id' => '0'],
        ] as $invalid) {
            self::assertSame(1, $command->execute(new Arguments([Fixture::MONTH], $invalid + $selection, ['month']), $io));
        }
        self::assertSame(1, $command->execute(new Arguments(['2025-99'], $selection, ['month']), $io));
        self::assertSame(0, $this->countRows('attendances'));
    }

    public function testMissingWriteFlagAllowsCliPreviewButBlocksCalculationSave(): void
    {
        Configure::delete('HRM.attendanceWriteEnabled');
        $command = (new CalculateAttendancesCommand())->setTableLocator($this->tables);
        $io = $this->createMock(ConsoleIo::class);
        $options = ['employee-id' => '1', 'user-id' => '42'];

        self::assertSame(0, $command->execute(new Arguments([Fixture::MONTH], $options + [
            'preview' => true,
        ], ['month']), $io));
        self::assertSame(1, $command->execute(new Arguments([Fixture::MONTH], $options + [
            'preview' => false,
        ], ['month']), $io));
        foreach (['attendances', 'attendance_items', 'duty_daily_adjustments'] as $table) {
            self::assertSame(0, $this->countRows($table));
        }
    }

    private function oldHeader(int $employee, string $month = '2025-12-01 00:00:00'): int
    {
        $this->db->insert('attendances', [
            'employee_id' => $employee, 'attendance_month' => $month, 'is_deleted' => 0, 'paid_work_day' => 1,
        ]);
        $id = (int)$this->db->execute('SELECT MAX(id) FROM attendances')->fetchColumn(0);
        $this->db->insert('attendance_items', [
            'attendance_id' => $id, 'attendance_date' => $month, 'shift_id' => 1, 'is_deleted' => 0,
        ]);

        return $id;
    }

    private function byId(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function countRows(string $table, array $where = []): int
    {
        return (int)$this->db->selectQuery()->from($table)->select(['total' => 'COUNT(*)'])
            ->where($where)->execute()->fetchColumn(0);
    }

    private function grant(string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = 'attendances.' . $action;
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => 'attendances']);
            $permission = $this->db->selectQuery()->from('permissions')->select('id')->where(['code' => $code])
                ->execute()->fetchColumn(0);
            $this->db->insert('user_permissions', [
                'user_id' => 42, 'permission_id' => (int)$permission, 'is_allowed' => 1,
            ]);
        }
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class AttendanceTestApplication extends Application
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
