<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\LeaveBudgetCalculator;
use App\Service\LeaveBudgetFormula;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Verify annual leave rules on synthetic source contexts. */
final class LeaveBudgetCalculatorTest extends TestCase
{
    private function context(): array
    {
        $roster = ['id' => 10, 'org_structure_id' => 1, 'date_effective' => '2025-01-01 00:00:00'];
        foreach (['mon', 'tue', 'wed', 'thu', 'fri'] as $day) {
            $roster[$day . '_shift_id1'] = $roster[$day . '_shift_id2'] = 1;
        }

        return [
            'employee' => ['id' => 1, 'annual_leave_days' => null, 'date_employment' => '2025-01-01', 'date_quit' => null],
            'grade' => ['annual_leave_on_year' => 12, 'annual_leave_formula' => '[Budget] / 12 * MonthNumber'],
            'histories' => [
                ['id' => 1, 'date_effective' => '2025-01-01 00:00:00', 'org_structure_id' => 1, 'position_id' => 1, 'job_title_id' => 1],
            ],
            'positions' => [1 => ['id' => 1, 'annual_leave_days' => null]],
            'job_titles' => [1 => ['id' => 1, 'annual_leave_days' => null]],
            'rosters' => [],
            'org_rosters' => [$roster],
            'shifts' => [1 => ['id' => 1, 'time_start' => '2000-01-01 08:00:00', 'time_end' => '2000-01-01 17:00:00', 'paid_hours' => 8]],
            'leaves' => [],
            'holiday_dates' => [],
            'header' => [],
        ];
    }

    public function testCumulativeUsageAndHoliday(): void
    {
        $c = $this->context();
        $c['leaves'] = [
            ['date_start' => '2026-01-05 00:00:00', 'date_end' => '2026-01-05 23:59:59', 'duration_type' => 'Full'],
            ['date_start' => '2026-02-02 00:00:00', 'date_end' => '2026-02-02 23:59:59', 'duration_type' => 'FirstHalfShift'],
            ['date_start' => '2026-02-03 00:00:00', 'date_end' => '2026-02-03 23:59:59', 'duration_type' => 'Full'],
            ['date_start' => '2026-02-04 08:00:00','date_end' => '2026-02-04 10:00:00', 'duration_type' => 'MiddleShift'],
            ['date_start' => '2026-02-07 00:00:00', 'date_end' => '2026-02-07 23:59:59', 'duration_type' => 'Full'],
        ];
        $c['holiday_dates']['2026-02-03'] = true;
        $result = (new LeaveBudgetCalculator())->calculate(2026, $c);
        self::assertEqualsWithDelta(12, $result['base_annual_entitlement'], 1e-8);
        self::assertCount(12, $result['details']);
        self::assertEqualsWithDelta(1, $result['details'][0]['used'], 1e-8);
        self::assertEqualsWithDelta(0.75, $result['details'][1]['used_in_month'], 1e-8);
        self::assertEqualsWithDelta(1.75, $result['details'][1]['used'], 1e-8);
        self::assertEqualsWithDelta(0.25, $result['details'][1]['remain'], 1e-8);
    }

    public function testEmployeeOverrideZeroTakesPrecedence(): void
    {
        $c = $this->context();
        $c['employee']['annual_leave_days'] = 0;
        $c['positions'][1]['annual_leave_days'] = 14;
        $c['job_titles'][1]['annual_leave_days'] = 16;
        self::assertEqualsWithDelta(0, (new LeaveBudgetCalculator())->calculate(2026, $c)['base_annual_entitlement'], 1e-8);
    }

    public function testEffectiveJobTitleChange(): void
    {
        $c = $this->context();
        $c['job_titles'][2] = ['id' => 2, 'annual_leave_days' => 16];
        $c['histories'][0]['date_expiry'] = '2026-06-30 00:00:00';
        $c['histories'][] = ['id' => 2, 'date_effective' => '2026-07-01 00:00:00', 'org_structure_id' => 1, 'position_id' => 1, 'job_title_id' => 2];
        self::assertEqualsWithDelta(14, (new LeaveBudgetCalculator())->calculate(2026, $c)['base_annual_entitlement'], 1e-8);
    }

    public function testHireMidYear(): void
    {
        $c = $this->context();
        $c['employee']['date_employment'] = '2026-07-01';
        self::assertEqualsWithDelta(6, (new LeaveBudgetCalculator())->calculate(2026, $c)['base_annual_entitlement'], 1e-8);
    }

    public function testCarryConsumedFirstAndExpiresInclusively(): void
    {
        $c = $this->context();
        $c['header'] = ['addin_last_year' => 3, 'expire_last_year' => '2026-03-31'];
        $c['leaves'] = [
            ['date_start' => '2026-01-05 00:00:00', 'date_end' => '2026-01-05 23:59:59', 'duration_type' => 'Full'],
            ['date_start' => '2026-03-31 00:00:00', 'date_end' => '2026-03-31 23:59:59', 'duration_type' => 'Full'],
            ['date_start' => '2026-04-01 00:00:00', 'date_end' => '2026-04-01 23:59:59', 'duration_type' => 'Full'],
        ];
        $rows = (new LeaveBudgetCalculator())->calculate(2026, $c)['details'];
        self::assertEqualsWithDelta(1, $rows[0]['used_last_year'], 1e-8);
        self::assertEqualsWithDelta(2, $rows[0]['remain_last_year'], 1e-8);
        self::assertEqualsWithDelta(2, $rows[2]['used_last_year'], 1e-8);
        self::assertEqualsWithDelta(1, $rows[2]['expired_last_year'], 1e-8);
        self::assertEqualsWithDelta(0, $rows[2]['remain_last_year'], 1e-8);
        self::assertEqualsWithDelta(3, $rows[3]['used'], 1e-8);
        self::assertEqualsWithDelta(3, $rows[3]['remain'], 1e-8);
    }

    public function testCarryCannotBeIncludedInFormulaTwice(): void
    {
        $this->expectException(RuntimeException::class);
        $c = $this->context();
        $c['grade']['annual_leave_formula'] = 'Budget + AddinLastYear';
        (new LeaveBudgetCalculator())->calculate(2026, $c);
    }

    public function testUnsupportedRedCalcExpressionFailsClosed(): void
    {
        $this->expectException(RuntimeException::class);
        (new LeaveBudgetFormula())->evaluate('IF([IsHire], 0, [Budget])', ['IsHire' => 1, 'Budget' => 12]);
    }

    public function testMissingFormula(): void
    {
        $this->expectException(RuntimeException::class);
        $c = $this->context();
        $c['grade']['annual_leave_formula'] = '';
        (new LeaveBudgetCalculator())->calculate(2026, $c);
    }

    public function testNightShiftAnchorsUsageBeforeExpiryAndYearBoundary(): void
    {
        $c = $this->context();
        $c['header'] = ['addin_last_year' => 0.5, 'expire_last_year' => '2026-03-31'];
        $c['shifts'][1] = [
            'id' => 1, 'time_start' => '2000-01-01 22:00:00', 'time_end' => '2000-01-01 06:00:00',
            'paid_hours' => 8,
        ];
        $c['leaves'] = [
            [
                'date_start' => '2026-04-01 00:00:00', 'date_end' => '2026-04-01 04:00:00',
                'duration_type' => 'MiddleShift',
            ],
            [
                'date_start' => '2027-01-01 01:00:00', 'date_end' => '2027-01-01 03:00:00',
                'duration_type' => 'MiddleShift',
            ],
        ];
        $months = (new LeaveBudgetCalculator())->calculate(2026, $c)['details'];
        self::assertEquals(0.5, $months[2]['used_in_month']);
        self::assertEquals(0.5, $months[2]['used_last_year']);
        self::assertEquals(0, $months[3]['used_in_month']);
        self::assertEquals(0.25, $months[11]['used_in_month']);
        self::assertEquals(0.75, $months[11]['used']);
    }

    public function testOverlappingQuarterDaysRejectedEvenBelowOneDay(): void
    {
        $c = $this->context();
        $c['leaves'] = [
            [
                'date_start' => '2026-02-02 08:00:00', 'date_end' => '2026-02-02 10:00:00',
                'duration_type' => 'MiddleShift',
            ],
            [
                'date_start' => '2026-02-02 09:00:00', 'date_end' => '2026-02-02 11:00:00',
                'duration_type' => 'MiddleShift',
            ],
        ];
        $this->expectExceptionMessage('chồng lấn');
        (new LeaveBudgetCalculator())->calculate(2026, $c);
    }

    public function testQuitDateExcludedAndNegativeBalancePreserved(): void
    {
        $c = $this->context();
        $c['employee']['date_quit'] = '2026-07-01';
        $c['grade']['annual_leave_formula'] = '0';
        $c['leaves'] = [
            [
                'date_start' => '2026-06-30 00:00:00', 'date_end' => '2026-07-02 23:59:59',
                'duration_type' => 'Full',
            ],
        ];
        $data = (new LeaveBudgetCalculator())->calculate(2026, $c);
        self::assertEquals(6, $data['base_annual_entitlement']);
        self::assertEquals(1, $data['details'][5]['used']);
        self::assertEquals(0, $data['details'][6]['used_in_month']);
        self::assertEquals(-1, $data['details'][11]['remain']);
    }

    public function testFormulaProbationSeniorityAndPositionPrecedence(): void
    {
        $c = $this->context();
        $c['employee']['date_end_probation'] = '2026-03-15';
        $c['positions'][1]['annual_leave_days'] = 18;
        $c['grade']['annual_leave_formula'] = 'Budget + MonthSeniority / 12 - IsProbation';
        $data = (new LeaveBudgetCalculator())->calculate(2026, $c);
        self::assertEquals(18, $data['base_annual_entitlement']);
        self::assertEquals(18, $data['details'][0]['budget']);
        self::assertEquals(18.1667, $data['details'][2]['budget']);
        self::assertEquals(19.25, $data['details'][3]['budget']);
    }

    public function testHalfDayCombinationAndCarryExhaustion(): void
    {
        $c = $this->context();
        $c['header'] = ['addin_last_year' => 0.25, 'expire_last_year' => '2026-06-30'];
        foreach (['FirstHalfShift', 'LastHalfShift'] as $duration) {
            $c['leaves'][] = [
                'date_start' => '2026-02-02 00:00:00', 'date_end' => '2026-02-02 23:59:59',
                'duration_type' => $duration,
            ];
        }
        $rows = (new LeaveBudgetCalculator())->calculate(2026, $c)['details'];
        self::assertEquals(1, $rows[1]['used_in_month']);
        self::assertEquals(0.25, $rows[1]['used_last_year']);
        self::assertEquals(0, $rows[1]['remain_last_year']);
        self::assertEquals(1.25, $rows[1]['remain']);
        self::assertEquals(0, $rows[5]['expired_last_year']);
    }

    public function testUnknownRosterCannotTurnAnApprovedLeaveIntoZero(): void
    {
        $c = $this->context();
        $c['org_rosters'] = [];
        $c['leaves'] = [[
            'date_start' => '2026-02-02 00:00:00', 'date_end' => '2026-02-02 23:59:59',
            'duration_type' => 'Full',
        ]];
        $this->expectExceptionMessage('Thiếu lịch làm việc');
        (new LeaveBudgetCalculator())->calculate(2026, $c);
    }

    public function testHistoryOverlapCannotBeSilentlyResolved(): void
    {
        $c = $this->context();
        $c['histories'][] = ['id' => 2, 'date_effective' => '2026-03-01', 'org_structure_id' => 1];
        $this->expectExceptionMessage('Lịch sử công tác chồng lấn');
        (new LeaveBudgetCalculator())->calculate(2026, $c);
    }

    public function testMiddleShiftUsesPaidHoursAndLegacyBreakTreatment(): void
    {
        $c = $this->context();
        $c['shifts'][1]['paid_hours'] = 6;
        $c['shifts'][1]['work_hours'] = 8;
        $c['shifts'][1]['break_time_start'] = '2000-01-01 12:00:00';
        $c['shifts'][1]['break_time_end'] = '2000-01-01 13:00:00';
        $c['leaves'] = [[
            'date_start' => '2026-02-02 11:00:00', 'date_end' => '2026-02-02 14:00:00',
            'duration_type' => 'MiddleShift',
        ]];
        $rows = (new LeaveBudgetCalculator())->calculate(2026, $c)['details'];
        self::assertEquals(0.5, $rows[1]['used_in_month']);
    }

    public function testProrationRoundingCandidateFromReference(): void
    {
        $c = $this->context();
        $c['employee']['annual_leave_days'] = 13;
        $c['employee']['date_employment'] = '2026-07-01';
        self::assertEquals(7, (new LeaveBudgetCalculator())->calculate(2026, $c)['base_annual_entitlement']);
        $c['employee']['annual_leave_days'] = 12;
        $c['employee']['date_employment'] = '2026-07-15';
        self::assertEquals(6, (new LeaveBudgetCalculator())->calculate(2026, $c)['base_annual_entitlement']);
    }
}
