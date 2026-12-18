<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Report;

use App\Service\Report\AttendanceTimesheetReportService;
use App\Test\Support\TimesheetFixture;
use Cake\Database\Connection;
use PHPUnit\Framework\TestCase;

final class AttendanceTimesheetLeaveTest extends TestCase
{
    private Connection $db;
    private const FILTER = ['attendance_month' => '2025-12'];
    private const ABSENT = ['first_time_in' => null, 'last_time_out' => null, 'work_hours' => null];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db] = TimesheetFixture::environment();
        TimesheetFixture::populate($this->db, 1);
        foreach ([3 => 'P', 4 => 'UL', 5 => 'SL', 6 => 'NB', 7 => 'NEW'] as $id => $code) {
            $this->db->update('leave_types', ['code' => $code], ['id' => $id]);
        }
    }

    private function request(int $day, int $type, string $duration = 'Full', array $extra = []): void
    {
        $date = sprintf('2025-12-%02d', $day);
        $this->db->insert('leave_days', $extra + [
            'employee_id' => 1,
            'leave_type_id' => $type,
            'date_start' => "$date 00:00:00",
            'date_end' => "$date 00:00:00",
            'duration_type' => $duration,
            'status' => 'Approved',
        ]);
    }

    private function row(): array
    {
        return (new AttendanceTimesheetReportService($this->db))->build(self::FILTER)['groups'][0]['rows'][0];
    }

    public function testSavedTypesInAllSlotsAndApprovedFallbackDoNotChangeAnnualBalance(): void
    {
        $this->db->update('attendance_items', self::ABSENT, ['id <=' => 9]);
        $this->db->update('attendances', ['anl_day_using' => null], ['id' => 1]);
        foreach ([1 => 3, 2 => 4, 3 => 5] as $slot => $type) {
            $this->db->update('attendance_items', [
                'leave_type_id' . $slot => $type,
                'leave_hours' . $slot => 8,
                'paid_leave_hours' => 8,
            ], ['id' => $slot]);
        }
        $this->request(4, 6);
        $this->request(5, 7);
        $this->request(7, 3, extra: ['is_deleted' => 1]);
        $this->request(8, 3, extra: ['status' => 'Cancel']);
        $this->request(9, 3, extra: ['status' => 'Pending']);
        $row = $this->row();
        $days = array_values($row['days']);
        self::assertSame(['P', 'UL', 'SL', 'NB', 'NEW'], array_column(array_slice($days, 0, 5), 'symbol'));
        self::assertSame('attendance_items', $days[0]['source']);
        self::assertSame('leave_days', $days[3]['source']);
        self::assertSame('leave_pending', $days[4]['resolution_status']);
        self::assertArrayNotHasKey('symbol_version_id', $days[4]);
        self::assertFalse($row['reference_complete']);
        self::assertSame(0.0, $row['reference']['leave_days']);
        self::assertNull($row['summary']['leave_days']);
        self::assertSame(31.0, $row['summary']['total_work_days']);
        foreach (array_slice($days, 5, 4) as $day) {
            self::assertSame('missing_log', $day['resolution_status']);
        }
        $this->db->update('attendances', ['anl_day_using' => 0.5], ['id' => 1]);
        self::assertSame(0.5, $this->row()['summary']['leave_days']);
    }

    public function testHalfShiftsOvernightAndMiddleShift(): void
    {
        $this->db->update('attendance_items', [
            'first_time_in' => '2025-12-01 22:00:00',
            'last_time_out' => '2025-12-02 02:00:00',
            'break_time_start' => '2025-12-02 02:00:00',
            'break_time_end' => '2025-12-02 03:00:00',
            'work_hours' => 4,
            'leave_type_id1' => 3,
            'leave_hours1' => 4,
            'paid_leave_hours' => 4,
        ], ['id' => 1]);
        $this->db->update('attendance_items', [
            'first_time_in' => '2025-12-02 13:00:00', 'work_hours' => 4,
        ], ['id' => 2]);
        $this->request(2, 3, 'FirstHalfShift');
        $this->db->update('attendance_items', self::ABSENT, ['id IN' => [3, 4]]);
        $this->request(3, 3, 'LastHalfShift');
        $this->request(4, 5, 'MiddleShift', [
            'date_start' => '2025-12-04 09:00:00',
            'date_end' => '2025-12-04 10:30:00',
        ]);
        $days = array_values($this->row()['days']);
        self::assertSame(['X/P', 'P/X', 'P/2', 'SL'], array_column(array_slice($days, 0, 4), 'symbol'));
        self::assertSame('missing_log', $days[2]['resolution_status']);
        self::assertStringContainsString('Thiếu log', implode(' ', $days[2]['warnings']));
        self::assertSame('2025-12-04 10:30:00', $days[3]['requests'][0]['date_end']);
        self::assertSame('MiddleShift', $days[3]['requests'][0]['duration_type']);
        self::assertSame('Nghỉ theo khoảng thời gian trong ca', $days[3]['requests'][0]['duration_type_label']);
    }

    public function testConflictsDuplicateRequestsAndComplementaryHalves(): void
    {
        $this->request(1, 3);
        $this->db->update('attendance_items', self::ABSENT, ['id IN' => [2, 3, 4, 5]]);
        $this->db->update('attendance_items', [
            'leave_type_id1' => 4, 'leave_hours1' => 8, 'un_paid_leave_hours' => 8,
        ], ['id' => 2]);
        $this->request(2, 3);
        $this->request(3, 3);
        $this->request(3, 3);
        $this->request(4, 4, 'LastHalfShift');
        $this->request(4, 3, 'FirstHalfShift');
        $this->request(5, 4);
        $this->request(5, 3);
        $service = new AttendanceTimesheetReportService($this->db);
        $row = $this->row();
        $days = array_values($row['days']);
        self::assertSame(['X', 'UL', 'P', 'P/UL', 'UL · P'], array_column(array_slice($days, 0, 5), 'symbol'));
        self::assertNotEmpty($days[0]['warnings']);
        self::assertNotEmpty($days[1]['warnings']);
        self::assertCount(2, $days[2]['warnings']);
        self::assertCount(1, $service->detail(self::FILTER + ['period' => ''], '2025-12-03')['items']);
        self::assertSame(0.0, $row['summary']['leave_days']);
        self::assertSame(31.0, $row['summary']['total_work_days']);
    }

    public function testUncalculatedLeaveSpansPeriodAndRespectsRosterAndHolidays(): void
    {
        $this->db->update('attendances', ['is_deleted' => 1], ['id' => 1]);
        $this->request(1, 4, extra: ['date_start' => '2025-11-29 00:00:00', 'date_end' => '2025-12-03 00:00:00']);
        $this->db->insert('rosters', [
            'employee_id' => 1, 'roster_type' => 'Off',
            'date_start' => '2025-12-02 00:00:00', 'date_end' => '2025-12-02 00:00:00',
        ]);
        $this->request(25, 4);
        $row = $this->row();
        self::assertSame('uncalculated', $row['status']);
        self::assertNull($row['summary']['total_work_days']);
        self::assertSame(['UL', 'OFF', 'UL'], array_column(array_slice($row['days'], 0, 3), 'symbol'));
        self::assertNotEmpty($row['days']['2025-12-01']['warnings']);
        self::assertNull($row['days']['2025-12-25']['symbol']);
        $this->db->update('leave_types', ['remove_holiday' => 1], ['id' => 4]);
        self::assertSame('UL', $this->row()['days']['2025-12-25']['symbol']);
    }

    public function testBatchCountAndLegendIncludeOffPageEmployees(): void
    {
        [$db] = TimesheetFixture::environment();
        TimesheetFixture::populate($db, 12);
        $service = new AttendanceTimesheetReportService($db);
        $db->update('attendance_items', self::ABSENT, ['attendance_id >' => 0]);
        for ($id = 1; $id <= 12; $id++) {
            $db->insert('leave_days', [
                'employee_id' => $id, 'leave_type_id' => $id === 12 ? 7 : 4,
                'date_start' => '2025-12-01 00:00:00', 'date_end' => '2025-12-31 00:00:00',
                'duration_type' => 'Full', 'status' => 'Approved',
            ]);
        }
        $one = $service->build(self::FILTER + ['employee_id' => 1]);
        $many = $service->build(self::FILTER, 1, 1);
        self::assertSame($one['metadata']['queries'], $many['metadata']['queries']);
        self::assertContains('LV-7', array_column($many['legend'], 'code'));
        self::assertCount(50, $many['legend']);
        self::assertSame(372.0, $many['grand_total']['total_work_days']);
    }

    public function testWorkdayEvidenceAndPartialConflictKeepSavedResult(): void
    {
        $this->db->update('attendance_items', self::ABSENT, ['id IN' => [16, 17, 18]]);
        foreach ([16 => 3, 17 => 4, 18 => 4] as $day => $type) {
            $this->request($day, 4);
            $this->db->insert('workdays', [
                'employee_id' => 1,
                'work_date' => "2025-12-$day 00:00:00",
                'workday_type' => 'Workday',
                'leave_type_id' => $type,
                'in_time' => $day === 18 ? '2025-12-18 08:00:00' : null,
            ]);
        }
        $this->request(19, 4, 'FirstHalfShift');
        $this->db->update('attendance_items', [
            'last_time_out' => '2025-12-19 12:00:00',
            'break_time_start' => '2025-12-19 12:00:00',
            'break_time_end' => '2025-12-19 13:00:00',
            'work_hours' => 4,
        ], ['id' => 19]);
        $days = $this->row()['days'];
        self::assertSame('UL', $days['2025-12-17']['symbol']);
        self::assertSame('leave_days', $days['2025-12-17']['source']);
        self::assertSame('X/Nc', $days['2025-12-19']['symbol']);
        foreach ([16, 18] as $day) {
            self::assertNull($days["2025-12-$day"]['symbol']);
            self::assertNotEmpty($days["2025-12-$day"]['warnings']);
        }
    }

    public function testLeavePeriodAndInactiveType(): void
    {
        $this->db->update('att_grade_types', ['l_from' => 21, 'l_end' => 20], ['id' => 1]);
        $this->db->update('leave_types', ['is_deleted' => 1], ['id' => 5]);
        $this->db->update('attendance_items', self::ABSENT, ['id IN' => [19, 20, 21]]);
        $this->request(19, 5);
        $this->request(20, 3);
        $this->request(21, 3);
        $days = $this->row()['days'];
        self::assertSame('missing_log', $days['2025-12-19']['resolution_status']);
        self::assertSame('P', $days['2025-12-20']['symbol']);
        self::assertSame('missing_log', $days['2025-12-21']['resolution_status']);
    }

    public function testHalfLeaveWithUncalculatedWorkdayOrMissingShift(): void
    {
        $this->request(10, 3, 'LastHalfShift');
        $this->request(11, 3, 'LastHalfShift');
        $this->db->update('attendance_items', ['is_deleted' => 1], ['id' => 10]);
        $this->db->insert('workdays', [
            'employee_id' => 1, 'work_date' => '2025-12-10 00:00:00', 'workday_type' => 'Workday',
            'in_time' => '2025-12-10 08:00:00', 'out_time' => '2025-12-10 12:00:00',
            'shift_id' => 1, 'work_hours' => 4,
        ]);
        $this->db->update('attendance_items', self::ABSENT + [
            'shift_id' => null, 'leave_type_id1' => 3, 'leave_hours1' => 4, 'paid_leave_hours' => 4,
        ], ['id' => 11]);
        $days = $this->row()['days'];
        self::assertSame('X/P', $days['2025-12-10']['symbol']);
        self::assertSame('leave_pending', $days['2025-12-10']['resolution_status']);
        self::assertSame('P/2', $days['2025-12-11']['symbol']);
        self::assertSame('missing_log', $days['2025-12-11']['resolution_status']);
    }
}
