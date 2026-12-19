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
        self::assertSame('TD', $cell['symbol'], json_encode($cell, JSON_UNESCAPED_UNICODE));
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
        self::assertEquals([0.5, 0.5, 1, 1.75, 0], array_column($days, 'adjustment_paid_days'));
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
        $days = $report['groups'][0]['rows'][0]['days'];
        foreach (['TS', 'TC', 'TD', 'TD', 'TD'] as $index => $code) {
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
        self::assertSame('Tn/T', $day['cell']['symbol']);
        self::assertTrue($day['cell']['duty']['direct_credit_saved']);
        self::assertEquals(7, $day['snapshots'][0]['verified_mask']);
        $next = $report->detail(self::FILTERS, '2026-12-14');
        self::assertCount(2, $next['snapshots']);
        self::assertSame('RT/T', $next['cell']['symbol'], json_encode($next['cell'], JSON_UNESCAPED_UNICODE));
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
