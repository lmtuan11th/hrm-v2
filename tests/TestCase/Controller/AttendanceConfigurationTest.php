<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Application;
use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

final class AttendanceConfigurationTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('PDO SQLite is required for this isolated fixture.');
        }
        $days = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
        $roster = array_map(static fn(string $day): string => $day . '_shift_id INTEGER', $days);
        $orgRoster = array_merge(...array_map(static fn(string $day): array => [$day . '_shift_id1 INTEGER', $day . '_shift_id2 INTEGER'], $days));
        $this->db = new Connection(['driver' => new Sqlite(['database' => ':memory:'])]);
        foreach ([
            'att_grade_types' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'att_grade_name TEXT',
                'std_work_day TEXT',
                'w_from INTEGER',
                'w_end INTEGER',
                'ot_from INTEGER',
                'ot_end INTEGER',
                'l_from INTEGER',
                'l_end INTEGER',
                'w_closed INTEGER',
                'w_deposit INTEGER',
                'method_count_type TEXT',
                'min_work_day TEXT',
                'tracking_method_type TEXT',
                'is_overtime BOOLEAN',
                'annual_leave_on_year TEXT',
                'annual_seniority_year TEXT',
                'annual_seniority_type TEXT',
                'annual_leave_formula TEXT',
                'is_annual_probation BOOLEAN',
                'annual_is_advance BOOLEAN',
                'annual_advance_no TEXT',
                'shift_monday_id INTEGER',
                'shift_tuesday_id INTEGER',
                'shift_wednesday_id INTEGER',
                'shift_thursday_id INTEGER',
                'shift_friday_id INTEGER',
                'shift_saturday_id INTEGER',
                'shift_sunday_id INTEGER',
                'late_min_formular TEXT',
                'early_min_formular TEXT',
                'miss_in_out_leave_id INTEGER',
                'pregnant_leave_id INTEGER',
                'business_leave_id INTEGER',
                'holiday_leave_id INTEGER',
                'night_shift_formular TEXT',
                'paid_work_day_formula TEXT',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
            ]),
            'shifts' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'statistic_code TEXT',
                'shift_name TEXT',
                'work_hours TEXT',
                'paid_hours TEXT',
                'time_start DATETIME',
                'time_end DATETIME',
                'before_hours TEXT',
                'after_hours TEXT',
                'break_time_start DATETIME',
                'break_time_end DATETIME',
                'is_night_shift BOOLEAN',
                'night_shift_start DATETIME',
                'night_shift_end DATETIME',
                'first_half_as_full BOOLEAN',
                'color_shift TEXT',
                'pregnancy_type TEXT',
                'pregnancy_priority BOOLEAN',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
            ]),
            'att_grades' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT',
                'employee_id INTEGER',
                'att_grade_type_id INTEGER',
                'date_effective DATETIME',
                'description TEXT',
                'created_by TEXT',
                'modified_by TEXT',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN DEFAULT 0',
            ]),
            'leave_types' => implode(', ', [
                'id INTEGER PRIMARY KEY',
                'code TEXT NOT NULL',
                'name TEXT NOT NULL',
                'leave_type TEXT',
                'max_per_time TEXT',
                'max_per_year TEXT',
                'ins_doc_type TEXT',
                'company_rate TEXT',
                'insurance_rate TEXT',
                'remove_holiday BOOLEAN NOT NULL DEFAULT 0',
                'is_not_show_portal BOOLEAN NOT NULL DEFAULT 0',
                'description TEXT',
                'created_by INTEGER',
                'modified_by INTEGER',
                'created DATETIME',
                'modified DATETIME',
                'is_deleted BOOLEAN NOT NULL DEFAULT 0',
            ]),
            'employees' => 'id INTEGER PRIMARY KEY, code TEXT, employee_name TEXT, date_quit DATETIME, is_deleted BOOLEAN',
            'work_histories' => 'id INTEGER PRIMARY KEY, employee_id INTEGER, att_grade_type_id INTEGER, is_deleted BOOLEAN',
            'rosters' => 'id INTEGER PRIMARY KEY, is_deleted BOOLEAN, ' . implode(', ', $roster),
            'org_rosters' => 'id INTEGER PRIMARY KEY, is_deleted BOOLEAN, ' . implode(', ', $orgRoster),
            'workdays' => 'id INTEGER PRIMARY KEY, shift_id INTEGER, leave_type_id INTEGER, is_deleted BOOLEAN',
            'leave_days' => 'id INTEGER PRIMARY KEY, leave_type_id INTEGER, is_deleted BOOLEAN',
            'attendances' => 'id INTEGER PRIMARY KEY, is_deleted BOOLEAN, leave_type_id1 INTEGER, leave_type_id2 INTEGER, '
                . 'leave_type_id3 INTEGER, leave_type_id4 INTEGER, leave_type_id5 INTEGER, leave_type_id6 INTEGER',
            'attendance_items' => 'id INTEGER PRIMARY KEY, paid_work_day_formula_result NUMERIC, is_deleted BOOLEAN, leave_type_id1 INTEGER, leave_type_id2 INTEGER, leave_type_id3 INTEGER',
            'users' => 'id INTEGER PRIMARY KEY, is_active BOOLEAN, employee_id INTEGER',
            'roles' => 'id INTEGER PRIMARY KEY, code TEXT, is_active BOOLEAN',
            'permissions' => 'id INTEGER PRIMARY KEY, code TEXT',
            'user_roles' => 'user_id INTEGER, role_id INTEGER',
            'user_permissions' => 'user_id INTEGER, permission_id INTEGER, is_allowed BOOLEAN',
            'role_permissions' => 'role_id INTEGER, permission_id INTEGER',
        ] as $table => $columns) {
            $this->db->execute("CREATE TABLE $table ($columns)");
        }
        $this->db->insert('users', ['id' => 19, 'is_active' => 1]);
        $this->db->insert('employees', ['id' => 4, 'code' => 'NV04', 'employee_name' => 'Nhân viên mẫu']);
        $this->db->insert('employees', ['id' => 5, 'code' => 'NV05', 'employee_name' => 'Nhân viên đã xóa', 'is_deleted' => 1]);
        $this->db->insert('shifts', [
            'id' => 11, 'code' => 'NGAY', 'shift_name' => 'Ca ngày', 'time_start' => '1999-12-31 08:00:07',
            'time_end' => '1999-12-31 17:00:00', 'is_night_shift' => 0, 'is_deleted' => null,
        ]);
        $this->db->insert('leave_types', ['id' => 13, 'code' => 'LT', 'name' => 'Nghỉ theo mẫu']);
        $this->db->insert('att_grade_types', [
            'id' => 15, 'code' => 'IN', 'att_grade_name' => 'Quẹt thẻ', 'tracking_method_type' => 'InOut', 'is_deleted' => null,
        ]);
        $this->db->insert('att_grade_types', [
            'id' => 16, 'code' => 'OLD', 'att_grade_name' => 'Đã lưu từ trước', 'is_deleted' => 1,
        ]);
        $tables = (new TableLocator())->allowFallbackClass(false);
        foreach (['AttGradeTypes', 'AttGrades', 'Shifts', 'LeaveTypes', 'Employees', 'Users', 'UserRoles', 'UserPermissions'] as $alias) {
            $tables->setConfig($alias, ['connection' => $this->db]);
        }
        $this->configApplication(AttendanceConfigurationTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 19]]);
        $this->enableCsrfToken();
    }

    public function testRoutesAndPermissions(): void
    {
        foreach ([
            'att-grade-types' => 'att_grade_types', 'shifts' => 'shifts',
            'att-grades' => 'att_grades', 'leave-types' => 'leave_types',
        ] as $path => $prefix) {
            $url = '/' . $path;
            $this->get($url . '/get-list');
            $this->assertResponseCode(403);
            $this->grant($prefix, 'view');
            $this->get($url);
            $this->assertResponseOk();
            $this->assertResponseNotContains('data-crud-action="add"');
            $this->get($url . '/get-list');
            $this->assertResponseOk();
            $this->get($url . '/get-list?keyword=M%26');
            $this->assertResponseOk();
            self::assertSame([], $this->body()['data']);
            $this->post($url . '/add', ['code' => 'NEW']);
            $this->assertResponseCode(403);
            $this->put($url . '/edit/1', ['description' => '']);
            $this->assertResponseCode(403);
            $this->delete($url . '/delete/1');
            $this->assertResponseCode(403);
        }
        $this->get('/employees/lookup?context=att-grades&keyword=NV04');
        $this->assertResponseOk();
        self::assertSame([4], array_column($this->body()['data'], 'id'));
        $this->get('/employees/lookup?context=att-grades&keyword=NV05');
        $this->assertResponseOk();
        self::assertSame([], $this->body()['data']);
    }

    public function testAttGradeTypeOptionsAndHistoricalReferences(): void
    {
        $this->grant('att_grade_types', 'view', 'create', 'edit', 'delete');
        $this->get('/att-grade-types/get-options');
        $this->assertResponseOk();
        self::assertSame([11], array_column($this->body()['data']['shifts'], 'id'));
        self::assertSame([13], array_column($this->body()['data']['leave_types'], 'id'));
        $input = [
            'code' => 'CONFIG', 'att_grade_name' => 'Phương thức mẫu', 'tracking_method_type' => 'NoInOut',
            'method_count_type' => 'Subtraction', 'w_from' => 26, 'w_end' => 25, 'w_deposit' => 0,
            'min_work_day' => '0.00', 'annual_leave_on_year' => '12.50', 'annual_advance_no' => null,
            'is_annual_probation' => 0, 'annual_is_advance' => 1, 'is_overtime' => false,
            'shift_monday_id' => 11, 'holiday_leave_id' => 13, 'std_work_day' => 'CountDay-CountSat',
            'id' => 99, 'created_by' => 'spoof', 'modified_by' => 'spoof', 'is_deleted' => 1,
        ];
        foreach ([
            'tracking_method_type' => 'Fake', 'w_from' => 0, 'w_end' => '1.5', 'min_work_day' => '0.001',
            'holiday_leave_id' => 1000, 'shift_monday_id' => -1, 'is_overtime' => 'yes',
        ] as $field => $bad) {
            $this->post('/att-grade-types/add', array_replace($input, [$field => $bad]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        $this->post('/att-grade-types/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $row = $this->row('att_grade_types', $id);
        self::assertNotSame(99, $id);
        self::assertSame('19', $row['created_by']);
        self::assertSame('19', $row['modified_by']);
        self::assertSame('12.50', $row['annual_leave_on_year']);
        self::assertSame('0.00', $row['min_work_day']);
        self::assertSame(0, (int)$row['is_overtime']);
        self::assertNull($row['annual_advance_no']);
        $this->post('/att-grade-types/add', $input);
        $this->assertResponseCode(409);
        self::assertSame('DUPLICATE_CODE', $this->body()['error_code']);
        $this->db->update('shifts', ['is_deleted' => 1], ['id' => 11]);
        $this->put('/att-grade-types/edit/' . $id, ['description' => 'Lưu một phần', 'annual_advance_no' => '2.10']);
        $this->assertResponseOk();
        $this->get('/att-grade-types/view/' . $id);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame(11, $data['shift_monday_id']);
        self::assertSame('Ca ngày', $data['stored_labels']['shift_monday_id']);
        self::assertSame('CountDay-CountSat', $data['std_work_day']);
        $this->put('/att-grade-types/edit/' . $id, ['shift_tuesday_id' => 11]);
        $this->assertResponseCode(422);
        $this->db->insert('att_grades', ['employee_id' => 4, 'att_grade_type_id' => $id, 'is_deleted' => null]);
        $this->delete('/att-grade-types/delete/' . $id);
        $this->assertResponseCode(409);
        $this->db->update('att_grades', ['is_deleted' => 1], ['att_grade_type_id' => $id]);
        $this->delete('/att-grade-types/delete/' . $id);
        $this->assertResponseOk();
    }

    public function testFormulaApiUsesReadPermissionAndCsrfWithoutWriting(): void
    {
        $url = '/att-grade-types/test-formula';
        $request = [
            'field' => 'paid_work_day_formula',
            'expression' => 'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)',
        ];
        $this->get('/att-grade-types/get-formula-metadata');
        $this->assertResponseCode(403);
        $this->post($url, $request);
        $this->assertResponseCode(403);
        $this->grant('att_grade_types', 'view');
        $this->get('/att-grade-types/get-formula-metadata');
        $this->assertResponseOk();
        $groups = $this->body()['data'];
        self::assertCount(6, $groups);
        self::assertCount(18, $groups['paid_work_day_formula']['variables']);
        self::assertSame([], $groups['annual_leave_formula']['functions']);
        $this->get($url);
        $this->assertResponseCode(405);
        $this->post($url, $request);
        $this->assertResponseOk();
        self::assertSame(['LateMin', 'EarlyMin', 'BasePaidDays'], $this->body()['data']['variables']);
        $values = ['LateMin' => 25, 'EarlyMin' => 0, 'BasePaidDays' => 0.9479167];
        $this->post($url, $request + ['values' => $values]);
        $this->assertResponseOk();
        self::assertSame(0, $this->body()['data']['result']);
        self::assertSame('công', $this->body()['data']['unit']);
        self::assertNull($this->row('att_grade_types', 15)['paid_work_day_formula']);
        foreach ([
            ['field' => 'danger'],
            ['expression' => 'IF(1, 0, system(1))'],
            ['expression' => 'HasTimeIn', 'values' => ['HasTimeIn' => 2]],
            ['values' => ['LateMin' => 0]],
            ['values' => $values + ['Other' => 1]],
            ['values' => 'bad'],
        ] as $invalid) {
            $this->post($url, $invalid + $request);
            $this->assertResponseCode(422);
        }
        $this->_csrfToken = false;
        $this->post($url, $request);
        $this->assertResponseCode(403);
    }

    public function testDailyFormulaValidationAndPartialEdit(): void
    {
        $this->grant('att_grade_types', 'view', 'edit');
        $expression = 'IF(LateMin > 0, 0, BasePaidDays)';
        $this->put('/att-grade-types/edit/15', ['paid_work_day_formula' => $expression]);
        $this->assertResponseOk();
        $this->get('/att-grade-types/view/15');
        self::assertSame($expression, $this->body()['data']['paid_work_day_formula']);
        foreach ([
            'paid_work_day_formula' => 'IF(1, 0, Unknown)',
            'late_min_formular' => 'EarlyMin',
            'annual_leave_formula' => 'IF(1, 2, 3)',
            'std_work_day' => '1 / 0',
            'night_shift_formular' => 'ROUND(1)',
        ] as $field => $bad) {
            $this->put('/att-grade-types/edit/15', [$field => $bad]);
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        $this->put('/att-grade-types/edit/15', ['paid_work_day_formula' => str_repeat('1', 501)]);
        $this->assertResponseCode(422);
        self::assertSame($expression, $this->row('att_grade_types', 15)['paid_work_day_formula']);
        $this->put('/att-grade-types/edit/15', ['paid_work_day_formula' => '  ']);
        $this->assertResponseOk();
        self::assertNull($this->row('att_grade_types', 15)['paid_work_day_formula']);
    }

    public function testShiftTimesAndReferenceChecks(): void
    {
        $this->grant('shifts', 'view', 'create', 'edit', 'delete');
        $this->get('/shifts/get-list?is_night_shift=0');
        $this->assertResponseOk();
        self::assertSame([11], array_column($this->body()['data'], 'id'));
        $fixture = [
            'code' => 'DEM', 'shift_name' => 'Ca đêm', 'time_start' => '22:00:17', 'time_end' => '06:00:05',
            'break_time_start' => '23:59:55', 'break_time_end' => '00:15:08', 'is_night_shift' => 1,
            'before_hours' => '0.50', 'after_hours' => '0.00', 'work_hours' => '7.25', 'paid_hours' => '8.00',
        ];
        $this->post('/shifts/add', $fixture);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $row = $this->row('shifts', $id);
        self::assertSame('2000-01-01 22:00:17', $row['time_start']);
        self::assertSame('2000-01-01 06:00:05', $row['time_end']);
        self::assertSame('2000-01-01 00:15:08', $row['break_time_end']);
        self::assertNull($row['night_shift_start']);
        self::assertSame('7.25', $row['work_hours']);
        self::assertSame('8.00', $row['paid_hours']);
        $this->post('/shifts/add', $fixture);
        $this->assertResponseCode(409);
        $this->post('/shifts/add', array_replace($fixture, ['code' => 'MID', 'time_start' => '00:00', 'time_end' => '00:00']));
        $this->assertResponseOk();
        $midnight = $this->row('shifts', $this->body()['data']['id']);
        self::assertSame('2000-01-01 00:00:00', $midnight['time_start']);
        self::assertSame($midnight['time_start'], $midnight['time_end']);
        foreach (['24:00', '17:06:60', '2000-02-30 08:00:00', '0'] as $bad) {
            $this->put('/shifts/edit/' . $id, ['time_end' => $bad]);
            $this->assertResponseCode(422);
        }
        $this->put('/shifts/edit/' . $id, ['break_time_end' => '']);
        $this->assertResponseCode(422);
        $this->put('/shifts/edit/' . $id, ['break_time_start' => null, 'break_time_end' => null]);
        $this->assertResponseOk();
        $this->put('/shifts/edit/11', ['time_start' => '07:11:29', 'description' => 'Giữ ngày cũ']);
        $this->assertResponseOk();
        self::assertSame('1999-12-31 07:11:29', $this->row('shifts', 11)['time_start']);
        self::assertSame('1999-12-31 17:00:00', $this->row('shifts', 11)['time_end']);

        foreach (['rosters' => 'tue_shift_id', 'org_rosters' => 'sun_shift_id2', 'workdays' => 'shift_id',
            'att_grade_types' => 'shift_monday_id'] as $table => $column) {
            $this->db->insert($table, [$column => $id, 'is_deleted' => null]);
            $this->delete('/shifts/delete/' . $id);
            $this->assertResponseCode(409);
            $this->db->update($table, ['is_deleted' => 1], [$column => $id]);
        }
        $this->delete('/shifts/delete/' . $id);
        $this->assertResponseOk();
        self::assertSame(1, (int)$this->row('shifts', $id)['is_deleted']);
    }

    public function testAssignmentUsesExactDateTimeAndRetainsHistoricalOptions(): void
    {
        $this->grant('att_grades', 'view', 'create', 'edit', 'delete');
        $this->get('/att-grades/get-options');
        $this->assertResponseOk();
        self::assertSame([15], array_column($this->body()['data']['att_grade_types'], 'id'));
        $input = ['employee_id' => 4, 'att_grade_type_id' => 15, 'date_effective' => '2026-11-02 07:15:19'];
        foreach (['employee_id' => 5, 'att_grade_type_id' => 16, 'date_effective' => '2026-11-32 07:15:19'] as $field => $bad) {
            $this->post('/att-grades/add', array_replace($input, [$field => $bad]));
            $this->assertResponseCode(422);
            self::assertArrayHasKey($field, $this->body()['errors']);
        }
        $this->post('/att-grades/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $this->post('/att-grades/add', $input);
        $this->assertResponseCode(422);
        self::assertArrayHasKey('date_effective', $this->body()['errors']);
        $this->post('/att-grades/add', array_replace($input, ['date_effective' => '2026-11-02 07:15:20']));
        $this->assertResponseOk();
        $this->get('/att-grades/get-list?employee_id=4&att_grade_type_id=15');
        $this->assertResponseOk();
        self::assertCount(2, $this->body()['data']);
        $this->db->update('att_grade_types', ['is_deleted' => 1], ['id' => 15]);
        $this->put('/att-grades/edit/' . $id, ['description' => 'Thay ghi chú']);
        $this->assertResponseOk();
        $this->get('/att-grades/view/' . $id);
        $this->assertResponseOk();
        $data = $this->body()['data'];
        self::assertSame('Quẹt thẻ', $data['grade_name']);
        self::assertSame('NV04', $data['employee_code']);
        self::assertSame('2026-11-02 07:15:19', $data['date_effective']);
        $this->db->insert('work_histories', ['employee_id' => 4, 'att_grade_type_id' => 15, 'is_deleted' => 0]);
        $this->delete('/att-grades/delete/' . $id);
        $this->assertResponseOk();
        $this->get('/att-grades/view/' . $id);
        $this->assertResponseCode(404);
    }

    public function testLeaveTypesKeepNumericAuditAndVerifiedSchemaRules(): void
    {
        $this->grant('leave_types', 'view', 'create', 'edit', 'delete');
        $this->post('/leave-types/add', ['code' => 'FULL']);
        $this->assertResponseCode(422);
        $input = [
            'code' => 'FULL', 'name' => 'Nghỉ mẫu đầy đủ', 'leave_type' => 'LEGACY_CODE',
            'ins_doc_type' => 'DOC-01', 'max_per_year' => '12.50', 'max_per_time' => null,
            'company_rate' => '75.05', 'insurance_rate' => '0.00', 'is_not_show_portal' => 0, 'created_by' => 33,
        ];
        $this->post('/leave-types/add', array_replace($input, ['company_rate' => '1000.00']));
        $this->assertResponseCode(422);
        $this->post('/leave-types/add', array_replace($input, ['remove_holiday' => null]));
        $this->assertResponseCode(422);
        $this->post('/leave-types/add', $input);
        $this->assertResponseOk();
        $id = $this->body()['data']['id'];
        $row = $this->row('leave_types', $id);
        self::assertSame(19, (int)$row['created_by']);
        self::assertSame(0, (int)$row['remove_holiday']);
        self::assertSame('75.05', $row['company_rate']);
        self::assertNull($row['max_per_time']);
        $this->post('/leave-types/add', $input);
        $this->assertResponseOk();
        $this->get('/leave-types/get-list?remove_holiday=0&keyword=FULL');
        $this->assertResponseOk();
        self::assertCount(2, $this->body()['data']);
        $this->put('/leave-types/edit/' . $id, ['name' => 'Sửa tên', 'company_rate' => '0.00']);
        $this->assertResponseOk();
        self::assertSame('LEGACY_CODE', $this->row('leave_types', $id)['leave_type']);
        $this->db->insert('leave_days', ['leave_type_id' => $id, 'is_deleted' => 0]);
        $this->delete('/leave-types/delete/' . $id);
        $this->assertResponseCode(409);
        $this->db->update('leave_days', ['is_deleted' => 1], ['leave_type_id' => $id]);
        $this->db->insert('attendance_items', ['leave_type_id3' => $id, 'is_deleted' => null]);
        $this->delete('/leave-types/delete/' . $id);
        $this->assertResponseCode(409);
        $this->db->update('attendance_items', ['is_deleted' => 1], ['leave_type_id3' => $id]);
        $this->delete('/leave-types/delete/' . $id);
        $this->assertResponseOk();
        $this->get('/leave-types/view/' . $id);
        $this->assertResponseCode(404);
    }

    private function row(string $table, int $id): array
    {
        return $this->db->selectQuery()->from($table)->select('*')->where(['id' => $id])->execute()->fetch('assoc');
    }

    private function body(): array
    {
        return json_decode((string)$this->_response->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function grant(string $module, string ...$actions): void
    {
        foreach ($actions as $action) {
            $code = $module . '.' . $action;
            $this->db->insert('permissions', ['code' => $code]);
            $row = $this->db->selectQuery()->from('permissions')->select('id')->where(['code' => $code])->execute()->fetch('assoc');
            $this->db->insert('user_permissions', ['user_id' => 19, 'permission_id' => $row['id'], 'is_allowed' => 1]);
        }
    }
}

final class AttendanceConfigurationTestApplication extends Application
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
