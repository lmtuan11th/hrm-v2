<?php
declare(strict_types=1);

namespace App\Test\Support;

use Cake\Database\Connection;
use Cake\Database\Driver\Sqlite;
use Cake\Database\StatementInterface;
use Cake\ORM\Locator\TableLocator;
use Cake\Utility\Inflector;
use LogicException;
use SplFileObject;

require_once __DIR__ . '/WorkdayFixture.php';

/** Synthetic rows in private SQLite. Only schema definitions are read from the snapshot. */
final class AttendanceFixture
{
    public const MONTH = WorkdayFixture::MONTH;

    /** @return array{Connection, TableLocator} */
    public static function environment(bool $legacyLock = false, array $extraAliases = [], bool $direct = false): array
    {
        $config = ['driver' => new Sqlite(['database' => ':memory:'])];
        $db = $legacyLock ? new LegacyAttendanceFixtureConnection($config) : new Connection($config);
        $tables = (new TableLocator())->allowFallbackClass($legacyLock);
        $aliases = [
            'Employees', 'WorkHistories', 'OrgStructures', 'AttGrades', 'AttGradeTypes', 'Shifts', 'Rosters',
            'OrgRosters', 'AttendanceLogs', 'Workdays', 'LeaveTypes', 'LeaveDays', 'Overtimes', 'OvertimeTypes',
            'Holidays', 'Pregnancies', 'Maternities', 'BusinessTrips', 'DutyTypes', 'EmployeeDuties',
            'DutyPolicies', 'DutyRests', 'DutyCreditRules', 'DutyDailyAdjustments', 'Attendances',
            'AttendanceItems', 'Users', 'Roles', 'Permissions', 'UserRoles', 'RolePermissions', 'UserPermissions',
            ...$extraAliases,
        ];
        foreach ($aliases as $alias) {
            $tables->setConfig($alias, ['connection' => $db]);
        }
        self::createSchema($db, array_map(Inflector::underscore(...), $aliases), direct: $direct);

        return [$db, $tables];
    }

    /** Read only the requested table definitions, including standalone HRM V2 DDL. */
    public static function createSchema(Connection $db, array $requiredTables, ?string $file = null, bool $direct = false): void
    {
        $source = new SplFileObject($file ?? dirname(__DIR__, 2) . '/data/reference/hrm.sql');
        $table = null;
        $columns = [];
        $indices = [];
        $created = [];
        foreach ($source as $line) {
            if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?\x60([a-z_]+)\x60/', $line, $match)) {
                $table = in_array($match[1], $requiredTables, true) ? $match[1] : null;
            }
            if ($table === null) {
                continue;
            }
            if (preg_match('/^\s+\x60([a-z0-9_]+)\x60\s+(.*?)[,\r\n]*$/i', $line, $match)) {
                // Support both revisions of the ignored local dump. Add the direct extension below only on request.
                $extension = match ($table) {
                    'duty_credit_rules' => ['day_type', 'duty_mask', 'date_effective'],
                    'duty_daily_adjustments' => [
                        'employee_duty_id', 'source_duty_ids', 'verified_mask', 'duty_credit_rule_id', 'verification_snapshot',
                    ],
                    'duty_policies' => ['requires_attendance_log'],
                    default => [],
                };
                if (in_array($match[1], $extension, true)) {
                    continue;
                }
                $definition = rtrim(preg_split('/ COMMENT /', $match[2], 2)[0], ',');
                if (
                    in_array($table, ['duty_credit_rules', 'duty_daily_adjustments'], true)
                    && in_array($match[1], ['rest_type', 'worked_mask', 'duty_rest_id'], true)
                ) {
                    $definition = preg_replace('/(?:NOT )?NULL$/i', $direct ? 'NULL' : 'NOT NULL', $definition);
                }
                if (str_contains($definition, 'AUTO_INCREMENT')) {
                    $definition = 'INTEGER PRIMARY KEY AUTOINCREMENT';
                } else {
                    $definition = preg_replace(
                        ['/ CHARACTER SET \w+ COLLATE \w+/i', '/ UNSIGNED\b/i', '/\btinyint\(1\)/i'],
                        ['', '', 'BOOLEAN'],
                        $definition
                    );
                }
                $columns[] = $match[1] . ' ' . $definition;
            } elseif (preg_match('/^\s+PRIMARY KEY \(([\x60a-z0-9_, ]+)\)/i', $line, $match)) {
                if (!array_filter($columns, static fn(string $column): bool => str_contains($column, 'PRIMARY KEY'))) {
                    $columns[] = "PRIMARY KEY ({$match[1]})";
                }
            } elseif (preg_match(
                '/^\s+(UNIQUE )?(?:INDEX|KEY) \x60([a-z0-9_]+)\x60\s*\(([\x60a-z0-9_, ]+)\)/i',
                $line,
                $match,
            )) {
                if (in_array($match[2], ['uq_duty_direct_rule', 'uq_duty_adjustment_turn'], true)) {
                    continue;
                }
                $indices[] = "CREATE {$match[1]}INDEX {$match[2]} ON {$table} ({$match[3]})";
            } elseif (preg_match('/^\) ENGINE\s*=/', $line)) {
                if ($table === 'duty_policies') {
                    $columns[] = 'requires_attendance_log BOOLEAN NOT NULL DEFAULT 1';
                }
                if ($direct && $table === 'duty_credit_rules') {
                    $columns[] = 'day_type TEXT, duty_mask INTEGER, date_effective DATE, '
                        . 'UNIQUE(duty_policy_id, day_type, duty_mask, date_effective), '
                        . 'UNIQUE(duty_policy_id, rest_type, worked_mask)';
                }
                if ($direct && $table === 'duty_daily_adjustments') {
                    $columns[] = 'employee_duty_id INTEGER UNIQUE, source_duty_ids TEXT, '
                        . 'verified_mask INTEGER, duty_credit_rule_id INTEGER, verification_snapshot TEXT, UNIQUE(duty_rest_id), '
                        . 'CHECK ((employee_duty_id IS NULL) != (duty_rest_id IS NULL)), '
                        . 'CHECK (employee_duty_id IS NULL OR duty_credit_rule_id IS NOT NULL OR '
                        . '(verification_snapshot IS NOT NULL AND adjustment_paid_days = 0 AND target_paid_days = base_paid_days))';
                }
                $db->execute("CREATE TABLE {$table} (" . implode(', ', $columns) . ')');
                foreach ($indices as $index) {
                    $db->execute($index);
                }
                $created[] = $table;
                $table = null;
                $columns = $indices = [];
            }
        }
        if (array_diff($requiredTables, $created) !== []) {
            throw new LogicException('Attendance fixture schema is missing a required table.');
        }
    }

    public static function calendars(Connection $db): void
    {
        foreach ([10 => 'Đơn vị gốc', 11 => 'Đơn vị A', 12 => 'Đơn vị B'] as $id => $name) {
            $db->insert('org_structures', [
                'id' => $id, 'org_structure_name' => $name, 'parent_id' => $id === 10 ? null : 10,
            ]);
        }
        foreach ([
            1 => ['08:00:00', '17:00:00', '12:00:00', '13:00:00', 8, null],
            2 => ['22:00:00', '06:00:00', '02:00:00', '02:30:00', 7.5, 7.5],
            3 => ['00:00:00', '08:00:00', '04:00:00', '04:30:00', 7.5, 7.5],
        ] as $id => [$start, $end, $breakStart, $breakEnd, $hours, $paid]) {
            $db->insert('shifts', [
                'id' => $id, 'shift_name' => 'Ca fixture ' . $id,
                'time_start' => '2000-01-01 ' . $start,
                'time_end' => '2000-01-01 ' . $end,
                'break_time_start' => '2000-01-01 ' . $breakStart,
                'break_time_end' => '2000-01-01 ' . $breakEnd,
                'night_shift_start' => $id === 1 ? null : '2000-01-01 22:00:00',
                'night_shift_end' => $id === 1 ? null : '2000-01-01 06:00:00',
                'before_hours' => 1, 'after_hours' => 1, 'work_hours' => $hours, 'paid_hours' => $paid,
            ]);
        }
        foreach ([
            1 => [],
            2 => ['method_count_type' => 'Subtraction'],
            3 => ['tracking_method_type' => 'NoInOut'],
            4 => ['w_from' => 26, 'w_end' => 25, 'l_from' => 21, 'l_end' => 20, 'ot_from' => 16, 'ot_end' => 15],
            5 => ['std_work_day' => 'UnavailableFn(CountDay)'],
            6 => ['night_shift_formular' => 'NightShiftMin / 2'],
        ] as $id => $fields) {
            $db->insert('att_grade_types', $fields + [
                'id' => $id,
                'att_grade_name' => 'Phương thức fixture ' . $id,
                'std_work_day' => 'CountDay - CountSat - CountSun - CountHoliday',
                'method_count_type' => 'Addition',
                'tracking_method_type' => 'InOut',
                'w_from' => 1,
                'w_end' => 31,
                'miss_in_out_leave_id' => 5,
                'holiday_leave_id' => 1,
                'business_leave_id' => 2,
                'pregnant_leave_id' => 3,
                'late_min_formular' => 'LateMin * 2',
                'early_min_formular' => 'EarlyMin',
            ]);
        }
        foreach ([1 => 100, 2 => 100, 3 => 100, 4 => 100, 5 => 0, 6 => 0, 7 => 50] as $id => $rate) {
            $db->insert('leave_types', [
                'id' => $id, 'code' => 'LV-' . $id, 'name' => 'Loại nghỉ ' . $id,
                'company_rate' => $rate, 'remove_holiday' => (int)($id === 6),
            ]);
        }
        foreach (['2025-12-25 00:00:00', '2025-12-26 00:00:01', '2026-01-01 00:00:00'] as $date) {
            $db->insert('holidays', ['holiday_date' => $date]);
        }
        foreach ([11 => 1, 12 => 2] as $org => $shift) {
            $row = ['org_structure_id' => $org, 'date_effective' => '2025-11-01 00:00:00'];
            foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day) {
                $row[$day . '_shift_id1'] = $shift;
                $row[$day . '_shift_id2'] = $shift;
            }
            $db->insert('org_rosters', $row);
        }
    }

    public static function workday(Connection $db, int $employee, string $date, array $fields = []): void
    {
        $db->insert('workdays', $fields + [
            'employee_id' => $employee, 'work_date' => "$date 00:00:00", 'workday_type' => 'Workday',
            'shift_id' => 1, 'in_time' => "$date 08:00:00", 'out_time' => "$date 17:00:00",
            'status' => 'Machine', 'is_deleted' => null,
        ]);
    }

    public static function overtime(Connection $db, int $employee, string $date, array $fields = []): void
    {
        $db->insert('overtimes', $fields + [
            'employee_id' => $employee, 'work_date' => "$date 00:00:00", 'status' => 'Approved',
            'approved_hours' => 3.25, 'overtime_type_id1' => 101, 'overtime_type_id2' => 102,
            'register_hours1' => 2, 'register_hours2' => 2,
        ]);
    }

    public static function dutyConfiguration(Connection $db): void
    {
        $db->insert('duty_types', [
            'id' => 1, 'code' => 'NIGHT', 'duty_type_name' => 'Trực đêm', 'legacy_value' => 4, 'period_mask' => 4,
        ]);
        $db->insert('duty_policies', [
            'id' => 1, 'code' => 'FIXTURE', 'policy_name' => 'Trực theo ca', 'date_effective' => '2025-10-01',
            'morning_start' => '08:00:00', 'morning_end' => '12:00:00', 'afternoon_start' => '13:00:00',
            'afternoon_end' => '17:00:00', 'night_start' => '22:00:00', 'night_end' => '06:00:00',
        ]);
        foreach ([[3, 0, 1], [2, 1, 1]] as [$restType, $mask, $target]) {
            $db->insert('duty_credit_rules', [
                'duty_policy_id' => 1, 'rest_type' => $restType, 'worked_mask' => $mask, 'target_paid_days' => $target,
            ]);
        }
    }

    public static function rest(Connection $db, int $employee, string $dutyDay, string $restDay, int $restType = 3): void
    {
        $db->insert('employee_duties', [
            'employee_id' => $employee, 'duty_type_id' => 1, 'duty_policy_id' => 1, 'duty_date' => $dutyDay,
            'status' => 'Approved',
        ]);
        $duty = (int)$db->execute('SELECT MAX(id) FROM employee_duties')->fetchColumn(0);
        $db->insert('duty_rests', [
            'employee_id' => $employee, 'employee_duty_id' => $duty, 'rest_date' => $restDay, 'rest_type' => $restType,
            'status' => 'Approved',
        ]);
    }
}

/** SQLite emulates only the row read of the single literal V1 employee lock. */
final class LegacyAttendanceFixtureConnection extends Connection
{
    public function execute(string $sql, array $params = [], array $types = []): StatementInterface
    {
        if ($sql === "SELECT \x60id\x60 FROM \x60employees\x60 WHERE \x60id\x60 = :id FOR UPDATE") {
            $sql = 'SELECT id FROM employees WHERE id = :id';
        }

        return parent::execute($sql, $params, $types);
    }
}
