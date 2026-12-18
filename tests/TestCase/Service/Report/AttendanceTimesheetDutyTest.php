<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Report;

use App\Service\Report\AttendanceTimesheetReportService;
use App\Test\Support\AttendanceFixture;
use App\Test\Support\TimesheetFixture;
use Cake\Database\Connection;
use Cake\TestSuite\TestCase;

final class AttendanceTimesheetDutyTest extends TestCase
{
    private Connection $db;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db] = TimesheetFixture::environment();
        TimesheetFixture::populate($this->db, 3);
        AttendanceFixture::dutyConfiguration($this->db);
        $this->db->update('duty_policies', ['night_end_next_day' => 1], ['id' => 1]);
    }

    private function report(int $employee = 1): array
    {
        return (new AttendanceTimesheetReportService($this->db))->build([
            'attendance_month' => '2025-12',
            'employee_id' => $employee ?: null,
        ]);
    }

    private function row(): array
    {
        return $this->report()['groups'][0]['rows'][0];
    }

    private function item(string $date, array $fields): void
    {
        $this->db->update('attendance_items', $fields, [
            'attendance_id' => 1,
            'attendance_date' => "$date 00:00:00",
        ]);
    }

    private function snapshot(string $date, int $mask = 0): void
    {
        $this->db->insert('duty_daily_adjustments', [
            'employee_id' => 1,
            'duty_rest_id' => 1,
            'duty_policy_id' => 1,
            'attendance_id' => 1,
            'work_date' => $date,
            'worked_mask' => $mask,
            'base_paid_days' => 0,
            'target_paid_days' => 1,
            'adjustment_paid_days' => 1,
            'calculated_at' => '2026-01-02 00:00:00',
        ]);
    }

    public function testRestAndConsecutiveNightPreserveAutoAbsenceAndOfficialTotal(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        $this->item('2025-12-11', [
            'work_hours' => null,
            'work_paid_hours' => 0,
            'first_time_in' => null,
            'last_time_out' => null,
            'leave_type_id1' => 5,
            'leave_hours1' => 8,
            'un_paid_leave_hours' => 8,
        ]);
        $this->snapshot('2025-12-11');
        self::assertSame('RT', $this->row()['days']['2025-12-11']['symbol']);
        AttendanceFixture::rest($this->db, 1, '2025-12-11', '2025-12-12');
        $row = $this->row();
        self::assertSame('X/T', $row['days']['2025-12-10']['symbol']);
        self::assertSame('RT/T', $row['days']['2025-12-11']['symbol']);
        self::assertSame(2, $row['duty_summary']['nights']);
        self::assertSame(1, $row['duty_summary']['rest_days']);
        self::assertEquals(1, $row['duty_summary']['adjustment']);
        self::assertEquals(31, $row['summary']['total_work_days']);
        $this->item('2025-12-11', ['leave_type_id1' => 7]);
        self::assertNull($this->row()['days']['2025-12-11']['symbol']);
    }

    public function testRestDayCountFollowsSavedRestIdWhenLegacyRequestsOverlap(): void
    {
        // Simulate legacy rows that predate the one-request-per-day validation.
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11', 0);
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11', 3);
        $this->item('2025-12-11', ['work_hours' => null, 'first_time_in' => null, 'last_time_out' => null]);
        $this->snapshot('2025-12-11');
        $this->db->update('duty_daily_adjustments', ['duty_rest_id' => 2], ['attendance_id' => 1]);
        $row = $this->row();
        self::assertNotEmpty($row['days']['2025-12-11']['warnings']);
        self::assertSame(1, $row['duty_summary']['rest_days']);
        self::assertEquals(1, $row['duty_summary']['adjustment']);
        self::assertEquals(31, $row['summary']['total_work_days']);
    }

    public function testCrossMonthAndManyEmployeesHaveOneTurnAndBoundedReads(): void
    {
        foreach ([1, 2, 3] as $id) {
            AttendanceFixture::rest($this->db, $id, '2025-12-31', '2026-01-01');
        }
        AttendanceFixture::rest($this->db, 1, '2025-11-30', '2025-12-01');
        $single = $this->report();
        $all = $this->report(0);
        self::assertSame(3, $all['metadata']['total']);
        self::assertSame($single['metadata']['queries'], $all['metadata']['queries']);
        $row = $single['groups'][0]['rows'][0];
        self::assertSame(1, $row['duty_summary']['turns']);
        self::assertTrue($row['days']['2025-12-01']['duty']['rests'][0]['linked']);
        $cell = $row['days']['2025-12-31'];
        self::assertSame('X/T', $cell['symbol']);
        self::assertSame('2026-01-01 06:00:00', $cell['duty']['turns'][0]['windows'][4]['end']);
        self::assertEquals(93, $all['grand_total']['total_work_days']);
    }

    public function testNightOnlyRequiresEffectiveSymbolAndProofDistinctFromOvertime(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-07', '2025-12-08');
        $this->item('2025-12-07', [
            'workday_type' => 'Weekend',
            'shift_id' => null,
            'work_hours' => null,
            'first_time_in' => null,
            'last_time_out' => null,
        ]);
        $cell = $this->row()['days']['2025-12-07'];
        self::assertSame('OFF', $cell['symbol']);
        self::assertNotEmpty($cell['warnings']);
        $this->db->insert('attendance_symbols', [
            'rule_key' => 'NightDuty',
            'code' => 'T',
            'label' => 'Trực đêm',
            'category' => 'Trực',
            'date_effective' => '2025-12-07',
        ]);
        self::assertSame('T', $this->row()['days']['2025-12-07']['symbol']);
        $this->item('2025-12-15', [
            'shift_id' => 2,
            'first_time_in' => '2025-12-15 22:00:00',
            'last_time_out' => '2025-12-16 06:00:00',
            'work_hours' => 7.5,
        ]);
        self::assertSame('X', $this->row()['days']['2025-12-15']['symbol']);
        $this->db->insert('employee_duties', [
            'employee_id' => 1,
            'duty_date' => '2025-12-15',
            'night_shift_id' => 2,
            'duty_type_id' => 1,
            'duty_policy_id' => 1,
            'status' => 'Approved',
        ]);
        $row = $this->row();
        self::assertSame('T', $row['days']['2025-12-15']['symbol']);
        self::assertSame(7.5, $row['days']['2025-12-15']['duty']['turns'][0]['hours']);
        self::assertNull($row['duty_summary']['hours']);
        $this->db->update('att_grade_types', ['tracking_method_type' => 'NoInOut'], ['id' => 1]);
        self::assertSame('X', $this->row()['days']['2025-12-15']['symbol']);
        $this->db->update('att_grade_types', ['tracking_method_type' => 'InOut'], ['id' => 1]);
        $this->db->update('att_grade_types', ['w_deposit' => 15], ['id' => 1]);
        AttendanceFixture::workday($this->db, 1, '2025-12-15', [
            'shift_id' => 2,
            'in_time_root' => '2025-12-15 22:00:00',
            'out_time_root' => null,
        ]);
        self::assertSame('X', $this->row()['days']['2025-12-15']['symbol']);
        $this->db->update('workdays', ['out_time_root' => '2025-12-16 06:00:00'], ['employee_id' => 1]);
        self::assertSame('T', $this->row()['days']['2025-12-15']['symbol']);
        AttendanceFixture::overtime($this->db, 1, '2025-12-15');
        self::assertSame('X', $this->row()['days']['2025-12-15']['symbol']);
        $this->item('2025-12-15', ['last_time_out' => null]);
        self::assertSame('missing_log', $this->row()['days']['2025-12-15']['resolution_status']);
    }

    public function testHolidayAndMultipleTurnsDoNotMultiplySavedItems(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-25', '2025-12-26');
        $this->item('2025-12-25', ['workday_type' => 'Holiday', 'holiday_hours' => 8, 'is_holiday' => 1]);
        $this->db->insert('duty_types', [
            'id' => 2,
            'code' => 'DAY',
            'duty_type_name' => 'Trực ngày',
            'period_mask' => 3,
            'legacy_value' => 3,
        ]);
        $day = [
            'employee_id' => 1,
            'duty_type_id' => 2,
            'duty_policy_id' => 1,
            'duty_date' => '2025-12-25',
            'status' => 'Approved',
        ];
        $this->db->insert('employee_duties', $day);
        $row = $this->row();
        self::assertSame('Tn/T', $row['days']['2025-12-25']['symbol']);
        self::assertSame(2, $row['duty_summary']['holidays']);
        $this->item('2025-12-25', ['leave_type_id1' => 1, 'leave_hours1' => 8, 'paid_leave_hours' => 8]);
        self::assertSame('Tn/T', $this->row()['days']['2025-12-25']['symbol']);
        $this->item('2025-12-25', ['leave_type_id1' => null, 'leave_hours1' => null, 'paid_leave_hours' => 0]);
        self::assertSame(1, $row['duty_summary']['nights']);
        self::assertEquals(31, $row['summary']['total_work_days']);
        $this->db->insert('employee_duties', $day);
        $cell = $this->row()['days']['2025-12-25'];
        self::assertCount(3, $cell['duty']['turns']);
        self::assertSame('HolidayWork', $cell['rule_key']);
        self::assertNotEmpty($cell['warnings']);
    }

    public function testRestHolidayRequiresAnExistingLinkedAdjustmentAndActualDayDuty(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-24', '2025-12-25', 0);
        $this->item('2025-12-25', ['workday_type' => 'Holiday', 'holiday_hours' => 8, 'is_holiday' => 1]);
        $this->db->insert('duty_types', [
            'id' => 2,
            'code' => 'DAY',
            'duty_type_name' => 'Trực ngày',
            'period_mask' => 3,
            'legacy_value' => 3,
        ]);
        $this->db->insert('employee_duties', [
            'employee_id' => 1,
            'duty_type_id' => 2,
            'duty_policy_id' => 1,
            'duty_date' => '2025-12-25',
            'status' => 'Approved',
        ]);
        self::assertSame('HolidayWork', $this->row()['days']['2025-12-25']['rule_key']);
        $this->snapshot('2025-12-25', 3);
        self::assertSame('RT/L', $this->row()['days']['2025-12-25']['symbol']);
    }

    public function testConflictAndUncalculatedPeriodKeepTheirOwnState(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        AttendanceFixture::overtime($this->db, 1, '2025-12-09');
        $this->db->insert('business_trips', [
            'employee_id' => 1,
            'status' => 'Approved',
            'date_start_actual' => '2025-12-10 08:00:00',
            'date_end_actual' => '2025-12-10 16:00:00',
        ]);
        $days = $this->row()['days'];
        self::assertSame('X', $days['2025-12-09']['symbol']);
        self::assertSame('X', $days['2025-12-10']['symbol']);
        self::assertStringContainsString('công tác', implode(' ', $days['2025-12-10']['warnings']));
        $this->db->update('business_trips', ['is_deleted' => 1], ['employee_id' => 1]);
        $this->db->insert('maternities', [
            'employee_id' => 1,
            'date_start' => '2025-12-10 00:00:00',
            'date_end' => '2025-12-18 00:00:00',
        ]);
        $cell = $this->row()['days']['2025-12-10'];
        self::assertSame('X', $cell['symbol']);
        self::assertStringContainsString('thai sản', implode(' ', $cell['warnings']));
        $this->db->update('maternities', ['is_deleted' => 1], ['employee_id' => 1]);
        $this->db->update('attendances', ['is_deleted' => 1], ['id' => 1]);
        $row = $this->row();
        self::assertNull($row['days']['2025-12-10']['symbol']);
        self::assertNull($row['duty_summary']['turns']);
        self::assertNull($row['summary']['total_work_days']);
    }

    public function testBrokenLinkLateApprovalAndLeaveCannotTurnWorkIntoDuty(): void
    {
        AttendanceFixture::rest($this->db, 1, '2025-12-10', '2025-12-11');
        $this->db->update('duty_rests', ['employee_id' => 2], ['id' => 1]);
        self::assertSame('X', $this->row()['days']['2025-12-10']['symbol']);
        $this->db->update('duty_rests', ['employee_id' => 1, 'rest_date' => '2025-12-12'], ['id' => 1]);
        self::assertSame('X', $this->row()['days']['2025-12-10']['symbol']);
        $this->db->update('attendances', ['created' => '2025-12-12 00:00:00'], ['id' => 1]);
        $this->db->update('duty_rests', [
            'rest_date' => '2025-12-11',
            'approved_at' => '2025-12-13 00:00:00',
        ], ['id' => 1]);
        self::assertSame('X', $this->row()['days']['2025-12-10']['symbol']);
        $this->db->update('duty_rests', ['approved_at' => '2025-12-11 00:00:00'], ['id' => 1]);
        $this->item('2025-12-10', ['first_time_in' => null, 'last_time_out' => null, 'work_hours' => 0]);
        $this->db->insert('leave_days', [
            'employee_id' => 1,
            'leave_type_id' => 7,
            'date_start' => '2025-12-10 00:00:00',
            'date_end' => '2025-12-10 00:00:00',
            'duration_type' => 'Full',
            'status' => 'Approved',
        ]);
        $cell = $this->row()['days']['2025-12-10'];
        self::assertSame('LV-7', $cell['symbol']);
        self::assertNotEmpty($cell['warnings']);
    }
}
