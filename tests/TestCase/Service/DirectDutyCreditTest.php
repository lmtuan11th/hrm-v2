<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AttendanceCalculationService;
use App\Service\Report\AttendanceTimesheetExcelExporter;
use App\Service\Report\AttendanceTimesheetReportService;
use App\Service\WorkdayAnalysisService;
use App\Test\Support\AttendanceFixture as Fixture;
use App\Test\Support\TimesheetFixture;
use App\Test\Support\WorkdayFixture;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\ORM\Locator\TableLocator;
use Cake\TestSuite\TestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class DirectDutyCreditTest extends TestCase
{
    private Connection $db;
    private TableLocator $tables;
    private AttendanceCalculationService $service;
    private array $flags;
    private const DAY = '2026-12-13';
    private const FILTERS = ['employee_id' => 1, 'attendance_month' => '2026-12', 'period' => null];

    protected function setUp(): void
    {
        parent::setUp();
        [$this->db, $this->tables] = TimesheetFixture::environment(direct: true);
        $this->flags = Configure::read('HRM') ?? [];
        Configure::write([
            'HRM.workdayWriteEnabled' => true,
            'HRM.attendanceWriteEnabled' => true,
            'HRM.attendanceReplaceEnabled' => true,
            'HRM.dutyCreditEnabled' => true,
            'HRM.dutyAnalysisEnabled' => true,
        ]);
        Fixture::dutyConfiguration($this->db);
        $this->db->update('duty_policies', ['night_end_next_day' => 1], ['id' => 1]);
        WorkdayFixture::employee($this->db, 1);
        foreach ([1, 2, 3, 7] as $mask) {
            $this->db->insert('duty_types', [
                'id' => 10 + $mask, 'code' => "D$mask", 'duty_type_name' => "Trực $mask",
                'period_mask' => $mask, 'legacy_value' => $mask === 7 ? 5 : $mask,
            ]);
        }
        $this->service = new AttendanceCalculationService($this->tables);
    }

    protected function tearDown(): void
    {
        Configure::delete('HRM');
        Configure::write('HRM', $this->flags);
        parent::tearDown();
    }

    private function turn(int $mask, string $date = self::DAY, string $status = 'Approved'): void
    {
        $this->db->insert('employee_duties', [
            'employee_id' => 1, 'duty_policy_id' => 1, 'duty_date' => $date, 'status' => $status,
            'duty_type_id' => $mask === 4 ? 1 : 10 + $mask, 'night_shift_id' => $mask & 4 ? 2 : null,
        ]);
    }

    private function rule(int $mask, float $target, string $type = 'Weekend', string $start = '2026-12-01'): void
    {
        $this->db->insert('duty_credit_rules', [
            'duty_policy_id' => 1, 'duty_mask' => $mask, 'day_type' => $type,
            'date_effective' => $start, 'target_paid_days' => $target,
        ]);
    }

    private function day(string $date = self::DAY, string $type = 'Weekend', array $fields = []): void
    {
        Fixture::workday($this->db, 1, $date, $fields + [
            'workday_type' => $type, 'in_time_root' => "$date 08:00:00", 'out_time_root' => "$date 17:00:00",
        ]);
    }

    private function calculate(bool $preview = false): array
    {
        $result = $this->service->calculate('2026-12', [1], 42, $preview)['details'][0];
        self::assertSame('success', $result['status'], $result['message']);

        return $result;
    }

    private function saved(): array
    {
        return $this->db->execute('SELECT * FROM duty_daily_adjustments WHERE is_deleted=0 ORDER BY id')->fetchAll('assoc');
    }

    public function testScheduleWithoutPunchesAndZeroDeltaSurviveCatalogChanges(): void
    {
        $this->db->update('org_rosters', ['sun_shift_id1' => null, 'sun_shift_id2' => null], ['org_structure_id' => 11]);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        $this->turn(3);
        $this->turn(4, '2026-12-10');
        $this->rule(3, 1);
        $this->rule(4, 1, 'Workday');
        WorkdayFixture::logs($this->db, 1, '2026-12-10', [['08:00:00', 'In', 'A'], ['17:00:00', 'Out', 'A']]);
        $analysis = (new WorkdayAnalysisService($this->tables))->analyse('2026-12', [1], 42, false);
        self::assertSame(2, $analysis['details'][0]['duty_summary']['verified_duties']);
        $reports = new AttendanceTimesheetReportService($this->db);
        $planned = $reports->detail(self::FILTERS, self::DAY);
        self::assertEmpty($planned['turns']);
        self::assertNotSame('D3', $planned['cell']['symbol']);
        $detail = $this->calculate();
        $rows = array_column($this->saved(), null, 'work_date');
        self::assertCount(2, $rows);
        self::assertEquals(1, $rows[self::DAY]['adjustment_paid_days']);
        self::assertEquals(0, $rows['2026-12-10']['adjustment_paid_days']);
        self::assertEquals(1, $rows['2026-12-10']['base_paid_days']);
        self::assertEquals(1, $detail['duty_adjustment_days']);
        $this->db->update('duty_types', ['code' => 'NEW', 'is_active' => 0], ['id' => 13]);
        $this->db->update('duty_policies', ['requires_attendance_log' => 1, 'policy_name' => 'V2'], ['id' => 1]);
        $api = $reports->detail(self::FILTERS, self::DAY);
        self::assertSame('D3', $api['cell']['symbol']);
        self::assertSame('approved_schedule', $api['turns'][0]['evidence']);
        self::assertFalse($api['turns'][0]['requires_attendance_log']);
        self::assertSame('Trực theo ca', $api['turns'][0]['policy_name']);
        self::assertEquals(1, $api['snapshots'][0]['result_paid_days']);
        self::assertNull($api['items'][0]['first_time_in']);
        self::assertNull($api['items'][0]['last_time_out']);
        self::assertEmpty($api['items'][0]['work_hours']);
        $view = $reports->build(self::FILTERS);
        $row = $view['groups'][0]['rows'][0];
        self::assertSame('X/NIGHT', $row['days']['2026-12-10']['symbol']);
        self::assertContains('D3', array_column($view['legend'], 'code'));
        self::assertContains('X/NIGHT', array_column($view['legend'], 'code'));
        self::assertEquals(2, $row['summary']['duty_days']);
        self::assertEquals(2, $view['groups'][0]['summary']['duty_turns']);
        self::assertEquals(1, $view['grand_total']['duty_adjustment']);
        self::assertEquals($detail['paid_work_day'], $view['grand_total']['total_work_days']);
        $book = (new AttendanceTimesheetExcelExporter())->create($view);
        $sheet = $book->getActiveSheet();
        self::assertSame('X/NIGHT', $sheet->getCell('N8')->getValue());
        self::assertSame('D3', $sheet->getCell('Q8')->getValue());
        self::assertEquals(2, $sheet->getCell('AT8')->getValue());
        self::assertEquals(2, $sheet->getCell('AU7')->getValue());
        self::assertEquals(1, $sheet->getCell('AV9')->getValue());
        $book->disconnectWorksheets();
        $this->db->update('employee_duties', ['status' => 'Cancelled'], ['employee_id' => 1]);
        $this->calculate();
        self::assertSame([], $this->saved());
    }

    public function testPolicyScopeAndMissingOrInactivePolicyNeverWaiveLogs(): void
    {
        $this->day(fields: ['in_time_root' => null, 'out_time_root' => null, 'in_time' => null, 'out_time' => null]);
        $this->turn(3);
        $this->rule(3, 1);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0, 'org_structure_id' => 12], ['id' => 1]);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
        $this->db->update('duty_policies', ['org_structure_id' => 11], ['id' => 1]);
        self::assertEquals(1, $this->calculate(true)['duty_adjustment_days']);
        $this->db->update('duty_policies', ['is_active' => 0], ['id' => 1]);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
        $this->db->update('employee_duties', ['duty_policy_id' => 99], ['employee_id' => 1]);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
    }

    public function testUnpricedTurnIsInformationalAndCannotGrantRegularHours(): void
    {
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        $this->turn(4, '2026-12-10');
        (new WorkdayAnalysisService($this->tables))->analyse('2026-12', [1], 42, false);
        $result = $this->calculate();
        self::assertEquals(0, $result['duty_adjustment_days']);
        self::assertCount(1, $this->saved());
        self::assertNull($this->saved()[0]['duty_credit_rule_id']);
        $report = new AttendanceTimesheetReportService($this->db);
        $day = $report->detail(self::FILTERS, '2026-12-10');
        self::assertEmpty($day['items'][0]['work_hours']);
        self::assertNull($day['items'][0]['first_time_in']);
        self::assertStringContainsString('NIGHT', $day['cell']['symbol']);
        self::assertStringNotContainsString('X/', $day['cell']['symbol']);
        self::assertStringContainsString('Chưa có quy tắc', implode(' ', $day['cell']['warnings']));
        $this->rule(4, 1, 'Workday');
        $this->calculate();
        self::assertCount(1, $this->saved());
        self::assertNotNull($this->saved()[0]['duty_credit_rule_id']);
    }

    public function testLegacySnapshotFallbackDoesNotGuessVerification(): void
    {
        $this->turn(3);
        $this->day();
        $this->rule(3, 1);
        $this->calculate();
        $this->db->update('duty_daily_adjustments', ['verification_snapshot' => null], ['employee_id' => 1]);
        $report = new AttendanceTimesheetReportService($this->db);
        $day = $report->detail(self::FILTERS, self::DAY);
        self::assertSame('D3', $day['cell']['symbol']);
        self::assertNull($day['turns'][0]['requires_attendance_log']);
        self::assertNull($day['turns'][0]['evidence']);
        self::assertNotEmpty($day['cell']['warnings']);
    }

    public function testLeaveAndDutyWithSameCodeRetainIndependentIdentities(): void
    {
        $this->db->update('duty_types', ['code' => 'LV-7'], ['id' => 1]);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        $this->turn(4, '2026-12-10');
        $this->rule(4, 2, 'Workday');
        $this->db->insert('leave_days', [
            'employee_id' => 1, 'leave_type_id' => 7, 'status' => 'Approved', 'duration_type' => 'Full',
            'date_start' => '2026-12-10 00:00:00', 'date_end' => '2026-12-10 00:00:00',
        ]);
        (new WorkdayAnalysisService($this->tables))->analyse('2026-12', [1], 42, false);
        $detail = $this->calculate();
        self::assertEquals(0, $detail['duty_adjustment_days']);
        self::assertEquals(0.5, $detail['paid_work_day']);
        self::assertEquals(0.5, $detail['duty_adjustments'][0]['base_paid_days']);
        $view = (new AttendanceTimesheetReportService($this->db))->build(self::FILTERS);
        $cell = $view['groups'][0]['rows'][0]['days']['2026-12-10'];
        self::assertSame('LV-7/LV-7', $cell['symbol']);
        self::assertSame(7, $cell['leave_types'][0]['id']);
        self::assertSame(1, $cell['duty']['turns'][0]['duty_type_id']);
        self::assertStringContainsString('trùng ký hiệu', implode(' ', $cell['warnings']));
        self::assertCount(2, array_filter($view['legend'], static fn($entry) => $entry['code'] === 'LV-7'));
    }

    public function testChosenPolicyAndSecondDayRestStillRequiresActualWork(): void
    {
        $this->db->insert('duty_policies', [
            'id' => 2, 'code' => 'B', 'policy_name' => 'Lịch', 'date_effective' => '2026-12-02',
            'requires_attendance_log' => 0, 'org_structure_id' => 11, 'att_grade_type_id' => 1,
        ]);
        $this->db->insert('duty_credit_rules', [
            'duty_policy_id' => 2, 'duty_mask' => 3, 'day_type' => 'Weekend',
            'date_effective' => '2026-12-01', 'target_paid_days' => 1.5,
        ]);
        $this->rule(3, 2);
        foreach (['2026-12-12', self::DAY] as $date) {
            $this->turn(3, $date);
            $this->day($date, fields: [
                'in_time_root' => null, 'out_time_root' => null, 'in_time' => null, 'out_time' => null,
            ]);
        }
        $this->db->update('employee_duties', ['duty_policy_id' => 2], ['duty_date' => self::DAY]);
        self::assertEquals(1.5, $this->calculate()['duty_adjustment_days']);
        self::assertCount(1, $this->saved());
        self::assertEquals(2, $this->saved()[0]['duty_policy_id']);
        $this->db->update('duty_policies', ['requires_attendance_log' => 0], ['id' => 1]);
        Fixture::rest($this->db, 1, '2026-12-10', '2026-12-11', 0);
        $this->day('2026-12-11', 'Workday', [
            'in_time_root' => null, 'out_time_root' => null, 'in_time' => null, 'out_time' => null,
        ]);
        $result = $this->service->calculate('2026-12', [1], 42, false);
        self::assertSame(1, $result['skipped']);
        self::assertStringContainsString('không có giờ làm', $result['details'][0]['message']);
        self::assertCount(1, $this->saved());
    }

    public function testWeekendAnalysisRecalculationAndWorkbook(): void
    {
        $this->db->update('org_rosters', ['sun_shift_id1' => null, 'sun_shift_id2' => null], ['org_structure_id' => 11]);
        $this->turn(3);
        $this->rule(3, 1);
        $this->rule(3, 2, start: '2026-12-14');
        $this->db->insert('attendance_symbols', [
            'rule_key' => 'DayDuty', 'code' => 'TD', 'label' => 'Trực ngày', 'category' => 'Trực',
            'date_effective' => '2026-12-01',
        ]);
        $analysis = new WorkdayAnalysisService($this->tables);
        $analysis->analyse('2026-12', [1], 42, false);
        self::assertSame([], $this->calculate(true)['duty_adjustments']);
        WorkdayFixture::logs($this->db, 1, self::DAY, [['08:00:00', 'In', 'A'], ['17:00:00', 'Out', 'A']]);
        $result = $analysis->analyse('2026-12', [1], 42, false)['details'][0];
        self::assertSame(1, $result['duty_summary']['verified_duties'], $result['message']);
        Configure::write('HRM.dutyCreditEnabled', false);
        $base = $this->calculate(true);
        self::assertEmpty($base['duty_adjustments']);
        Configure::write('HRM.dutyCreditEnabled', true);
        self::assertEquals(1, $this->calculate(true)['duty_adjustment_days']);
        self::assertSame([], $this->saved());
        foreach ([1, 1, 2] as $target) {
            if ($target === 2) {
                $this->rule(3, 2, start: self::DAY);
            }
            $detail = $this->calculate();
            self::assertEquals($base['paid_work_day'] + $target, $detail['paid_work_day']);
            self::assertCount(1, $this->saved());
            $row = $this->saved()[0];
            self::assertNull($row['duty_rest_id']);
            self::assertNull($row['worked_mask']);
            self::assertEquals(3, $row['verified_mask']);
            self::assertEquals(0, $row['base_paid_days']);
            self::assertEquals($target, $row['target_paid_days']);
            self::assertEquals($target, $row['adjustment_paid_days']);
            self::assertEquals($detail['paid_work_day'], $this->db->execute(
                'SELECT paid_work_day FROM attendances WHERE id = ?',
                [$row['attendance_id']],
            )->fetchColumn(0));
        }
        self::assertSame(1, $this->db->execute('SELECT COUNT(*) FROM duty_daily_adjustments')->fetchColumn(0));
        $check = file_get_contents(ROOT . '/data/duty_direct_check_20261213.sql');
        $audit = $this->db->execute($check)->fetchAll('assoc');
        self::assertCount(1, $audit);
        self::assertSame('Weekend', $audit[0]['day_type']);
        self::assertEquals(2, $audit[0]['adjustment_paid_days']);
        $reports = new AttendanceTimesheetReportService($this->db);
        $report = $reports->build(self::FILTERS);
        $person = $report['groups'][0]['rows'][0];
        $cell = $person['days'][self::DAY];
        self::assertSame('D3', $cell['symbol'], json_encode($cell, JSON_UNESCAPED_UNICODE));
        self::assertNull($person['duty_summary']['rest_days']);
        self::assertEquals(2, $person['duty_summary']['adjustment']);
        self::assertEquals($detail['paid_work_day'], $person['summary']['total_work_days']);
        $api = $reports->detail(self::FILTERS, self::DAY);
        self::assertSame($cell['symbol'], $api['cell']['symbol']);
        self::assertSame($row['employee_duty_id'], $api['snapshots'][0]['employee_duty_id']);
        $book = (new AttendanceTimesheetExcelExporter())->create($report);
        $file = tempnam(TMP, 'duty');
        try {
            (new Xlsx($book))->save($file);
            $copy = IOFactory::load($file);
            self::assertSame($cell['symbol'], $copy->getActiveSheet()->getCell('Q8')->getValue());
            self::assertEquals(2, $copy->getSheetByName('Tổng hợp trực')->getCell('I2')->getValue());
            $copy->disconnectWorksheets();
        } finally {
            $book->disconnectWorksheets();
            unlink($file);
        }
    }

    public function testMorningAfternoonCombinedHolidayAndZeroDelta(): void
    {
        $this->rule(1, 0.5);
        $this->rule(2, 0.5);
        $this->rule(3, 1);
        $this->rule(3, 1.75, 'Holiday');
        $this->rule(3, 1, 'Workday');
        $cases = [
            '2026-12-01' => [[1], 'Weekend'],
            '2026-12-02' => [[2], 'Weekend'],
            '2026-12-03' => [[1, 2], 'Weekend'],
            '2026-12-04' => [[3], 'Holiday'],
            '2026-12-05' => [[3], 'Workday'],
        ];
        foreach ($cases as $date => [$masks, $type]) {
            $this->day($date, $type);
            foreach ($masks as $mask) {
                $this->turn($mask, $date);
            }
        }
        $detail = $this->calculate();
        $days = array_column($this->saved(), null, 'work_date');
        // The automatic paid holiday already contributes one day towards the 1.75 target.
        self::assertEquals(1, $days['2026-12-04']['base_paid_days']);
        self::assertEquals(1.75, $days['2026-12-04']['target_paid_days']);
        self::assertEquals([0.5, 0.5, 1, 0.75, 0], array_column($days, 'adjustment_paid_days'));
        self::assertSame('3,4', $days['2026-12-03']['source_duty_ids']);
        self::assertEquals(4.75, $detail['paid_work_day']);
        foreach (['MorningDuty' => 'TS', 'AfternoonDuty' => 'TC', 'DayDuty' => 'TD'] as $key => $code) {
            $this->db->insert('attendance_symbols', [
                'rule_key' => $key,
                'code' => $code,
                'label' => $key,
                'category' => 'Trực',
                'date_effective' => '2026-12-01',
            ]);
        }
        $report = (new AttendanceTimesheetReportService($this->db))->build(self::FILTERS);
        self::assertEquals(5, $report['grand_total']['duty_days']);
        self::assertEquals(6, $report['grand_total']['duty_turns']);
        $days = $report['groups'][0]['rows'][0]['days'];
        foreach (['D1', 'D2', 'D1/D2', 'D3', 'X/D3'] as $index => $code) {
            $cell = $days[array_keys($cases)[$index]];
            self::assertSame($code, $cell['symbol'], json_encode($cell, JSON_UNESCAPED_UNICODE));
        }
        WorkdayFixture::employee($this->db, 2);
        Fixture::workday($this->db, 2, self::DAY);
        $other = $this->service->calculate('2026-12', [2], 42, true)['details'][0];
        self::assertEmpty($other['duty_adjustments']);
        self::assertEquals(1, $other['paid_work_day']);
    }

    public function testOnlyVerifiedNonConflictingTurnsAreEligible(): void
    {
        $this->rule(3, 1);
        $this->turn(3, status: 'Pending');
        $this->day();
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
        $this->db->update('employee_duties', ['status' => 'Approved'], ['employee_id' => 1]);
        $this->db->update('workdays', ['out_time_root' => self::DAY . ' 12:00:00'], ['employee_id' => 1]);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
        $this->db->update('workdays', ['out_time_root' => self::DAY . ' 17:00:00'], ['employee_id' => 1]);
        Fixture::overtime($this->db, 1, self::DAY);
        $preview = $this->calculate(true);
        self::assertEmpty($preview['duty_adjustments']);
        self::assertStringContainsString('tăng ca', implode(' ', $preview['duty_checks']));
        $this->db->update('overtimes', ['is_deleted' => 1], ['employee_id' => 1]);
        $this->turn(3);
        self::assertEmpty($this->calculate(true)['duty_adjustments']);
    }

    public function testNightLogsAndRestWithAnotherNightUseDifferentKeys(): void
    {
        $this->rule(4, 1.5, 'Workday');
        $this->rule(4, 1);
        Fixture::rest($this->db, 1, '2026-12-10', '2026-12-11', 0);
        Fixture::rest($this->db, 1, '2026-12-11', '2026-12-12');
        $this->db->insert('duty_credit_rules', [
            'duty_policy_id' => 1, 'rest_type' => 0, 'worked_mask' => 3, 'target_paid_days' => 2,
        ]);
        $this->day('2026-12-11', 'Workday');
        $this->day('2026-12-12', 'Workday', [
            'in_time' => null, 'out_time' => null, 'in_time_root' => null, 'out_time_root' => null,
            'leave_type_id' => 5,
        ]);
        $this->turn(4);
        $this->day(fields: [
            'shift_id' => 2, 'in_time' => '2026-12-13 22:00:00', 'out_time' => '2026-12-14 06:00:00',
            'in_time_root' => '2026-12-13 22:00:00', 'out_time_root' => '2026-12-14 06:00:00',
        ]);
        $this->calculate();
        $rows = $this->saved();
        self::assertCount(4, $rows);
        self::assertEquals([2, 1, 1.5, 1], array_column($rows, 'target_paid_days'));
        self::assertEquals(0, $rows[2]['adjustment_paid_days']);
        self::assertSame(self::DAY, $rows[3]['work_date']);
        $this->calculate();
        self::assertCount(4, $this->saved());
        $data = (new AttendanceTimesheetReportService($this->db))->build(self::FILTERS)['groups'][0]['rows'][0];
        self::assertSame(1, $data['duty_summary']['rest_days']);
        self::assertEquals(array_sum(array_column($rows, 'adjustment_paid_days')), $data['duty_summary']['adjustment']);
    }

    public function testDayNightAndRestWithANewNightRetainBothSourcesAndSymbols(): void
    {
        $this->rule(7, 1.5);
        $this->rule(4, 2, 'Workday');
        Fixture::rest($this->db, 1, '2026-12-13', '2026-12-14');
        $this->db->update('employee_duties', ['duty_type_id' => 17], ['employee_id' => 1]);
        Fixture::rest($this->db, 1, '2026-12-14', '2026-12-15');
        $this->day();
        foreach (['2026-12-14', '2026-12-15'] as $date) {
            $this->day($date, 'Workday', [
                'in_time' => null, 'out_time' => null, 'in_time_root' => null, 'out_time_root' => null,
                'leave_type_id' => 5,
            ]);
        }
        $this->calculate();
        $report = new AttendanceTimesheetReportService($this->db);
        $day = $report->detail(self::FILTERS, self::DAY);
        self::assertSame('D7', $day['cell']['symbol']);
        self::assertTrue($day['cell']['duty']['direct_credit_saved']);
        self::assertEquals(7, $day['snapshots'][0]['verified_mask']);
        $next = $report->detail(self::FILTERS, '2026-12-14');
        self::assertCount(2, $next['snapshots']);
        self::assertEquals(2, $next['snapshots'][1]['daily_total']);
        self::assertSame('RT/NIGHT', $next['cell']['symbol'], json_encode($next['cell'], JSON_UNESCAPED_UNICODE));
        self::assertEquals(2, array_sum(array_column($next['snapshots'], 'adjustment_paid_days')));
    }

    public function testChangedApprovalAndProtectedPeriodDoNotReplaceSnapshots(): void
    {
        $this->day();
        $this->turn(3);
        $this->rule(3, 1);
        $this->calculate();
        $before = $this->saved();
        Configure::write('HRM.attendanceReplaceEnabled', false);
        self::assertSame(1, $this->service->calculate('2026-12', [1], 42, false)['skipped']);
        Configure::write('HRM.attendanceReplaceEnabled', true);
        $result = $this->service->calculate('2026-12', [1], 42, false, function (): void {
            $this->db->update('employee_duties', ['status' => 'Cancelled'], ['employee_id' => 1]);
        });
        self::assertSame(1, $result['skipped']);
        self::assertSame($before, $this->saved());
    }
}
