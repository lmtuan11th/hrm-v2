<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use App\Command\AnalyseWorkdaysCommand;
use App\Service\WorkdayAnalysisService;
use App\Test\Support\WorkdayFixture as Fixture;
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

require_once dirname(__DIR__, 2) . '/Support/WorkdayFixture.php';

final class WorkdaysTest extends TestCase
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
            self::markTestSkipped('PDO SQLite is required for the isolated Workday fixture.');
        }

        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        $this->datetimeType = TypeFactory::build('datetime');
        TypeFactory::set('datetime', new DateTimeType('datetime'));
        [$this->db, $this->tables] = Fixture::environment();
        Fixture::calendars($this->db);
        Fixture::employee($this->db, 1, ['date_employment' => '2025-12-31 10:30:00'], org: 12);
        Fixture::employee($this->db, 2, ['org_structure_id' => 12, 'date_quit' => '2025-12-29 00:00:00']);
        Fixture::employee($this->db, 9, ['is_deleted' => true]);
        $this->db->insert('users', ['id' => 42, 'is_active' => true]);
        $this->configApplication(WorkdayTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42]]);
        $this->enableCsrfToken();
        Configure::write('HRM.workdayWriteEnabled', false);
        Configure::write('HRM.dutyAnalysisEnabled', false);
        Configure::write('HRM.dutyCreditEnabled', false);
    }

    protected function tearDown(): void
    {
        if (isset($this->timezone)) {
            date_default_timezone_set($this->timezone);
            TypeFactory::set('datetime', $this->datetimeType);
        }
        Configure::delete('HRM.workdayWriteEnabled');
        Configure::delete('HRM.dutyAnalysisEnabled');
        Configure::delete('HRM.dutyCreditEnabled');
        parent::tearDown();
    }

    public function testPermissionAppliesToMenuPageLookupAndJsonActions(): void
    {
        $this->grant('attendances.view');
        foreach (['/workdays', '/workdays/get-list?month=2025-12', '/workdays/get-options', '/workdays/view/1',
            '/employees/lookup?context=workdays&keyword=WD'] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->post('/workdays/analyse', ['month' => Fixture::MONTH, 'employee_ids' => [1]]);
        $this->assertResponseCode(403);

        $this->grant('attendances.calculate');
        $this->get('/workdays');
        $this->assertResponseOk();
        $this->assertResponseContains('id="pageWorkdays"');
        $this->assertResponseContains('/js/common/tree-dropdown.js');
        $this->assertResponseContains('href="/workdays"');
        $this->assertResponseNotContains('data-workday-analysis="write"');
        $this->get('/employees/lookup?context=workdays&keyword=WD-2');
        $this->assertResponseOk();
        self::assertSame([2], array_column($this->body()['data'], 'id'));
        $this->get('/workdays/get-options');
        $this->assertResponseOk();
        self::assertContains(11, array_column($this->body()['data']['org_structures'], 'id'));
        $this->get('/workdays/analyse');
        $this->assertResponseCode(405);
    }

    public function testListUsesMonthDatesAndCurrentOrganizationWhileKeepingHistoricalEmployees(): void
    {
        $this->grant('attendances.calculate');
        foreach ([
            [10, 1, '2025-12-31 00:00:00', null],
            [11, 2, '2025-12-28 00:00:00', 0],
            [12, 1, '2026-01-01 00:00:00', 0],
            [13, 9, '2025-12-28 00:00:00', 0],
            [14, 1, '2025-12-28 00:00:00', 1],
        ] as [$id, $employee, $date, $deleted]) {
            $this->db->insert('workdays', [
                'id' => $id, 'employee_id' => $employee, 'work_date' => $date, 'is_deleted' => $deleted,
                'shift_id' => 2, 'leave_type_id' => 1, 'in_time' => '2025-12-28 22:00:22',
                'work_hours' => 0, 'created_by' => 'hidden',
            ]);
        }
        $this->get('/workdays/get-list?month=2025-12&org_structure_ids[]=10');
        $this->assertResponseOk();
        self::assertSame([11, 10], array_column($this->body()['data'], 'id'));
        self::assertSame(2, $this->body()['total']);
        $this->get('/workdays/get-list?month=2025-12&org_structure_ids[]=12&date_from=2025-12-28&date_to=2025-12-28');
        $this->assertResponseOk();
        self::assertSame([11], array_column($this->body()['data'], 'id'));
        $this->db->insert('org_structures', ['id' => 4294967295, 'org_structure_name' => 'Đơn vị gốc thử']);
        $this->db->execute('UPDATE org_structures SET parent_id = 4294967295 WHERE id = 10');
        $this->get('/workdays/get-list?month=2025-12&org_structure_ids[]=4294967295');
        $this->assertResponseOk();
        self::assertSame([11, 10], array_column($this->body()['data'], 'id'));
        $this->get('/workdays/view/11');
        $this->assertResponseOk();
        $row = $this->body()['data'];
        self::assertSame('2025-12-28 22:00:22', $row['in_time']);
        self::assertSame('Ca đêm', $row['shift_name']);
        self::assertSame('Nghỉ lễ', $row['leave_name']);
        self::assertSame(0.0, (float)$row['work_hours']);
        self::assertNull($row['out_time']);
        self::assertArrayNotHasKey('created_by', $row);
        $this->get('/workdays/view/13');
        $this->assertResponseCode(404);
        $this->get('/workdays/view/14');
        $this->assertResponseCode(404);
    }

    public function testListPaginatesStoredResultsAndValidatesFilters(): void
    {
        $this->grant('attendances.calculate');
        for ($i = 1; $i <= 103; $i++) {
            $this->db->insert('workdays', ['id' => $i, 'employee_id' => 1, 'work_date' => '2025-12-31 00:00:00']);
        }
        $this->get('/workdays/get-list?month=2025-12&page=2');
        $this->assertResponseOk();
        self::assertSame([101, 102, 103], array_column($this->body()['data'], 'id'));
        self::assertSame(2, $this->body()['page']);
        self::assertSame(103, $this->body()['total']);
        foreach (['month=2025-13', 'month=2025-12&date_from=2025-02-30', 'month=2025-12&page=0',
            'month=2025-12&date_from=2025-12-03&date_to=2025-12-02', 'month=2025-12&org_structure_ids[]=999'] as $query) {
            $this->get('/workdays/get-list?' . $query);
            $this->assertResponseCode(422);
        }
    }

    public function testPreviewRejectsInvalidOrUnboundedSelectionAndLeavesTablesUntouched(): void
    {
        $this->grant('attendances.calculate');
        $valid = ['month' => Fixture::MONTH, 'employee_ids' => [1]];
        foreach ([
            ['month' => ['2025-12']], ['month' => '2025-00'], ['employee_ids' => []], ['employee_ids' => '1'],
            ['employee_ids' => [0]], ['employee_ids' => [1, 99]], ['employee_ids' => [9]],
            ['org_structure_ids' => [999]], ['org_structure_ids' => [12]], ['preview' => 'garbage'],
        ] as $invalid) {
            $this->post('/workdays/analyse', array_replace($valid, $invalid));
            $this->assertResponseCode(422);
        }
        $this->post('/workdays/analyse', $valid + ['preview' => 'false']);
        $this->assertResponseCode(403);
        Configure::delete('HRM.workdayWriteEnabled');
        $this->post('/workdays/analyse', $valid + ['preview' => false]);
        $this->assertResponseCode(403);
        $this->post('/workdays/analyse', $valid + ['id' => 501, 'user_id' => 77]);
        $this->assertResponseOk();
        self::assertTrue($this->body()['data']['preview']);
        self::assertSame(1, $this->body()['data']['calculated']);
        self::assertSame(0, $this->countRows('workdays'));

        $this->post('/workdays/analyse', ['month' => Fixture::MONTH, 'org_structure_ids' => [10]]);
        $this->assertResponseOk();
        self::assertSame(2, $this->body()['data']['requested']);
        for ($id = 20; $id < 121; $id++) {
            Fixture::employee($this->db, $id);
        }
        $this->post('/workdays/analyse', ['month' => Fixture::MONTH, 'org_structure_ids' => [10]]);
        $this->assertResponseCode(422);
        self::assertSame(0, $this->countRows('workdays'));
    }

    public function testReaderRetainsDuplicateMachineTimesAndFiltersEmployeeDeletionAndBounds(): void
    {
        Fixture::logs($this->db, 1, '2025-11-30', ['23:59:59']);
        Fixture::logs($this->db, 1, '2025-12-01', [['00:00:00', 'In', 'A'], ['00:00:00', 'Out', 'B']]);
        Fixture::logs($this->db, 1, '2025-12-02', [['12:00:00', 'In', 'A', true]]);
        Fixture::logs($this->db, 2, '2025-12-02', ['13:00:00']);
        Fixture::logs($this->db, 1, '2026-01-01', [['23:59:59', 'Out', 'B', 0]]);
        Fixture::logs($this->db, 1, '2026-01-02', ['00:00:00']);
        $rows = $this->tables->get('AttendanceLogs')->find(
            'forAnalysis', employeeIds: [1], start: '2025-12-01 00:00:00', stop: '2026-01-02 00:00:00'
        )->orderByAsc('id')->enableHydration(false)->all()->toList();
        self::assertSame(['In', 'Out', 'Out'], array_column($rows, 'log_type'));
        self::assertSame(['2025-12-01 00:00:00', '2025-12-01 00:00:00', '2026-01-01 23:59:59'], array_map(
            static fn(array $row): string => $row['time_log']->format('Y-m-d H:i:s'), $rows
        ));
        self::assertSame(7, $this->countRows('attendance_logs'));
    }

    public function testWriterPreservesManualAuditsAndRollsBackJustTheEmployeeOnFailure(): void
    {
        $this->grant('attendances.calculate');
        Configure::write('HRM.workdayWriteEnabled', true);
        Fixture::logs($this->db, 1, '2025-12-31', ['21:00:00']);
        Fixture::logs($this->db, 1, '2026-01-01', ['07:00:00']);
        foreach ([
            [100, 1, '2025-12-31 00:00:00', 'Machine'],
            [101, 2, '2025-12-04 12:01:00', 'Manual'],
            [102, 2, '2025-12-03 00:00:00', 'Machine'],
            [103, 2, '2025-11-30 00:00:00', 'Machine'],
        ] as [$id, $employee, $date, $status]) {
            $this->db->insert('workdays', ['id' => $id, 'employee_id' => $employee, 'work_date' => $date, 'status' => $status]);
        }
        $this->db->execute("CREATE TRIGGER fail_employee BEFORE INSERT ON workdays WHEN NEW.employee_id = 2
            BEGIN SELECT RAISE(ABORT, 'simulated storage failure'); END");
        $request = ['month' => Fixture::MONTH, 'employee_ids' => [1, 2], 'preview' => false, 'modified_by' => 'spoof'];
        $this->post('/workdays/analyse', $request);
        $this->assertResponseOk();
        self::assertSame(1, $this->body()['data']['calculated']);
        self::assertSame(1, $this->body()['data']['skipped']);
        $this->assertResponseNotContains('simulated storage failure');
        self::assertNull($this->stored(102)['is_deleted']);
        self::assertSame(1, $this->stored(100)['is_deleted']);

        $this->db->execute('DROP TRIGGER fail_employee');
        foreach ([0, 1] as $attempt) {
            $this->post('/workdays/analyse', $request);
            $this->assertResponseOk();
            self::assertSame(2, $this->body()['data']['calculated']);
            $row = $this->db->execute(
                'SELECT * FROM workdays WHERE employee_id = 1 AND is_deleted = 0'
            )->fetch('assoc');
            self::assertSame('42', $row['created_by']);
            self::assertSame('42', $row['modified_by']);
            self::assertSame('2026-01-01 07:00:00', $row['out_time_root']);
            self::assertSame('2025-12-31 00:00:00', $row['work_date']);
            self::assertSame(1, $this->countRows('workdays', ['employee_id' => 1, 'is_deleted' => 0]));
        }
        self::assertNull($this->stored(101)['is_deleted']);
        self::assertNull($this->stored(101)['modified_by']);
        self::assertNull($this->stored(103)['is_deleted']);
        self::assertSame(0, $this->countRows('workdays', [
            'employee_id' => 2, 'work_date' => '2025-12-04 00:00:00', 'is_deleted' => 0,
        ]));
    }

    public function testWriterPreservesMachineRowsIfEmployeeWasArchivedAfterSelection(): void
    {
        Configure::write('HRM.workdayWriteEnabled', true);
        $this->db->insert('workdays', [
            'id' => 1, 'employee_id' => 1, 'work_date' => '2025-12-31 00:00:00',
            'status' => 'Machine', 'is_deleted' => 0,
        ]);
        $this->tables->get('AttendanceLogs')->getEventManager()->on('Model.beforeFind', function (): void {
            $this->db->update('employees', ['is_deleted' => 1], ['id' => 1]);
        });
        $result = (new WorkdayAnalysisService($this->tables))->analyse(Fixture::MONTH, [1], 42, false);
        self::assertSame(0, $result['calculated']);
        self::assertSame(1, $result['skipped']);
        self::assertSame(0, $this->stored(1)['is_deleted']);
        self::assertSame(1, $this->countRows('workdays', ['employee_id' => 1]));
    }

    public function testDutyFlagsAndCommandExitStatusOnIsolatedDatasource(): void
    {
        $this->db->insert('duty_types', ['id' => 1, 'period_mask' => 4]);
        $this->db->insert('employee_duties', ['employee_id' => 1, 'duty_date' => '2025-12-01', 'status' => 'Approved', 'duty_type_id' => 1]);
        $this->db->insert('duty_rests', ['employee_id' => 1, 'rest_date' => '2025-12-02', 'status' => 'Approved']);
        Configure::write('HRM.dutyCreditEnabled', true);
        $service = new WorkdayAnalysisService($this->tables);
        $off = $service->analyse(Fixture::MONTH, [1], 42, true)['details'][0];
        self::assertSame(0, $off['duty_summary']['approved_duties']);
        Configure::write('HRM.dutyAnalysisEnabled', true);
        $on = $service->analyse(Fixture::MONTH, [1], 42, true)['details'][0];
        self::assertSame(1, $on['duty_summary']['approved_duties']);
        self::assertSame(1, $on['duty_summary']['approved_night_duties']);
        self::assertSame(1, $on['duty_summary']['approved_rests']);
        self::assertSame($off['message'], $on['message']);

        Fixture::employee($this->db, 3, grade: null);
        $command = (new AnalyseWorkdaysCommand())->setTableLocator($this->tables);
        $io = $this->createMock(ConsoleIo::class);
        $options = ['employee-id' => '1', 'user-id' => '42', 'preview' => true];
        self::assertSame(0, $command->execute(new Arguments([Fixture::MONTH], $options, ['month']), $io));
        self::assertSame(0, $command->execute(new Arguments(
            [Fixture::MONTH], ['user-id' => '4294967296'] + $options, ['month']
        ), $io));
        foreach ([
            ['employee-id' => '3'], ['employee-id' => 'bad'], ['preview' => false], ['user-id' => '0'],
        ] as $invalid) {
            self::assertSame(1, $command->execute(new Arguments([Fixture::MONTH], $invalid + $options, ['month']), $io));
        }
        Configure::delete('HRM.workdayWriteEnabled');
        self::assertSame(1, $command->execute(new Arguments(
            [Fixture::MONTH], ['preview' => false] + $options, ['month']
        ), $io));
        self::assertSame(0, $this->countRows('workdays'));
    }

    private function stored(int $id): array
    {
        return $this->db->selectQuery()->from('workdays')->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function countRows(string $table, array $where = []): int
    {
        return (int)$this->db->selectQuery()->from($table)->select(['total' => 'COUNT(*)'])
            ->where($where)->execute()->fetch('assoc')['total'];
    }

    private function grant(string $code): void
    {
        $this->db->insert('permissions', ['code' => $code]);
        $permission = $this->db->selectQuery()->from('permissions')->select('id')->where(['code' => $code])
            ->execute()->fetch('assoc');
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $permission['id'], 'is_allowed' => 1]);
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}

final class WorkdayTestApplication extends Application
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
