<?php

declare(strict_types=1);

namespace App\Service;

use DateTimeImmutable;

/** Port chính xác vòng lặp GetAvailableGrades() trong D06_AttGradeService.cs. */
final class AttendanceLegacyGrade
{
    public function __construct(private readonly AttendanceLegacyPeriod $period = new AttendanceLegacyPeriod()) {}

    public function available(string $month, array $employeeIds, array $grades, array $types): array
    {
        $start = new DateTimeImmutable($month . '-01');
        $min = $start->modify('-1 month')->format('Y-m-d H:i:s');
        $max = $start->modify('+1 month')->modify('-1 second')->format('Y-m-d H:i:s');
        $byType = [];
        foreach ($types as $t) {
            $byType[(int)$t['id']] = $t;
        }
        $result = [];
        foreach ($employeeIds as $employeeId) {
            $rows = array_values(array_filter(
                $grades,
                static fn(array $g): bool =>
                (int)($g['employee_id'] ?? 0) === (int)$employeeId
                    && !empty($g['att_grade_type_id'])
                    && !empty($g['date_effective'])
                    && (string)$g['date_effective'] <= $max
            ));
            // C#: trước minDate chỉ lấy một record mới nhất, trong kỳ lấy tất cả.
            usort($rows, static fn(array $a, array $b): int => strcmp((string)$b['date_effective'], (string)$a['date_effective']));
            $seenBefore = false;
            foreach ($rows as $g) {
                if ((string)$g['date_effective'] < $min) {
                    if ($seenBefore) {
                        continue;
                    }
                    $seenBefore = true;
                }
                $type = $byType[(int)$g['att_grade_type_id']] ?? null;
                if ($type === null) {
                    continue;
                }
                $p = $this->period->build($month, $type);
                if ($p['attendance_to'] >= (string)$g['date_effective']) {
                    $result[(int)$employeeId] = [
                        'grade' => $g,
                        'type' => $type,
                        'period' => $p,
                    ];
                    break;
                }
            }
        }
        return $result;
    }
}
