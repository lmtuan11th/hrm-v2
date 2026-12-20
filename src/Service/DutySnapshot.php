<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;

/** Read the saved adjustments once per batch for both attendance screens. */
final class DutySnapshot
{
    public const COLUMNS = [
        'duty_days' => 'Số ngày trực',
        'duty_turns' => 'Số ca trực',
        'duty_adjustment' => 'Công điều chỉnh trực',
    ];

    private array $fields;
    public readonly bool $supportsDirect;

    public function __construct(private readonly Connection $db)
    {
        $schema = $db->getSchemaCollection()->describe('duty_daily_adjustments');
        $this->supportsDirect = $schema->hasColumn('employee_duty_id');
        $this->fields = array_values(array_intersect([
            'id', 'attendance_id', 'employee_id', 'work_date', 'duty_rest_id', 'duty_policy_id',
            'calculated_at', 'worked_mask', 'base_paid_days', 'target_paid_days', 'adjustment_paid_days',
            'employee_duty_id', 'source_duty_ids', 'verified_mask', 'duty_credit_rule_id', 'verification_snapshot',
        ], $schema->columns()));
    }

    /** Indexed by attendance and business date. A merged shift still has only one financial result. */
    public function load(array $attendanceIds): array
    {
        if (!$attendanceIds) {
            return [];
        }
        $rows = $this->db->selectQuery()->from('duty_daily_adjustments')->select($this->fields)
            ->where(AttendanceConfigurationRules::active('duty_daily_adjustments'))
            ->where(['attendance_id IN' => $attendanceIds])
            ->orderByAsc('work_date')->orderByAsc('id')->execute()->fetchAll('assoc');
        $legacy = $this->legacyLabels($rows);
        $result = [];
        foreach ($rows as $row) {
            $meta = json_decode((string)($row['verification_snapshot'] ?? ''), true);
            unset($row['verification_snapshot']);
            $row['day_type_label'] = DutyFields::LABELS['day_type'][$meta['day_type'] ?? ''] ?? null;
            $row['tracking_only'] = $meta['tracking_only'] ?? false;
            $row['result_paid_days'] = $meta['result_paid_days']
                ?? round($row['base_paid_days'] + $row['adjustment_paid_days'], 2);
            if (isset($row['employee_duty_id'])) {
                $turns = is_array($meta['turns'] ?? null) ? array_column($meta['turns'], null, 'id') : [];
                $ids = array_unique(array_filter(array_map('intval', explode(',', (string)$row['source_duty_ids']))));
                $row['turns'] = [];
                foreach ($ids ?: [(int)$row['employee_duty_id']] as $id) {
                    $turn = self::turn($row, $id, $turns[$id] ?? []);
                    $label = $legacy[$id] ?? null;
                    if ($turn['legacy'] && $label && (int)$label['employee_id'] === $turn['employee_id']
                        && $label['duty_date'] === $turn['duty_date']) {
                        $turn['duty_type_id'] = $label['duty_type_id'];
                        $turn['duty_type_code'] = $label['code'];
                        $turn['duty_type_name'] = $label['duty_type_name'];
                    }
                    $row['turns'][] = $turn;
                }
            } elseif (isset($row['duty_rest_id'])) {
                $row['policy_name'] = $meta['policy_name'] ?? null;
                $row['rest_type'] = $meta['rest_type'] ?? null;
            } else {
                continue;
            }
            $result[$row['attendance_id']][$row['work_date']][] = $row;
        }
        foreach ($result as &$dates) {
            foreach ($dates as &$day) {
                // RT applies first. A direct snapshot already includes the effect of any rest.
                usort($day, static fn($a, $b) => isset($a['employee_duty_id']) <=> isset($b['employee_duty_id']));
                $last = array_key_last($day);
                $day[$last]['daily_total'] = $day[$last]['result_paid_days'];
            }
            unset($day);
        }
        unset($dates);

        return $result;
    }

    private static function turn(array $row, int $id, array $turn): array
    {
        $method = $turn['evidence'] ?? null;

        return [
            'id' => $id,
            'employee_id' => (int)$row['employee_id'],
            'duty_date' => $row['work_date'],
            'duty_policy_id' => (int)$row['duty_policy_id'],
            'duty_type_id' => $turn['duty_type_id'] ?? null,
            'duty_type_code' => $turn['duty_type_code'] ?? null,
            'duty_type_name' => $turn['duty_type_name'] ?? null,
            'policy_name' => $turn['policy_name'] ?? null,
            'status_label' => 'Đã xác nhận',
            'verified_mask' => $turn['verified_mask'] ?? null,
            'hours' => $turn['hours'] ?? null,
            'windows' => $turn['windows'] ?? [],
            'night_shift_id' => $turn['night_shift_id'] ?? null,
            'requires_attendance_log' => $turn['requires_attendance_log'] ?? null,
            'evidence' => $method,
            'evidence_label' => match ($method) {
                'approved_schedule' => 'Theo lịch trực hợp lệ',
                'approved_rest' => ($turn['verified_mask'] ?? 0) === DutyFields::NIGHT
                    ? 'Đơn ra trực đã duyệt' : 'Giờ vào, ra và đơn ra trực đã duyệt',
                'recorded_shift' => 'Giờ vào, ra của ca',
                default => 'Chưa xác định',
            },
            'has_recorded_pair' => $turn['has_recorded_pair'] ?? null,
            'legacy' => !$turn,
        ];
    }

    /** Older rows recorded the schedule IDs only. Never infer the verification method from current settings. */
    private function legacyLabels(array $rows): array
    {
        $ids = [];
        foreach ($rows as $row) {
            if (isset($row['employee_duty_id']) && empty($row['verification_snapshot'])) {
                array_push($ids, ...explode(',', $row['source_duty_ids'] ?: (string)$row['employee_duty_id']));
            }
        }
        if (!$ids) {
            return [];
        }
        $labels = $this->db->selectQuery()->from(['d' => 'employee_duties'])
            ->leftJoin(['t' => 'duty_types'], 't.id = d.duty_type_id')
            ->select(['d.id', 'd.employee_id', 'd.duty_date', 'd.duty_type_id', 't.code', 't.duty_type_name'])
            ->where(['d.id IN' => $ids])->execute()->fetchAll('assoc');

        return array_column($labels, null, 'id');
    }

    public static function summary(array $dates): array
    {
        $days = $turns = [];
        $amount = 0.0;
        foreach ($dates as $date => $rows) {
            foreach ($rows as $row) {
                $amount += (float)$row['adjustment_paid_days'];
                foreach ($row['turns'] ?? [] as $turn) {
                    $days[$date] = true;
                    $turns[$turn['id']] = true;
                }
            }
        }

        return [
            'duty_days' => count($days),
            'duty_turns' => count($turns),
            'duty_adjustment' => round($amount, 2),
        ];
    }
}
