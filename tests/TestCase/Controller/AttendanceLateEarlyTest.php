<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\AttendanceLegacyWorkday;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\WorkdayFixture;
use App\Test\Support\WorkHistoryTestApplication;
use Cake\Database\Connection;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

final class AttendanceLateEarlyTest extends TestCase
{
    use IntegrationTestTrait;

    private Connection $db;
    private const PERIOD = '?date_from=2025-12-01&date_to=2025-12-31';
    private const DATA = '/reports/get-attendance-late-early' . self::PERIOD;
    private const EXPORT = '/reports/export-attendance-late-early' . self::PERIOD;
    private const OPTIONS = '/reports/get-attendance-late-early-options';
    private const LOOKUP = '/reports/late-early-employees?keyword=00001';
    private const PAGE = '/reports/attendance-late-early';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $tables] = AttendanceFixture::environment(extraAliases: [
            'Positions', 'JobTitles', 'Locations', 'EmployeeTypes', 'EmployeeGroups',
        ]);
        AttendanceFixture::calendars($this->db);
        $this->db->insert('users', [
            'id' => 42, 'username' => 'tester', 'password' => 'not-used', 'full_name' => 'Tester', 'is_active' => 1,
        ]);
        $this->configApplication(WorkHistoryTestApplication::class, [CONFIG, $tables]);
        $this->session(['Auth' => ['id' => 42, 'username' => 'tester']]);
        $this->enableCsrfToken();
    }

    private function grant(string $action = 'view'): void
    {
        $code = 'reports.attendance_late_early.' . $action;
        $id = $action === 'view' ? 1 : 2;
        $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'reports']);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => $id, 'is_allowed' => 1]);
    }

    private function data(string $url = self::DATA): array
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
        $file = tempnam(sys_get_temp_dir(), 'late-early-');
        try {
            file_put_contents($file, $bytes);

            return IOFactory::load($file);
        } finally {
            unlink($file);
        }
    }

    private function day(int $day, array $values = [], int $person = 1): void
    {
        $date = sprintf('2025-12-%02d', $day);
        AttendanceFixture::workday($this->db, $person, $date, $values + [
            'data_type' => 'Valid',
            'in_time_root' => "$date 08:00:00",
            'out_time_root' => "$date 17:00:00",
        ]);
    }

    public function testStoredMinutesClassificationsFiltersAndSorting(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        $this->day(1);
        $this->day(2, ['late_min' => 5, 'late_min_round' => 0]);
        $this->day(3, ['early_min' => 10, 'early_min_round' => 15]);
        $this->day(4, ['late_min' => 80, 'early_min' => 39, 'late_min_round' => 90, 'early_min_round' => 30]);
        $this->day(5, ['late_min' => 70.25, 'early_min' => 49.75, 'late_min_round' => 60, 'early_min_round' => 45]);
        $this->day(6, ['late_min' => 121, 'late_min_round' => 121]);
        $this->day(7, ['late_min' => 2]);
        $this->day(8, ['late_min' => 5, 'is_deleted' => 1]);
        $original = $this->data();
        self::assertSame('original', $original['filters']['minute_basis']);
        self::assertSame('any', $original['filters']['violation_type']);
        self::assertSame([5, 10, 119, 120, 121, 2], array_column($original['rows'], 'total_minutes'));
        self::assertSame(
            ['under', 'under', 'under', 'over', 'over', 'under'],
            array_column($original['rows'], 'classification'),
        );
        self::assertSame(1, $original['summary']['employees']);
        self::assertSame(6, $original['summary']['days']);
        self::assertSame(5, $original['summary']['late_count']);
        self::assertSame(3, $original['summary']['early_count']);
        self::assertSame(377, $original['summary']['total_minutes']);
        self::assertCount(5, $this->data(self::DATA . '&violation_type=late')['rows']);
        self::assertCount(3, $this->data(self::DATA . '&violation_type=early')['rows']);
        self::assertCount(2, $this->data(self::DATA . '&violation_type=both')['rows']);
        self::assertCount(1, $this->data(self::DATA . '&violation_type=none')['rows']);
        self::assertCount(4, $this->data(self::DATA . '&band=under')['rows']);
        $high = $this->data(self::DATA . '&band=over&sort=total_minutes&direction=desc');
        self::assertSame([121, 120], array_column($high['rows'], 'total_minutes'));
        $rounded = self::DATA . '&minute_basis=rounded';
        self::assertSame([15, 120, 105, 121], array_column($this->data($rounded)['rows'], 'total_minutes'));
        $none = $this->data($rounded . '&violation_type=none');
        self::assertCount(2, $none['rows']);
        self::assertSame(5, $none['rows'][1]['late_min']);
        self::assertSame(0, $none['rows'][1]['late_min_round']);
        self::assertSame(0, $none['summary']['employees']);
        self::assertSame(0, $none['summary']['total_minutes']);
        $incomplete = $this->data($rounded . '&violation_type=review');
        self::assertCount(1, $incomplete['rows']);
        self::assertNull($incomplete['rows'][0]['total_minutes']);
        self::assertNull($incomplete['rows'][0]['late_min_round']);
        $sorted = $this->data($rounded . '&violation_type=all&sort=total_minutes');
        self::assertSame([0, 0, 15, 105, 120, 121, null], array_column($sorted['rows'], 'total_minutes'));
    }

    public function testMissingPunchesAndExcludedWorkdays(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        WorkdayFixture::employee($this->db, 2, grade: 3);
        $empty = ['in_time' => null, 'out_time' => null, 'in_time_root' => null, 'out_time_root' => null];
        $this->day(1, ['in_time' => null, 'in_time_root' => null, 'data_type' => 'MissIn']);
        $this->day(2, ['out_time' => null, 'out_time_root' => null, 'data_type' => 'MissOut']);
        $this->day(3, $empty + ['data_type' => 'MissInOut']);
        $this->day(4, $empty + ['workday_type' => 'Weekend']);
        $this->day(5, $empty + ['workday_type' => 'Holiday']);
        $this->day(6, $empty + ['leave_type_id' => 4]);
        $this->day(7, ['in_time_root' => null, 'out_time_root' => null]);
        $this->day(8, ['status' => 'Manual', 'late_min' => 12, 'early_min' => 0, 'data_type' => 'MissIn']);
        $this->day(9, [], 2);
        $all = $this->data(self::DATA . '&violation_type=all');
        self::assertSame([
            'review', 'review', 'review', 'exempt', 'exempt', 'exempt', 'review', 'under', 'exempt',
        ], array_column($all['rows'], 'classification'));
        self::assertSame(4, $all['summary']['review']);
        self::assertSame('LV-4', $all['rows'][5]['leave_code']);
        self::assertNull($all['rows'][6]['late_min']);
        self::assertSame('Chỉnh sửa thủ công', $all['rows'][7]['status_label']);
        self::assertSame('Không yêu cầu vào/ra', $all['rows'][8]['status_label']);
        self::assertSame(12, $this->data(self::DATA . '&status=Manual')['summary']['total_minutes']);
        self::assertSame([], $this->data(self::DATA . '&violation_type=none')['rows']);
        self::assertNull($this->data(self::DATA . '&violation_type=review')['summary']['total_minutes']);
    }

    public function testAccessAndValidation(): void
    {
        foreach ([self::DATA, self::OPTIONS, self::LOOKUP, self::EXPORT] as $url) {
            $this->get($url);
            $this->assertResponseCode(403);
        }
        $this->grant('export');
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->grant();
        $this->get(self::PAGE);
        $this->assertResponseOk();
        $this->assertResponseContains('id="leExcel"');
        $this->assertResponseContains('Báo cáo đi trễ, về sớm');
        $this->assertResponseContains('get-attendance-late-early-options');
        self::assertNotEmpty($this->data(self::OPTIONS)['orgs']);
        self::assertSame([], $this->data()['rows']);
        $invalid = [
            self::EXPORT,
            self::DATA . '&violation_type=other',
            self::DATA . '&minute_basis=other',
            self::DATA . '&band=invalid',
            self::DATA . '&status=other',
            self::DATA . '&sort=password',
            self::DATA . '&direction=invalid',
            self::DATA . '&employee_group_id=555',
            self::DATA . '&org_structure_ids[]=111',
            '/reports/get-attendance-late-early?date_from=2025-12-01&date_to=2026-01-01',
            '/reports/get-attendance-late-early?date_from=2025-12-02&date_to=2025-12-01',
        ];
        foreach ($invalid as $url) {
            $this->get($url);
            $this->assertResponseCode(422);
        }
        foreach (['page=0', 'org_structure_ids[]=bad', 'employee_type_id[]=1', 'shift_id=-1'] as $arg) {
            $this->get(self::DATA . '&' . $arg);
            $this->assertResponseCode(400);
        }
        $this->post(self::DATA, []);
        $this->assertResponseCode(405);
        $this->db->update('user_permissions', ['is_allowed' => 0], ['permission_id' => 2]);
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->get(self::PAGE);
        $this->assertResponseNotContains('id="leExcel"');
    }

    public function testSavedResultsFromLegacyExceptions(): void
    {
        $this->grant();
        WorkdayFixture::employee($this->db, 1);
        $analyser = new AttendanceLegacyWorkday();
        $cases = [
            ['13:05', '17:00', 'FirstHalfShift'],
            ['08:00', '11:50', 'LastHalfShift'],
            ['08:30', '17:00', 'MiddleShift'],
            ['09:05', '17:00', 'Pregnancy'],
            ['08:00', '12:00', 'FirstHalfAsFull'],
        ];
        foreach ($cases as $index => [$in, $out, $type]) {
            $day = '2025-12-0' . ($index + 1);
            $times = [
                'shift_start' => "$day 08:00:00", 'shift_end' => "$day 17:00:00",
                'break_start' => "$day 12:00:00", 'break_end' => "$day 13:00:00",
            ];
            $work = $analyser->baseWorkday(['id' => 1], $day, 1, 'Workday');
            $work['in_time'] = $work['in_time_root'] = "$day $in:00";
            $work['out_time'] = $work['out_time_root'] = "$day $out:00";
            $leaves = $index < 3 ? [[
                'duration_type' => $type, 'date_start' => "$day 08:00:00", 'date_end' => "$day 08:20:00",
            ]] : [];
            $pregnancy = $index === 3 ? [['early_type' => 'Late', 'date_start' => $day, 'date_end' => $day]] : [];
            $analyser->analyseLateEarly(
                $work,
                ['first_half_as_full' => $index === 4],
                ['tracking_method_type' => 'InOut', 'late_min_formular' => 'LateMin * 2'],
                $leaves,
                $pregnancy,
                $times,
            );
            $this->db->insert('workdays', $work);
        }
        $this->db->update('shifts', ['time_start' => '2000-01-01 05:00:00'], ['id' => 1]);
        $this->db->execute('PRAGMA query_only = ON');
        $original = $this->data();
        self::assertSame([5, 10, 10, 5, 240], array_column($original['rows'], 'total_minutes'));
        $rounded = $this->data(self::DATA . '&minute_basis=rounded&violation_type=all');
        self::assertSame([10, 10, 20, 10, 0], array_column($rounded['rows'], 'total_minutes'));
        self::assertSame('none', $rounded['rows'][4]['classification']);
        self::assertSame(240, $rounded['rows'][4]['early_min']);
        self::assertSame(0, $rounded['rows'][4]['early_min_round']);
        self::assertArrayNotHasKey('time_start', $original['rows'][0]);
    }

    private function transfer(): void
    {
        WorkdayFixture::employee($this->db, 1, ['code' => '00001', 'employee_name' => '=1+1']);
        $this->db->insert('employee_types', ['id' => 4, 'employee_type_name' => 'Loại A']);
        $this->db->insert('employee_groups', ['id' => 5, 'employee_group_name' => 'Nhóm B']);
        $this->db->insert('locations', ['id' => 6, 'location_name' => 'Địa điểm']);
        $this->db->insert('positions', ['id' => 7, 'position_name' => 'Trưởng nhóm']);
        $this->db->insert('job_titles', ['id' => 8, 'job_title_name' => 'Kỹ sư']);
        $this->db->update('work_histories', ['date_expiry' => '2025-12-15 00:00:00'], ['employee_id' => 1]);
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 12, 'date_effective' => '2025-12-16 08:00:00',
            'employee_type_id' => 4, 'employee_group_id' => 5, 'location_id' => 6, 'position_id' => 7,
            'job_title_id' => 8, 'date_quit' => '2025-12-17 00:00:00',
        ]);
        $this->day(15, ['late_min' => 5, 'late_min_round' => 0]);
        $this->day(15, [
            'shift_id' => 2, 'in_time' => '2025-12-15 22:05:00', 'out_time' => '2025-12-16 05:50:00',
            'in_time_root' => '2025-12-15 22:04:00', 'out_time_root' => '2025-12-16 05:49:00',
            'late_min' => 4, 'early_min' => 11, 'late_min_round' => 5, 'early_min_round' => 10,
        ]);
        $this->day(16, ['early_min' => 10, 'early_min_round' => 15]);
    }

    public function testHistoryFiltersAndAmbiguousDays(): void
    {
        $this->grant();
        $this->transfer();
        self::assertCount(3, $this->data(self::DATA . '&org_structure_ids[]=10&employee_id=1')['rows']);
        self::assertCount(2, $this->data(self::DATA . '&org_structure_ids[]=11')['rows']);
        self::assertSame(15, $this->data(self::DATA . '&shift_id=2')['summary']['total_minutes']);
        $criteria = [
            'org_structure_ids[]=12', 'employee_type_id=4', 'employee_group_id=5',
            'location_id=6', 'position_id=7', 'job_title_id=8',
        ];
        foreach ($criteria as $arg) {
            $rows = $this->data(self::DATA . '&' . $arg)['rows'];
            self::assertCount(1, $rows);
            self::assertSame('2025-12-16', $rows[0]['work_date']);
            self::assertSame('Nhóm B', $rows[0]['employee_group_name']);
            self::assertSame('Loại A', $rows[0]['employee_type_name']);
        }
        $this->db->insert('work_histories', [
            'employee_id' => 1, 'org_structure_id' => 11, 'date_effective' => '2025-12-16 09:00:00',
            'date_expiry' => '2025-12-16 18:00:00',
        ]);
        $this->day(17, ['late_min' => 12]);
        $report = $this->data();
        self::assertSame([null, null, 'overlap', 'gap'], array_column($report['rows'], 'history_issue'));
        self::assertSame(42, $report['summary']['total_minutes']);
        self::assertNotEmpty($report['warnings']);
        self::assertSame([], $this->data(self::DATA . '&employee_group_id=5')['rows']);
    }

    public function testReadOnlyReportAndExcelWithOvernightShiftAndTransfer(): void
    {
        $this->grant();
        $this->grant('export');
        $this->transfer();
        $this->db->execute('PRAGMA query_only = ON');
        $before = $this->db->execute('SELECT total_changes()')->fetchColumn(0);
        $this->get(self::PAGE);
        $this->assertResponseOk();
        self::assertNotEmpty($this->data(self::LOOKUP));
        self::assertSame('Nhóm B', $this->data(self::OPTIONS)['groups'][0]['name']);
        $report = $this->data();
        $summary = $report['summary'];
        self::assertSame(1, $summary['employees']);
        self::assertSame(2, $summary['days']);
        self::assertSame(2, $summary['late_count']);
        self::assertSame(2, $summary['early_count']);
        self::assertSame(9, $summary['late_minutes']);
        self::assertSame(21, $summary['early_minutes']);
        self::assertSame(30, $summary['total_minutes']);
        $book = $this->workbook(self::EXPORT . '&version=' . $report['version']);
        self::assertSame(['Chi tiết trễ sớm', 'Tổng hợp nhân viên'], $book->getSheetNames());
        $detail = $book->getSheet(0);
        self::assertSame('D6', $detail->getFreezePane());
        self::assertSame('00001', $detail->getCell('B6')->getValue());
        self::assertSame(DataType::TYPE_STRING, $detail->getCell('C6')->getDataType());
        self::assertSame('=1+1', $detail->getCell('C6')->getValue());
        self::assertSame('15/12/2025', $detail->getCell('J7')->getFormattedValue());
        self::assertSame('22:05', $detail->getCell('M7')->getFormattedValue());
        self::assertSame('05:50 (+1)', $detail->getCell('N7')->getFormattedValue());
        self::assertSame('22:04', $detail->getCell('O7')->getFormattedValue());
        self::assertSame('05:49 (+1)', $detail->getCell('P7')->getFormattedValue());
        self::assertSame(DataType::TYPE_NUMERIC, $detail->getCell('U7')->getDataType());
        self::assertEquals(0, $detail->getCell('S6')->getValue());
        self::assertEquals(30, $detail->getCell('U9')->getValue());
        $group = $book->getSheet(1);
        self::assertSame('Đơn vị A', $group->getCell('C6')->getValue());
        self::assertSame('Đơn vị B', $group->getCell('C7')->getValue());
        self::assertSame(1, $group->getCell('D6')->getValue());
        self::assertEquals(20, $group->getCell('I6')->getValue());
        self::assertEquals(10, $group->getCell('I7')->getValue());
        self::assertEquals($summary['total_minutes'], $group->getCell('I8')->getValue());
        $book->disconnectWorksheets();
        $rounded = $this->data(self::DATA . '&minute_basis=rounded');
        self::assertCount(2, $rounded['rows']);
        $book = $this->workbook(self::EXPORT . '&minute_basis=rounded&version=' . $rounded['version']);
        self::assertStringContainsString('Sau làm tròn', $book->getSheet(0)->getCell('A3')->getValue());
        self::assertEquals(5, $book->getSheet(0)->getCell('S8')->getValue());
        self::assertEquals(25, $book->getSheet(1)->getCell('H8')->getValue());
        $book->disconnectWorksheets();
        self::assertSame($before, $this->db->execute('SELECT total_changes()')->fetchColumn(0));
    }

    public function testWholeSelectionPaginationAndVersion(): void
    {
        $this->grant();
        $this->grant('export');
        for ($id = 1; $id <= 17; $id++) {
            WorkdayFixture::employee($this->db, $id, ['code' => sprintf('%05d', $id)]);
            for ($day = 1; $day <= 31; $day++) {
                $this->day($day, ['late_min' => $id, 'work_date' => sprintf('2025-12-%02d 23:59:59', $day)], $id);
            }
        }
        $args = '&direction=desc&sort=total_minutes&page=11';
        $report = $this->data(self::DATA . $args);
        self::assertSame(527, $report['pagination']['total']);
        self::assertCount(27, $report['rows']);
        self::assertSame(501, $report['rows'][0]['number']);
        self::assertSame(17, $report['summary']['employees']);
        self::assertSame(527, $report['summary']['late_count']);
        self::assertSame(4743, $report['summary']['total_minutes']);
        self::assertSame('00001', $report['rows'][0]['employee_code']);
        $url = self::EXPORT . $args . '&version=' . $report['version'];
        $book = $this->workbook($url);
        self::assertSame('00017', $book->getSheet(0)->getCell('B6')->getValue());
        self::assertSame('00001', $book->getSheet(0)->getCell('B532')->getValue());
        self::assertEquals(4743, $book->getSheet(0)->getCell('U533')->getValue());
        self::assertEquals(4743, $book->getSheet(1)->getCell('I23')->getValue());
        $book->disconnectWorksheets();
        $this->db->update('workdays', ['late_min' => 20], ['id' => 1]);
        $this->get($url);
        $this->assertResponseCode(409);
    }

    public function testRoleDenyDutyAndEffectiveTrackingChange(): void
    {
        $this->db->insert('roles', ['id' => 1, 'code' => 'HR', 'name' => 'HR', 'is_active' => 1]);
        $this->db->insert('user_roles', ['role_id' => 1, 'user_id' => 42]);
        foreach ([1 => 'view', 2 => 'export'] as $id => $action) {
            $code = 'reports.attendance_late_early.' . $action;
            $this->db->insert('permissions', ['id' => $id, 'code' => $code, 'name' => $code, 'module' => 'reports']);
            $this->db->insert('role_permissions', ['role_id' => 1, 'permission_id' => $id]);
        }
        WorkdayFixture::employee($this->db, 1, grade: 3);
        $this->db->insert('att_grades', [
            'employee_id' => 1, 'att_grade_type_id' => 1, 'date_effective' => '2025-12-02 00:00:00',
        ]);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        AttendanceFixture::rest($this->db, 1, '2025-12-01', '2025-12-02');
        self::assertSame([], $this->data(self::DATA . '&violation_type=all')['rows']);
        $this->day(1);
        $this->day(2);
        $this->day(3, ['late_min' => 119.99, 'late_min_round' => 120]);
        $all = $this->data(self::DATA . '&violation_type=all');
        self::assertSame(['exempt', 'none', 'under'], array_column($all['rows'], 'classification'));
        self::assertSame(119.99, $all['summary']['total_minutes']);
        $report = $this->data(self::DATA . '&minute_basis=rounded&band=over');
        self::assertSame(120, $report['summary']['total_minutes']);
        $this->get(self::EXPORT);
        $this->assertResponseOk();
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => 2, 'is_allowed' => 0]);
        $this->get(self::EXPORT);
        $this->assertResponseCode(403);
        $this->db->insert('user_permissions', ['user_id' => 42, 'permission_id' => 1, 'is_allowed' => 0]);
        $this->get(self::DATA);
        $this->assertResponseCode(403);
    }
}
