<?php

declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AttendanceLegacyEngine;
use App\Service\AttendanceLegacyWorkday;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AttendanceDailyFormulaTest extends TestCase
{
    private function input(): array
    {
        $date = '2025-12-03';
        return [
            'employee' => ['id' => 1],
            'attendance_month' => '2025-12-01',
            'period' => ['attendance_from' => '2025-12-01', 'attendance_to' => '2025-12-31'],
            'grade_type' => [
                'method_count_type' => 'Addition',
                'tracking_method_type' => 'InOut',
                'std_work_day' => 'CountDay - CountSun',
                'holiday_leave_id' => 1,
                'business_leave_id' => 1,
                'pregnant_leave_id' => 1,
                'miss_in_out_leave_id' => 2,
            ],
            'shifts' => [1 => ['work_hours' => 8, 'paid_hours' => 8]],
            'workdays' => [[
                'work_date' => $date,
                'workday_type' => 'Workday',
                'shift_id' => 1,
                'in_time' => "$date 08:00:00",
                'out_time' => "$date 17:00:00",
            ]],
            'leave_types' => [1 => ['company_rate' => 50], 2 => ['company_rate' => 0]],
        ];
    }

    public function testZeroHourFieldsAllowDailyFormulaAndNonzeroHoursPreserveExclusions(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $input['grade_type']['paid_work_day_formula'] = 'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)';
        foreach ([
            'pregnancy_hours', 'weekend_hours', 'weekend_night_hours', 'holiday_hours', 'holiday_night_hours',
        ] as $field) {
            foreach ([null, 0, 0.0, '0', '0.00', '0.0000'] as $zero) {
                $case = $input;
                $case['workdays'][0][$field] = $zero;
                $data = $engine->calculateEmployee($case);
                self::assertSame(
                    1.0,
                    $data['items'][0]['paid_work_day_formula_result'] ?? null,
                    $field . ' = ' . var_export($zero, true),
                );
            }
            foreach (['0.50', 1, '1.00'] as $nonzero) {
                $case = $input;
                $case['workdays'][0][$field] = $nonzero;
                $data = $engine->calculateEmployee($case);
                self::assertArrayNotHasKey('paid_work_day_formula_result', $data['items'][0], $field);
                unset($case['grade_type']['paid_work_day_formula']);
                self::assertSame($engine->calculateEmployee($case), $data);
            }
        }
    }

    public function testDailyFormulaWithDecimalHoursAndLateEarlyMinutes(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $input['grade_type']['paid_work_day_formula'] = 'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)';
        $input['workdays'][0] += [
            'pregnancy_hours' => '0.00',
            'weekend_hours' => '0.00',
            'weekend_night_hours' => '0.00',
            'holiday_hours' => '0.00',
            'holiday_night_hours' => '0.00',
        ];
        foreach ([[0, 0, 1.0], [25, 0, 0.0], [0, 45, 0.0], [25, 45, 0.0]] as [$late, $early, $expected]) {
            $case = $input;
            $case['workdays'][0]['late_min'] = $case['workdays'][0]['late_min_round'] = $late;
            $case['workdays'][0]['early_min'] = $case['workdays'][0]['early_min_round'] = $early;
            $data = $engine->calculateEmployee($case);
            self::assertSame($expected, $data['header']['paid_work_day']);
            self::assertSame($expected, $data['items'][0]['paid_work_day_formula_result'] ?? null);
            unset($case['grade_type']['paid_work_day_formula']);
            $original = $engine->calculateEmployee($case);
            unset($data['items'][0]['paid_work_day_formula_result'], $data['header']['paid_work_day']);
            unset($original['header']['paid_work_day']);
            self::assertSame($original, $data);
        }
    }

    public function testMinutesAndDayContext(): void
    {
        $engine = new AttendanceLegacyEngine();
        $workday = new AttendanceLegacyWorkday();
        $input = $this->input();
        $input['grade_type']['paid_work_day_formula'] = 'IF(LateEarlyMin > 30, BasePaidDays / 2, BasePaidDays)';
        foreach ([[0, 0], [25, 0], [0, 20], [25, 20]] as [$late, $early]) {
            $input['workdays'][0]['late_min'] = $late ?: null;
            $input['workdays'][0]['early_min'] = $early ?: null;
            $input['workdays'][0]['late_min_round'] = $workday->roundMinutes(
                $late ?: null,
                'LateMin',
                'MAX(0, LateMin - 5)',
            );
            $input['workdays'][0]['early_min_round'] = $workday->roundMinutes(
                $early ?: null,
                'EarlyMin',
                'IF(EarlyMin <= 5, 0, EarlyMin)',
            );
            $data = $engine->calculateEmployee($input);
            $total = max(0, $late - 5) + $early;
            $base = 1 - $total / 480;
            $expected = round($total > 30 ? $base / 2 : $base, 6);
            self::assertSame($expected, $data['header']['paid_work_day']);
            self::assertSame($expected, $data['items'][0]['paid_work_day_formula_result']);
            self::assertEqualsWithDelta($base * 8, $data['items'][0]['work_paid_hours'], 1e-10);
            self::assertSame($late ?: null, $data['items'][0]['late_min']);
        }
        $input['grade_type']['paid_work_day_formula'] = 'IF(HasTimeIn AND HasTimeOut AND HasFullInOut AND '
            . 'IsWorkday AND NOT IsHoliday AND NOT IsWeekend AND ShiftHours == 8 AND ShiftPaidHours == 8 AND '
            . 'LateMinRaw == 25 AND EarlyMinRaw == 20 AND LateMin == 20 AND EarlyMin == 20 AND '
            . 'PaidLeaveHours == 0 AND UnpaidLeaveHours == 0 AND WorkHours == WorkPaidHours, 1, 0)';
        self::assertSame(1.0, $engine->calculateEmployee($input)['header']['paid_work_day']);
        $input['grade_type']['paid_work_day_formula'] = 'IF(LateEarlyMin > 30, 0, BasePaidDays)';
        self::assertSame(0.0, $engine->calculateEmployee($input)['header']['paid_work_day']);
    }

    public function testExceptionsRetainEachLegacyRowAndHeader(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $date = $input['workdays'][0]['work_date'];
        $range = ['date_start' => $date, 'date_end' => $date];
        $normal = $input['workdays'][0];
        $cases = [
            'missing in' => ['workdays' => [['in_time' => null] + $normal]],
            'missing out' => ['workdays' => [['out_time' => null] + $normal]],
            'missing both' => ['workdays' => [['in_time' => null, 'out_time' => null] + $normal]],
            'weekend' => ['workdays' => [['workday_type' => 'Weekend'] + $normal]],
            'holiday' => ['workdays' => [['workday_type' => 'Holiday'] + $normal]],
            'holiday conflict' => ['holidays' => [['holiday_date' => $date]]],
            'missing shift' => ['shifts' => []],
            'multi shift' => ['workdays' => [$normal, ['shift_id' => 2] + $normal]],
            'maternity' => ['maternities' => [$range]],
            'trip' => ['business_trips' => [['date_start_actual' => $date, 'date_end_actual' => $date]]],
            'duty' => ['duty_days' => [$date => ['turns' => [['status' => 'Approved']]]]],
            'rest' => ['duty_days' => [$date => ['rests' => [['status' => 'Approved']]]]],
            'NoInOut' => ['grade_type' => ['tracking_method_type' => 'NoInOut'] + $input['grade_type']],
            'Subtraction' => ['grade_type' => ['method_count_type' => 'Subtraction'] + $input['grade_type']],
        ];
        foreach ([['Full', 1], ['FirstHalfShift', 1], ['LastHalfShift', 2], ['Full', 2]] as [$duration, $type]) {
            $cases[$duration . $type] = ['leaves' => [$range + ['duration_type' => $duration, 'leave_type_id' => $type]]];
        }
        foreach ($cases as $label => $change) {
            $case = $change + $input;
            $original = $engine->calculateEmployee($case);
            $case['grade_type']['paid_work_day_formula'] = '0';
            self::assertSame($original, $engine->calculateEmployee($case), $label);
        }
        $paid = $engine->calculateEmployee($cases['Full1'] + $input);
        self::assertSame(8.0, $paid['header']['paid_leave_hours']);
        self::assertSame(0.5, $paid['header']['paid_work_day']);
    }

    public function testPaidLeaveRatesAndWorkingTimeWithAndWithoutFormula(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $date = $input['workdays'][0]['work_date'];
        $input['leave_types'][2]['insurance_rate'] = 1;
        foreach ([null, 'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)'] as $expression) {
            $input['grade_type']['paid_work_day_formula'] = $expression;
            foreach ([
                ['Full', '1.00', 1.0], ['FirstHalfShift', '1.00', 1.0],
                ['FirstHalfShift', '0.00', 0.5], ['Full', '0.00', 0.0],
                ['Full', '0.50', 0.5], ['Full', '50.00', 0.5], ['Full', '100.00', 1.0],
                ['Full', null, 0.0], ['LastHalfShift', '0.50', 0.75],
            ] as [$duration, $rate, $expected]) {
                $input['leave_types'][1] = ['company_rate' => $rate, 'insurance_rate' => 1];
                $input['leaves'] = [[
                    'date_start' => $date, 'date_end' => $date, 'duration_type' => $duration, 'leave_type_id' => 1,
                ]];
                $data = $engine->calculateEmployee($input);
                self::assertSame($expected, $data['header']['paid_work_day']);
                self::assertArrayNotHasKey('paid_work_day_formula_result', $data['items'][0]);
                self::assertEquals($duration === 'Full' ? 0.0 : 4.0, $data['items'][0]['work_paid_hours']);
            }
            unset($input['leaves']);
            $missing = $input;
            $missing['workdays'][0]['in_time'] = null;
            self::assertSame(0.0, $engine->calculateEmployee($missing)['header']['paid_work_day']);
            $input['leave_types'][1]['company_rate'] = '1.00';
            foreach ([
                ['workdays' => [['workday_type' => 'Holiday'] + $input['workdays'][0]]],
                ['business_trips' => [['date_start_actual' => $date, 'date_end_actual' => $date]]],
                ['maternities' => [['date_start' => $date, 'date_end' => $date]]],
            ] as $exception) {
                self::assertSame(1.0, $engine->calculateEmployee($exception + $input)['header']['paid_work_day']);
            }
        }
    }

    public function testLeaveCoverageUsesShiftHoursAndDoesNotCountOverlappingIntervalsTwice(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $date = $input['workdays'][0]['work_date'];
        $input['leave_types'][1]['company_rate'] = '1.00';
        $input['leave_types'][3] = ['company_rate' => '0.50'];
        $leave = ['date_start' => $date, 'date_end' => $date, 'leave_type_id' => 1];
        $first = ['duration_type' => 'FirstHalfShift'] + $leave;
        $last = ['duration_type' => 'LastHalfShift', 'leave_type_id' => 3] + $leave;
        $full = ['duration_type' => 'Full'] + $leave;
        foreach ([6, 8, 10] as $paidHours) {
            $input['shifts'][1]['paid_hours'] = $paidHours;
            foreach ([[[$full], 1.0], [[$first], 1.0], [[$first, $last], 0.75]] as [$leaves, $expected]) {
                $input['leaves'] = $leaves;
                $data = $engine->calculateEmployee($input);
                self::assertEqualsWithDelta($expected, $data['header']['paid_work_day'], 0.000001);
                $raw = max(0, $paidHours - ($leaves === [$first] ? 4 : 8));
                self::assertEquals($raw, $data['items'][0]['work_paid_hours']);
            }
        }
        $input['shifts'][1]['paid_hours'] = 8;
        $input['leaves'] = [$full, $first, $last];
        self::assertSame(1.0, $engine->calculateEmployee($input)['header']['paid_work_day']);
        $input['leaves'] = [$full];
        $input['shifts'][2] = ['work_hours' => 6, 'paid_hours' => 7];
        $input['workdays'][] = ['shift_id' => 2] + $input['workdays'][0];
        self::assertSame(1.0, $engine->calculateEmployee($input)['header']['paid_work_day']);
        array_pop($input['workdays']);
        $input['leaves'] = [
            ['duration_type' => 'MiddleShift', 'date_start' => "$date 09:00:00", 'date_end' => "$date 11:00:00"] + $leave,
            ['duration_type' => 'MiddleShift', 'date_start' => "$date 10:00:00", 'date_end' => "$date 12:00:00"] + $leave,
        ];
        $result = $engine->calculateEmployee($input);
        self::assertSame(0.875, $result['header']['paid_work_day']);
        self::assertSame(4.0, $result['items'][0]['paid_leave_hours']);
        $input['workdays'][0]['resolved_shift_times'] = [
            'shift_start' => "$date 08:00:00", 'shift_end' => "$date 17:00:00",
            'break_start' => "$date 12:00:00", 'break_end' => "$date 13:00:00",
        ];
        $input['leaves'] = [
            ['duration_type' => 'MiddleShift', 'date_start' => "$date 11:00:00", 'date_end' => "$date 14:00:00"] + $leave,
        ];
        $result = $engine->calculateEmployee($input);
        self::assertSame(2.0, $result['items'][0]['paid_leave_hours']);
        self::assertSame(1.0, $result['header']['paid_work_day']);
        $input['grade_type']['method_count_type'] = 'Subtraction';
        $input['leaves'] = [$last];
        self::assertSame(27.0, $engine->calculateEmployee($input)['header']['paid_work_day']);
        $input['leaves'] = [['leave_type_id' => 2] + $last];
        self::assertSame(26.5, $engine->calculateEmployee($input)['header']['paid_work_day']);
    }

    public function testOvertimeAndBlankFormula(): void
    {
        $engine = new AttendanceLegacyEngine();
        $input = $this->input();
        $input['overtimes'] = [[
            'work_date' => '2025-12-03', 'approved_hours' => 2, 'register_hours1' => 2, 'overtime_type_id1' => 1,
        ]];
        foreach (['Workday', 'Weekend'] as $type) {
            $input['workdays'][0]['workday_type'] = $type;
            $baseline = $engine->calculateEmployee($input);
            foreach ([null, '', '  '] as $blank) {
                $input['grade_type']['paid_work_day_formula'] = $blank;
                self::assertSame($baseline, $engine->calculateEmployee($input));
            }
            $input['grade_type']['paid_work_day_formula'] = '0';
            $data = $engine->calculateEmployee($input);
            self::assertSame($baseline['header']['overtime_hours1'], $data['header']['overtime_hours1']);
            self::assertSame($baseline['items'][0]['overtime_hours1'], $data['items'][0]['overtime_hours1']);
            if ($type === 'Weekend') {
                self::assertSame($baseline, $data);
            }
            unset($input['grade_type']['paid_work_day_formula']);
        }
    }

    public function testMissingProcessedMinutesAreNotInvented(): void
    {
        $input = $this->input();
        $input['workdays'][0]['late_min'] = 10;
        $input['grade_type']['paid_work_day_formula'] = 'LateEarlyMin';
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('LateEarlyMin');
        (new AttendanceLegacyEngine())->calculateEmployee($input);
    }

    public function testInvalidConfigurationFailsEvenOnExcludedDay(): void
    {
        $input = $this->input();
        $input['workdays'][0]['workday_type'] = 'Weekend';
        $input['grade_type']['paid_work_day_formula'] = 'IF(1, 0, Unknown)';
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unknown');
        (new AttendanceLegacyEngine())->calculateEmployee($input);
    }
}
