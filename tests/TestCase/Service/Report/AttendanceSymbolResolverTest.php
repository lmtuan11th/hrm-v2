<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Report;

use App\Service\AttendanceSymbolService;
use App\Service\Report\AttendanceSymbolResolver;
use App\Test\Support\TimesheetFixture;
use PHPUnit\Framework\TestCase;

final class AttendanceSymbolResolverTest extends TestCase
{
    private const ITEM = [
        'workday_type' => 'Workday',
        'shift_id' => 5,
        'shift_hours' => 6,
        'work_hours' => 6,
        'first_time_in' => '2026-01-31 22:00:00',
        'last_time_out' => '2026-02-01 05:00:00',
        'break_time_start' => '2026-02-01 01:00:00',
        'break_time_end' => '2026-02-01 02:00:00',
    ];

    public function testSavedShiftAndLeaveEvidence(): void
    {
        [$db] = TimesheetFixture::environment();
        $resolver = new AttendanceSymbolResolver(new AttendanceSymbolService($db));
        $first = ['last_time_out' => '2026-02-01 01:00:00', 'work_hours' => 3];
        $last = ['first_time_in' => '2026-02-01 02:00:00', 'work_hours' => 3];
        $absent = ['work_hours' => 0, 'first_time_in' => null, 'last_time_out' => null];
        $resolve = static fn(array $row) => $resolver->resolve('2026-01-31', [$row + self::ITEM])['symbol'];
        self::assertSame('X', $resolve([]));
        self::assertSame('X/2', $resolve(['work_hours' => 3]));
        self::assertSame('X/Nc', $resolve($first));
        self::assertSame('Ns/X', $resolve($last));
        $kinds = ['P' => 'Annual', 'B' => 'Compensatory', 'O' => 'Unpaid',
            'CT' => 'Trip', 'CĐ' => 'Special', 'Ho' => 'Study'];
        foreach ($kinds as $kind => $rule) {
            $bucket = ['leave_type_id1' => 9, 'leaves' => [9 => ['kind' => $rule]]];
            $field = $kind === 'O' ? 'un_paid_leave_hours' : 'paid_leave_hours';
            $half = $bucket + ['leave_hours1' => 3, $field => 3];
            self::assertSame("X/$kind", $resolve($first + $half));
            self::assertSame("$kind/X", $resolve($last + $half));
            self::assertNull($resolve(['work_hours' => 3] + $half));
            self::assertSame($kind === 'O' ? null : $kind, $resolve($absent + $bucket + ['leave_hours1' => 6, $field => 6]));
        }
        $unknown = ['leave_type_id1' => 1, 'leave_hours1' => 6, 'paid_leave_hours' => 6];
        self::assertNull($resolve($absent + $unknown));
        self::assertSame('Nn', $resolve($absent + $unknown + ['leaves' => [1 => ['code' => 'Nn']]]));
        self::assertNull($resolve($absent));
        self::assertNull($resolver->resolve('2026-01-31', [self::ITEM, self::ITEM])['symbol']);
        self::assertSame('OFF', $resolve($absent + ['workday_type' => 'Weekend', 'shift_id' => null]));
        self::assertNull($resolve($absent + ['workday_type' => 'Weekend', 'shift_id' => null, 'weekend_hours' => 4]));
        $holiday = ['workday_type' => 'Holiday'];
        self::assertNull($resolve($holiday));
        self::assertSame('TL', $resolve($holiday + ['holiday_hours' => 6]));
        self::assertSame('L', $resolve($holiday + $absent + $unknown + ['leaves' => [1 => ['kind' => 'Holiday']]]));
        $partial = $holiday + [
            'holiday_hours' => 3, 'leave_hours1' => 3, 'paid_leave_hours' => 3,
            'leave_type_id1' => 1, 'leaves' => [1 => ['kind' => 'Holiday']],
        ];
        self::assertSame('TL/L', $resolve($first + $partial));
        self::assertSame('L/TL', $resolve($last + $partial));
    }

    public function testSnapshotNotCurrentPolicy(): void
    {
        [$db] = TimesheetFixture::environment();
        $resolver = new AttendanceSymbolResolver(new AttendanceSymbolService($db));
        foreach ([[0, 1, 'RT'], [1, 1.5, 'X/RT'], [3, 2, 'RT/X'], [2, 0.5, null]] as [$mask, $target, $code]) {
            $snapshot = [
                'worked_mask' => $mask, 'target_paid_days' => $target,
                'base_paid_days' => 0.5, 'adjustment_paid_days' => $target - 0.5,
            ];
            self::assertSame($code, $resolver->resolve('2026-01-31', [self::ITEM], [$snapshot])['symbol']);
            foreach (['paid_leave_hours', 'is_holiday', 'weekend_hours', 'holiday_night_hours'] as $field) {
                self::assertNull($resolver->resolve('2026-01-31', [[$field => 1] + self::ITEM], [$snapshot])['symbol']);
            }
        }
    }
}
