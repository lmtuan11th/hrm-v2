<?php
declare(strict_types=1);

namespace App\Test\Support;

use Cake\Database\Connection;
use DateTimeImmutable;

/** Synthetic inputs for integration tests and the separate CLI benchmark. */
final class TimesheetFixture
{
    /** Uses only an in-memory database with schema metadata from the local reference. */
    public static function environment(bool $direct = false): array
    {
        [$db, $tables] = AttendanceFixture::environment(extraAliases: [
            'Contracts', 'EmployeeTypes', 'Locations',
        ], direct: $direct);
        $tables->setConfig('AttendanceSymbols', ['connection' => $db]);
        AttendanceFixture::createSchema($db, ['attendance_symbols'], ROOT . '/data/attendance_symbols.sql');
        AttendanceFixture::calendars($db);
        $sql = file_get_contents(ROOT . '/data/attendance_symbols_seed.sql');
        $db->execute(str_replace('NOW()', 'CURRENT_TIMESTAMP', $sql));

        return [$db, $tables];
    }

    /** Shift start and end are on the stored attendance date. */
    public static function populate(Connection $db, int $count, string $month = '2025-12'): void
    {
        $start = new DateTimeImmutable($month . '-01');
        $days = (int)$start->format('t');
        $db->transactional(static function () use ($db, $count, $month, $days) {
            for ($id = 1; $id <= $count; $id++) {
                WorkdayFixture::employee($db, $id, [
                    'code' => sprintf('%05d', $id), 'employee_name' => $id === 1 ? '=1+1' : 'Nhân viên ' . $id,
                    'date_employment' => '2025-11-01', 'org_structure_id' => 12,
                ], org: $id % 2 ? 11 : 12);
                $db->insert('attendances', [
                    'id' => $id, 'employee_id' => $id, 'attendance_month' => "$month-01 00:00:00",
                    'work_history_id' => $id, 'real_work_day' => $days, 'paid_work_day' => $days,
                    'anl_day_available' => 9, 'anl_day_using' => 0, 'anl_day_addin' => 0, 'anl_day_remain' => -1,
                ]);
                $query = $db->insertQuery()->insert([
                    'attendance_id', 'attendance_date', 'workday_type', 'shift_id',
                    'work_hours', 'work_paid_hours', 'first_time_in', 'last_time_out',
                ])->into('attendance_items');
                for ($n = 1; $n <= $days; $n++) {
                    $date = sprintf('%s-%02d', $month, $n);
                    $query->values([
                        'attendance_id' => $id, 'attendance_date' => "$date 00:00:00", 'workday_type' => 'Workday',
                        'shift_id' => 1, 'work_hours' => 8, 'work_paid_hours' => 8,
                        'first_time_in' => "$date 08:00:00", 'last_time_out' => "$date 17:00:00",
                    ]);
                }
                $query->execute();
            }
        });
    }
}
