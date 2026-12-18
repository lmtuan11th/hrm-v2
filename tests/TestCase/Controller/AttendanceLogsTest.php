<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Table\AttCheckInOutTable;
use App\Service\AttendanceLogSyncService;
use App\Service\WorkdayAnalysisService;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Database\Type\DateTimeType;
use Cake\Database\TypeFactory;
use Cake\Database\TypeInterface;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use Closure;
use Psr\Log\AbstractLogger;
use Stringable;

final class AttendanceLogsTest extends TestCase
{
    use IntegrationTestTrait;

    private const BASE = '/attendance-logs/';
    private const SYNC = self::BASE . 'sync-attendance-log';
    private const RANGE = ['date_from' => '2025-12-01', 'date_to' => '2025-12-02'];
    private const MANUAL = ['employee_id' => 1, 'log_type' => 'In', 'time_log' => '2025-12-01 21:10:00'];
    private Connection $db;
    private Connection $source;
    private TableLocator $tables;
    private string $timezone;
    private TypeInterface $datetimeType;
    private array $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->timezone = date_default_timezone_get();
        $this->settings = Configure::read('HRM') ?? [];
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        // The shared datetime type captures the timezone at construction, before this fixture may run.
        $this->datetimeType = TypeFactory::build('datetime');
        TypeFactory::set('datetime', new DateTimeType('datetime'));
        Configure::write('HRM.attendanceLogDevices', [
            ['serial' => 'D1', 'location_id' => 1],
            ['serial' => 'D2', 'location_id' => 2],
        ]);
        Configure::write('HRM.attendanceLogTimezone', 'Asia/Ho_Chi_Minh');
        Configure::write('HRM.attendanceLogSourceId', '');
        [$this->db, $this->tables] = TimesheetFixture::environment();
        $this->source = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        $this->tables->setConfig('AttCheckInOut', ['connection' => $this->source]);
        $this->source->execute('CREATE TABLE CHECKINOUT (event INTEGER PRIMARY KEY, USERID INTEGER, CHECKTIME TEXT, CHECKTYPE TEXT, sn TEXT)');
        $this->source->execute('CREATE TABLE USERINFO (USERID INTEGER PRIMARY KEY, Badgenumber TEXT)');
        foreach ([1 => '0001', 2 => '1', 3 => 'missing'] as $id => $badge) {
            $this->source->insert('USERINFO', ['USERID' => $id, 'Badgenumber' => $badge]);
        }
        foreach ([1, 2] as $id) {
            $this->db->insert('locations', ['id' => $id, 'location_name' => 'Cơ sở ' . $id, 'code' => 'L' . $id]);
        }
        WorkdayFixture::employee($this->db, 1, ['card_code' => '0001', 'location_id' => 1]);
        WorkdayFixture::employee($this->db, 2, ['card_code' => '1', 'org_structure_id' => 12], org: 12);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'unused', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $this->tables]);
        $this->session(['Auth' => ['id' => 42]]);
        $this->enableCsrfToken();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
        TypeFactory::set('datetime', $this->datetimeType);
        Configure::delete('HRM');
        Configure::write('HRM', $this->settings);
        parent::tearDown();
    }

    private function grant(string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = 'attendance_logs.' . $action;
            $this->db->insert('permissions', ['code' => $code, 'name' => $code, 'module' => 'attendance_logs']);
            $this->db->insert('user_permissions', [
                'user_id' => 42, 'permission_id' => $this->db->execute('SELECT MAX(id) FROM permissions')->fetch()[0],
                'is_allowed' => 1,
            ]);
        }
    }

    private function punch(string $time, string $type = 'I', string $serial = 'D1', int $user = 1): void
    {
        $this->source->insert('CHECKINOUT', ['USERID' => $user, 'CHECKTIME' => $time, 'CHECKTYPE' => $type, 'sn' => $serial]);
    }

    private function jsonResult(int $status = 200): array
    {
        $body = (string)$this->_response->getBody();
        self::assertSame($status, $this->_response->getStatusCode(), substr(strip_tags($body), 0, 320));

        return json_decode($body, true, flags: JSON_THROW_ON_ERROR);
    }

    public function testManualAndFilters(): void
    {
        $this->grant('view', 'create', 'edit', 'delete');
        $this->post(self::BASE . 'add', self::MANUAL + ['code' => 'SQL:BAD', 'card_code' => 'bad', 'is_deleted' => 1]);
        $id = $this->jsonResult()['data']['id'];
        $this->put(self::BASE . 'edit/' . $id, ['description' => 'Kiểm tra', 'log_type' => 'Out']);
        $this->jsonResult();
        $this->get(self::BASE . 'view/' . $id);
        $row = $this->jsonResult()['data'];
        self::assertSame('manual', $row['origin']);
        self::assertSame('0001', $row['card_code']);
        self::assertSame('Out', $row['log_type']);
        self::assertSame('42', (string)$row['modified_by']);
        self::assertSame(self::MANUAL['time_log'], $row['time_log']);
        $this->get(self::BASE . 'get-list?employee_id=1&date_from=2025-12-01&org_structure_ids[]=11&keyword=0001&origin=manual');
        self::assertSame(1, $this->jsonResult()['total']);
        foreach (['employee_id=2', 'org_structure_ids[]=12', 'date_to=2025-11-30', 'origin=legacy'] as $filter) {
            $this->get(self::BASE . 'get-list?' . $filter);
            self::assertSame(0, $this->jsonResult()['total']);
        }
        $this->delete(self::BASE . 'delete/' . $id);
        $this->jsonResult();
        $this->get(self::BASE . 'view/' . $id);
        $this->jsonResult(404);
        self::assertSame(1, (int)$this->db->execute('SELECT is_deleted FROM attendance_logs')->fetch()[0]);
    }

    public function testSync(): void
    {
        $this->grant('view', 'sync', 'edit', 'delete');
        $this->punch('2025-11-30 23:59:59');
        $this->punch('2025-12-01 00:00:00');
        $this->punch('2025-12-01 21:00:00');
        $this->punch('2025-12-01 21:00:00', 'O');
        $this->punch('2025-12-01 21:00:00', 'In', 'D2');
        $this->punch('2025-12-02 06:00:00', 'O');
        $this->punch('2025-12-02 23:59:59.9999999', 'Out');
        $this->punch('2025-12-03 00:00:00');
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult()['data'];
        self::assertSame(6, $stats['read']);
        self::assertSame(5, $stats['inserted']);
        self::assertSame(1, $stats['existing']);
        $this->get(self::BASE . 'get-list?origin=machine');
        $rows = $this->jsonResult()['data'];
        self::assertSame('2025-12-02 23:59:59', $rows[0]['time_log']);
        self::assertSame('Out', $rows[0]['log_type']);
        self::assertSame('In', $rows[2]['log_type']);
        self::assertSame('0001', $rows[0]['card_code']);
        $this->put(self::BASE . 'edit/' . $rows[0]['id'], ['description' => 'bad']);
        $this->jsonResult(409);
        $this->delete(self::BASE . 'delete/' . $rows[0]['id']);
        $this->jsonResult();
        $this->punch('2025-12-02 07:00:00');
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult()['data'];
        self::assertSame(1, $stats['inserted']);
        self::assertSame(6, $stats['existing']);
        $this->get(self::BASE . 'get-list');
        self::assertSame(5, $this->jsonResult()['total']);
    }

    public function testPermissionsAndPage(): void
    {
        $this->get(self::BASE . 'get-list');
        $this->assertResponseCode(403);
        $this->grant('view');
        $this->get('/attendance-logs');
        $this->assertResponseOk();
        $this->assertResponseContains('id="pageAttendanceLogs"');
        $this->assertResponseContains('href="/attendance-logs"');
        $this->assertResponseNotContains('data-open-sync');
        $this->post(self::SYNC, self::RANGE);
        $this->assertResponseCode(403);
        $this->post(self::BASE . 'add', self::MANUAL);
        $this->assertResponseCode(403);
        $this->put(self::BASE . 'edit/1', self::MANUAL);
        $this->assertResponseCode(403);
        $this->delete(self::BASE . 'delete/1');
        $this->assertResponseCode(403);
        $this->get(self::BASE . 'get-options');
        self::assertCount(2, $this->jsonResult()['data']['devices']);
        $this->get(self::BASE . 'lookup?keyword=WD-1');
        self::assertCount(1, $this->jsonResult()['data']);
        $this->grant('sync');
        $this->get('/attendance-logs');
        $this->assertResponseContains('data-open-sync');
        $this->get(self::SYNC);
        $this->assertResponseCode(405);
    }

    public function testRangeScopeAndInputValidation(): void
    {
        $this->grant('view', 'sync', 'create');
        foreach (
            [
            ['employee_id' => 99], ['employee_id' => [1]], ['log_type' => 'other'], ['time_log' => '2025-02-30 09:00:00'],
            ['time_log' => '2025-12-01 24:00:00'], ['time_log' => ''], ['description' => str_repeat('a', 101)],
            ] as $bad
        ) {
            $this->post(self::BASE . 'add', $bad + self::MANUAL);
            $this->jsonResult(422);
        }
        foreach (
            [
            ['date_from' => ''], ['date_to' => '2026-01-01'], ['date_to' => '2025-11-30'], ['employee_id' => 0],
            ['org_structure_ids' => [999]], ['machine_no' => 'missing'], ['location_id' => 999], ['extra' => true],
            ] as $bad
        ) {
            $this->post(self::SYNC, $bad + self::RANGE);
            $this->jsonResult(422);
        }
        $this->punch('2025-12-01 21:00:00');
        $this->punch('2025-12-02 06:00:00', 'O', 'D2');
        $this->punch('2025-12-02 07:00:00', 'I', 'D1', 2);
        foreach (
            [['employee_id' => 99], ['employee_id' => 1, 'org_structure_ids' => [12]],
            ['location_id' => 2, 'machine_no' => 'D1']] as $empty
        ) {
            $this->post(self::SYNC, $empty + self::RANGE);
            self::assertSame(0, $this->jsonResult()['data']['read']);
        }
        $this->post(self::SYNC, self::RANGE + ['employee_id' => 1, 'machine_no' => 'D2']);
        self::assertSame(1, $this->jsonResult()['data']['read']);
        $this->post(self::SYNC, self::RANGE + ['org_structure_ids' => [11], 'location_id' => 1]);
        $stats = $this->jsonResult()['data'];
        self::assertSame(1, $stats['inserted']);
        self::assertSame(1, $stats['filtered']);
        Configure::write('HRM.attendanceLogTimezone', '');
        $this->post(self::SYNC, self::RANGE);
        $this->jsonResult(422);
    }

    public function testAmbiguousHistoryAndUnknownInputs(): void
    {
        $this->grant('view', 'sync');
        WorkdayFixture::employee($this->db, 3, ['card_code' => '0001', 'location_id' => 1]);
        $this->db->update('work_histories', ['location_id' => 1], ['employee_id' => 1]);
        $this->db->update('work_histories', ['location_id' => 2], ['employee_id' => 3]);
        $this->db->update('employees', ['date_quit' => '2025-12-02 00:00:00'], ['id' => 2]);
        $this->punch('2025-12-01 21:00:00', 'I', 'D2');
        $this->punch('2025-12-01 22:00:00', 'I', 'D1', 2);
        $this->punch('2025-12-02 01:00:00', 'I', 'D1', 2);
        $this->punch('2025-12-01 21:00:00', 'I', 'D1', 3);
        $this->punch('2025-12-01 21:00:00', 'I', 'unknown');
        $this->punch('2025-12-01 21:00:00', '?');
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult()['data'];
        self::assertSame('partial', $stats['status']);
        self::assertSame(2, $stats['inserted']);
        self::assertSame(2, $stats['unknown_employee']);
        self::assertSame(1, $stats['unknown_device']);
        self::assertSame(1, $stats['invalid']);
        $this->get(self::BASE . 'get-list?sort_by=time_log&sort_dir=asc');
        self::assertSame([3, 2], array_column($this->jsonResult()['data'], 'employee_id'));
        $this->db->update('work_histories', ['location_id' => 2], ['employee_id' => 1]);
        $this->post(self::SYNC, self::RANGE + ['employee_id' => 1]);
        self::assertSame(1, $this->jsonResult()['data']['ambiguous_employee']);
    }

    public function testLegacyRowsManualEditsAndCalculatedDayProtection(): void
    {
        $this->grant('view', 'create', 'edit', 'delete', 'sync');
        $this->post(self::BASE . 'add', self::MANUAL);
        $id = $this->jsonResult()['data']['id'];
        $this->put(self::BASE . 'edit/' . $id, ['description' => 'Bổ sung']);
        $this->jsonResult();
        $this->db->insert('attendance_logs', self::MANUAL + ['machine_no' => 'D1']);
        $this->punch(self::MANUAL['time_log']);
        $this->punch(self::MANUAL['time_log'], 'I', 'D2');
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult()['data'];
        self::assertSame(1, $stats['existing']);
        self::assertSame(1, $stats['inserted']);
        $this->get(self::BASE . 'view/' . $id);
        self::assertSame('Bổ sung', $this->jsonResult()['data']['description']);
        $this->db->insert('attendances', ['id' => 1, 'employee_id' => 1]);
        $this->db->insert('attendance_items', ['attendance_id' => 1, 'attendance_date' => '2025-11-30 00:00:00']);
        $this->delete(self::BASE . 'delete/' . $id);
        $this->jsonResult(409);
        $this->put(self::BASE . 'edit/' . $id, ['employee_id' => 2]);
        $this->jsonResult(409);
    }

    public function testSourceIdAcrossServiceAndHttpAndSourceFailure(): void
    {
        self::assertSame('attlog', AttCheckInOutTable::defaultConnectionName());
        $this->grant('view', 'sync');
        Configure::write('HRM.attendanceLogSourceId', 'event');
        $this->punch('2025-12-01 08:00:00');
        $service = new AttendanceLogSyncService($this->tables->get('AttendanceLogs'), $this->tables);
        self::assertSame(1, $service->sync(self::RANGE, 42)['inserted']);
        $this->source->update('CHECKINOUT', ['CHECKTIME' => '2025-12-01 08:03:00'], ['event' => 1]);
        $this->post(self::SYNC, self::RANGE);
        self::assertSame(1, $this->jsonResult()['data']['existing']);
        $this->source->execute('DROP TABLE USERINFO');
        $this->post(self::SYNC, self::RANGE);
        $result = $this->jsonResult(409);
        self::assertSame('failed', $result['data']['status']);
        self::assertSame('source', $result['data']['error_stage']);
        self::assertStringNotContainsString('USERINFO', json_encode($result));
        self::assertSame('2025-12-01 08:00:00', $this->db->execute('SELECT time_log FROM attendance_logs')->fetch()[0]);
    }

    public function testBatchRollbackPagingAndBoundedReads(): void
    {
        $this->grant('view', 'sync');
        for ($i = 0; $i < 502; $i++) {
            $this->punch(sprintf('2025-12-01 08:%02d:%02d', intdiv($i, 60), $i % 60));
        }
        $this->db->execute("CREATE TRIGGER reject_log BEFORE INSERT ON attendance_logs
            WHEN NEW.time_log = '2025-12-01 08:08:21' BEGIN SELECT RAISE(ABORT, 'synthetic'); END");
        $logger = new class extends AbstractLogger {
            public int $lookups = 0;

            public function log($level, string|Stringable $message, array $context = []): void
            {
                if (preg_match('/FROM (employees|work_histories|attendance_logs)\b/i', (string)$message)) {
                    $this->lookups++;
                }
            }
        };
        $this->db->getDriver()->setLogger($logger);
        $this->db->getDriver()->enableQueryLogging();
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult(409)['data'];
        self::assertSame('partial', $stats['status']);
        self::assertSame(500, $stats['inserted']);
        self::assertSame(2, $stats['failed']);
        self::assertSame(6, $logger->lookups);
        $this->get(self::BASE . 'get-list?page=5');
        $list = $this->jsonResult();
        self::assertSame(500, $list['total']);
        self::assertCount(100, $list['data']);
        $this->db->execute('DROP TRIGGER reject_log');
        $this->post(self::SYNC, self::RANGE);
        self::assertSame(2, $this->jsonResult()['data']['inserted']);
    }

    public function testInterleavedWorkerAndHttpRequestsRecheckBeforeInsert(): void
    {
        $this->grant('view', 'sync');
        $source = new class (['alias' => 'AttCheckInOut', 'connection' => $this->source]) extends AttCheckInOutTable {
            public ?Closure $afterRead = null;

            public function events(
                string $start,
                string $stop,
                ?string $badge,
                array $serials,
                string $sourceId,
            ): iterable {
                yield from parent::events($start, $stop, $badge, $serials, $sourceId);
                if ($this->afterRead) {
                    $run = $this->afterRead;
                    $this->afterRead = null;
                    $run();
                }
            }
        };
        $this->tables->set('AttCheckInOut', $source);
        $this->punch('2025-12-01 09:00:00.0000001');
        $this->punch('2025-12-01 09:00:00.0000002');
        $worker = new AttendanceLogSyncService($this->tables->get('AttendanceLogs'), $this->tables);
        $source->afterRead = function () use ($worker): void {
            self::assertSame(2, $worker->sync(self::RANGE, 42)['inserted']);
        };
        $this->post(self::SYNC, self::RANGE);
        $stats = $this->jsonResult()['data'];
        self::assertSame(0, $stats['inserted']);
        self::assertSame(2, $stats['existing']);
        self::assertSame(2, $this->tables->get('AttendanceLogs')->find()->count());
    }

    public function testNightShiftRequiresSeparateWorkdayAnalysis(): void
    {
        $this->grant('view', 'sync');
        WorkdayFixture::roster($this->db, 1, 2, 'Daily', '2025-12-01 00:00:00');
        $this->punch('2025-12-01 22:00:00');
        $this->punch('2025-12-02 06:00:00', 'O');
        $this->post(self::SYNC, self::RANGE);
        self::assertSame(2, $this->jsonResult()['data']['inserted']);
        foreach (['workdays', 'attendances', 'attendance_items'] as $table) {
            self::assertSame(0, (int)$this->db->execute("SELECT COUNT(*) FROM $table")->fetch()[0]);
        }
        Configure::write('HRM.workdayWriteEnabled', true);
        $analysis = (new WorkdayAnalysisService($this->tables))->analyse('2025-12', [1], 42, false);
        self::assertSame(1, $analysis['calculated']);
        $shift = $this->db->execute('SELECT in_time, out_time FROM workdays ORDER BY work_date LIMIT 1')->fetch('assoc');
        self::assertSame('2025-12-01 22:00:00', $shift['in_time']);
        self::assertSame('2025-12-02 06:00:00', $shift['out_time']);
    }
}
