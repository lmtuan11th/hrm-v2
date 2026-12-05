<?php
declare(strict_types=1);

namespace App\Test\Support;

use Cake\Database\Connection;

/** Additional raw-log scenarios for the original two-stage parity harness. */
final class AttendanceAcceptanceFixture
{
    public const FOLLOWING_MONTH = '2026-01';
    public const CROSS_MONTH_EMPLOYEE = 29;

    public const CASES = [
        26 => 'Chuyển đơn vị và đổi grade giữa kỳ, bỏ lịch sử tương lai và đã lưu trữ',
        27 => 'Nghỉ theo giờ và nhiều đăng ký tăng ca trong ngày có log đã phân tích',
        28 => 'Trực đêm và ra trực buổi chiều, log ca sáng sinh Workday',
        29 => 'Nghỉ qua tháng, không có WorkHistory, dùng lịch cá nhân ở hai kỳ',
        30 => 'Ngày lễ có log, nghỉ chưa duyệt và tăng ca được duyệt',
        31 => 'Hồ sơ đã lưu trữ bị loại ở hai bước dù có log',
        32 => 'Trạng thái hồ sơ Inactive khi vẫn thuộc khoảng làm việc và chưa lưu trữ',
    ];

    public static function seed(Connection $db): void
    {
        foreach ([
            26 => ['2025-12-10', '2025-12-12', 11],
            27 => ['2025-12-16', '2025-12-17', 11],
            28 => ['2025-12-10', '2025-12-11', 11],
            29 => ['2025-12-31', '2026-01-02', null],
            30 => ['2025-12-25', '2025-12-26', 11],
            31 => ['2025-12-10', '2025-12-11', 11],
            32 => ['2025-12-10', '2025-12-11', 11],
        ] as $employee => [$hire, $quit, $organization]) {
            WorkdayFixture::employee($db, $employee, [
                'date_employment' => "$hire 00:00:00",
                'date_quit' => "$quit 00:00:00",
                'is_deleted' => $employee === 31 ? 1 : 0,
                'status' => $employee === 32 ? 'Inactive' : null,
            ], org: $organization);
        }

        foreach ([
            [12, '2025-12-11 00:00:00', 0],
            [11, '2025-12-11 00:00:01', 1],
            [11, '2026-01-03 00:00:00', 0],
        ] as [$organization, $effectiveAt, $archived]) {
            $db->insert('work_histories', [
                'employee_id' => 26, 'org_structure_id' => $organization,
                'date_effective' => $effectiveAt, 'is_deleted' => $archived,
            ]);
        }
        $db->insert('att_grades', [
            'employee_id' => 26, 'att_grade_type_id' => 6, 'date_effective' => '2025-12-11 00:00:00',
        ]);
        WorkdayFixture::logs($db, 26, '2025-12-10', ['08:00:00', '17:00:00']);
        WorkdayFixture::logs($db, 26, '2025-12-11', ['22:00:00']);
        WorkdayFixture::logs($db, 26, '2025-12-12', ['06:00:00']);

        WorkdayFixture::logs($db, 27, '2025-12-16', ['07:00:00', '17:59:59']);
        WorkdayFixture::leave($db, 27, 'MiddleShift', '2025-12-16 11:00:00', '2025-12-16 11:30:00', 7);
        AttendanceFixture::overtime($db, 27, '2025-12-16', [
            'in_time' => '2025-12-16 07:00:00', 'out_time' => '2025-12-16 08:00:00',
            'approved_hours' => '0.25',
        ]);
        AttendanceFixture::overtime($db, 27, '2025-12-16', [
            'in_time' => '2025-12-16 17:00:00', 'out_time' => '2025-12-16 17:59:59',
            'approved_hours' => '0.75', 'overtime_type_id1' => 103,
        ]);
        AttendanceFixture::overtime($db, 27, '2025-12-16', [
            'status' => 'Pending', 'approved_hours' => '0.50',
        ]);

        WorkdayFixture::logs($db, 28, '2025-12-10', ['08:00:00', '12:00:00']);
        AttendanceFixture::rest($db, 28, '2025-12-09', '2025-12-10', 2);

        WorkdayFixture::roster($db, 29, 1, 'Daily', '2025-12-31 00:00:00');
        WorkdayFixture::leave($db, 29, 'Full', '2025-12-31 00:00:00', '2026-01-01 23:59:59');
        WorkdayFixture::logs($db, 29, '2025-12-31', ['08:00:00', '17:00:00']);
        WorkdayFixture::logs($db, 29, '2026-01-01', ['08:00:00', '17:00:00']);

        WorkdayFixture::logs($db, 30, '2025-12-25', ['08:00:00', '17:00:00']);
        WorkdayFixture::leave($db, 30, 'Full', '2025-12-25 00:00:00', '2025-12-25 23:59:59', 5, 'Pending');
        AttendanceFixture::overtime($db, 30, '2025-12-25', ['approved_hours' => '0.50']);
        WorkdayFixture::logs($db, 31, '2025-12-10', ['08:00:00', '17:00:00']);
        WorkdayFixture::logs($db, 32, '2025-12-10', ['08:00:00', '17:00:00']);
    }

    /** @param list<string> $tables Table names supplied by the smoke harness. */
    public static function snapshot(Connection $db, array $tables): array
    {
        $data = [];
        foreach ($tables as $table) {
            $rows = $db->selectQuery()->select('*')->from($table)->orderBy(['id' => 'ASC'])->execute()->fetchAll('assoc');
            foreach ($rows as &$row) {
                unset($row['created'], $row['modified'], $row['calculated_at']);
            }
            unset($row);
            $data[$table] = $rows;
        }

        return $data;
    }
}
