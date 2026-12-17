<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\AttendanceSymbolService;
use App\Service\Report\AttendanceTimesheetReportService;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class AttendanceSymbolsTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private const PATH = '/attendance-symbols/';
    private const INPUT = [
        'rule_key' => 'CustomRule',
        'code' => 'x',
        'category' => 'Thử',
        'label' => 'Ký hiệu thử',
        'work_days' => '1.234567',
        'holiday_days' => 0,
        'leave_days' => '0',
        'holiday_work_days' => '0.000001',
        'sort_order' => 0,
        'date_effective' => '2090-01-01',
        'date_expiry' => null,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = TimesheetFixture::environment();
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'unused', 'full_name' => 'Fixture', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(array $actions = ['view', 'create', 'edit', 'delete']): void
    {
        foreach ($actions as $key => $action) {
            $this->db->insert('permissions', [
                'id' => $key + 1, 'code' => 'attendance_symbols.' . $action, 'name' => $action, 'module' => 'symbols',
            ]);
            $this->db->insert('user_permissions', ['permission_id' => $key + 1, 'user_id' => 42, 'is_allowed' => 1]);
        }
    }

    private function data(string $path): array
    {
        $this->get(self::PATH . $path);
        $this->assertResponseOk();

        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR)['data'];
    }

    public function testAuthorizationAndOverride(): void
    {
        $this->get(self::PATH . 'get-list');
        $this->assertResponseCode(403);
        $this->grant(['view', 'create']);
        $this->get('/reports/get-attendance-timesheet-legend');
        $this->assertResponseCode(403);
        $this->post(self::PATH . 'create-next-version/9', self::INPUT);
        $this->assertResponseCode(403);
        $this->put(self::PATH . 'edit/9', ['label' => 'test']);
        $this->assertResponseCode(403);
        $this->delete(self::PATH . 'delete/9');
        $this->assertResponseCode(403);
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'name' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 42]);
        $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => 2]);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->post(self::PATH . 'add', self::INPUT);
        $this->assertResponseCode(403);
    }

    public function testFutureCrudAndStaleClient(): void
    {
        $this->grant();
        $this->get('/attendance-symbols');
        $this->assertResponseOk();
        $this->assertResponseContains('gridAttendanceSymbols');
        $this->post(self::PATH . 'add', self::INPUT + ['created_by' => 'fake', 'is_deleted' => 1, 'id' => 600]);
        $this->assertResponseOk();
        $rows = $this->data('get-list?status=future&keyword=Custom&effective_on=2090-01-01');
        self::assertCount(1, $rows);
        $id = $rows[0]['id'];
        self::assertNotSame(600, $id);
        $row = $this->data('view/' . $id);
        self::assertFalse($row['supported']);
        self::assertSame('1.234567', $row['work_days']);
        self::assertSame('0.000001', $row['holiday_work_days']);
        self::assertSame(0, $row['sort_order']);
        $this->put(self::PATH . 'edit/' . $id, ['rule_key' => 'Work']);
        $this->assertResponseCode(422);
        $this->put(self::PATH . 'edit/' . $id, ['modified_by' => 'fake']);
        $this->assertResponseCode(400);
        $this->put(self::PATH . 'edit/' . $id, ['code' => 'Z', 'revision' => $row['revision']]);
        $this->assertResponseOk();
        $this->put(self::PATH . 'edit/' . $id, ['code' => 'ZZ', 'revision' => $row['revision']]);
        $this->assertResponseCode(409);
        $this->delete(self::PATH . 'delete/' . $id);
        $this->assertResponseOk();
        $this->get(self::PATH . 'view/' . $id);
        $this->assertResponseCode(404);
        $stored = $this->db->execute("SELECT * FROM attendance_symbols WHERE id = $id")->fetch('assoc');
        self::assertSame('tester', $stored['created_by']);
        self::assertSame('tester', $stored['modified_by']);
        self::assertSame('Z', $stored['code']);
        self::assertEquals(1, $stored['is_deleted']);
        self::assertNotEmpty($stored['modified']);
        $this->post(self::PATH . 'add', self::INPUT);
        $this->assertResponseCode(409);
    }

    public function testValidationAndProtectedHistory(): void
    {
        $this->grant();
        foreach (
            [
            ['work_days' => -1], ['work_days' => '0.1234567'], ['work_days' => '10000'], ['code' => 'OFF'],
            ['date_effective' => '2090-02-30'], ['date_effective' => '2000-01-01'], ['date_expiry' => '2089-12-31'],
            ['label' => ' '], ['date_effective' => null], ['category' => ['foo']],
            ] as $override
        ) {
            $this->post(self::PATH . 'add', $override + self::INPUT);
            $this->assertResponseCode(422);
        }
        $this->put(self::PATH . 'edit/9', ['label' => 'Changed']);
        $this->assertResponseCode(409);
        $this->delete(self::PATH . 'delete/9');
        $this->assertResponseCode(409);
        $this->post(self::PATH . 'add', ['code' => 'X'] + self::INPUT);
        $this->assertResponseCode(409);
        $this->post(self::PATH . 'add', ['rule_key' => 'Work'] + self::INPUT);
        $this->assertResponseCode(409);
        self::assertCount(48, $this->data('get-list?status=current'));
    }

    public function testSplitRollbackAndHistoricalStability(): void
    {
        $this->grant();
        TimesheetFixture::populate($this->db, 1);
        $service = new AttendanceTimesheetReportService($this->db);
        $before = $service->build(['attendance_month' => '2025-12']);
        $next = ['date_effective' => '2090-01-01', 'work_days' => '1.500000'];
        $this->post(self::PATH . 'create-next-version/9', $next + ['code' => 'P']);
        $this->assertResponseCode(409);
        self::assertNull($this->data('view/9')['date_expiry']);
        $this->post(self::PATH . 'create-next-version/9', $next + ['date_expiry' => '2089-01-01']);
        $this->assertResponseCode(422);
        self::assertNull($this->data('view/9')['date_expiry']);
        $this->post(self::PATH . 'create-next-version/9', $next + ['code' => 'W']);
        $this->assertResponseOk();
        self::assertSame('2089-12-31', $this->data('view/9')['date_expiry']);
        $this->post(self::PATH . 'create-next-version/9', $next);
        $this->assertResponseCode(409);
        $catalog = new AttendanceSymbolService($this->db);
        self::assertSame('X', $catalog->getByRuleKey('Work', '2089-12-31')['code']);
        self::assertSame('W', $catalog->getByRuleKey('Work', '2090-01-01')['code']);
        self::assertNull($catalog->getByCode('X', '2090-01-01'));
        $after = $service->build(['attendance_month' => '2025-12']);
        self::assertSame($before['groups'], $after['groups']);
        self::assertSame($before['grand_total'], $after['grand_total']);
    }
}
