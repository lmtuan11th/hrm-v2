<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Database\Connection;
use DateTimeImmutable;

/** Read the approved workflow independently of the monetary/day credit on the following date. */
final class DutyEvidenceService
{
    public const MORNING = 1;
    public const AFTERNOON = 2;
    public const NIGHT = DutyFields::NIGHT;
    public const DAY = self::MORNING | self::AFTERNOON;

    /** Apply the same effective assignment checks at entry, calculation and final verification. */
    public function checkScopes(Connection $db, array &$duties, string $from, string $to): void
    {
        foreach (['org_structure_id' => 'work_histories', 'att_grade_type_id' => 'att_grades'] as $scope => $table) {
            $ids = [];
            foreach ($duties as $duty) {
                if (!empty($duty[$scope])) {
                    $ids[$duty['employee_id']] = true;
                }
            }
            if (!$ids) {
                continue;
            }
            $fields = ['employee_id', 'date_effective', $scope];
            if ($table === 'work_histories') {
                $fields[] = 'date_expiry';
            }
            $query = $db->selectQuery()->from($table)->select($fields)->useWriteRole()
                ->where(AttendanceConfigurationRules::active($table))
                ->where(['employee_id IN' => array_keys($ids), 'date_effective <' => $to . ' 23:59:59'])
                ->orderByDesc('date_effective');
            if ($table === 'work_histories') {
                $query->where(['OR' => ['date_expiry IS' => null, 'date_expiry >=' => $from . ' 00:00:00']]);
            }
            $history = [];
            foreach ($query->execute()->fetchAll('assoc') as $row) {
                $history[$row['employee_id']][] = $row;
            }
            foreach ($duties as &$duty) {
                if (empty($duty[$scope])) {
                    continue;
                }
                $day = $duty['duty_date'];
                $value = null;
                foreach ($history[$duty['employee_id']] ?? [] as $row) {
                    if ($row['date_effective'] < $day . ' 23:59:59'
                        && (!isset($row['date_expiry']) || $row['date_expiry'] >= $day . ' 00:00:00')) {
                        $value = $row[$scope];
                        break;
                    }
                }
                if ((int)$value !== (int)$duty[$scope]) {
                    $duty['outside_scope'] = true;
                }
            }
            unset($duty);
        }
    }

    /** Batch read. Include D-1 for rests and D+1 for confirmation across a period boundary. */
    public function load(Connection $db, array $ids, string $from, string $to, bool $plansOnly = false): array
    {
        $start = (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d');
        $logColumn = !$plansOnly && $db->getSchemaCollection()->describe('duty_policies')->hasColumn('requires_attendance_log')
            ? ['p.requires_attendance_log'] : [];
        $duties = $db->selectQuery()->from(['d' => 'employee_duties'])
            ->leftJoin(['t' => 'duty_types'], 't.id = d.duty_type_id AND COALESCE(t.is_deleted, 0) = 0')
            ->leftJoin(['p' => 'duty_policies'], 'p.id = d.duty_policy_id AND p.is_deleted = 0')
            ->select([
                'd.id', 'd.employee_id', 'd.duty_date', 'd.status', 'd.approved_at', 'd.duty_type_id',
                'd.duty_policy_id', 'd.night_shift_id', 't.period_mask', 't.duty_type_name', 'p.policy_name',
                'duty_type_code' => 't.code',
                'p.org_structure_id', 'p.att_grade_type_id', ...$logColumn,
                'p.date_effective', 'p.morning_start', 'p.morning_end', 'p.afternoon_start', 'p.afternoon_end',
                'p.night_start', 'p.night_end', 'p.night_end_next_day',
                'type_modified' => 't.modified', 'policy_modified' => 'p.modified',
                'type_active' => 't.is_active', 'policy_active' => 'p.is_active',
            ])->where([
                'd.employee_id IN' => $ids,
                'd.duty_date >=' => $start,
                'd.duty_date <=' => $to,
                'd.status IN' => ['Approved', 'Pending', 'Draft'],
            ])->where(AttendanceConfigurationRules::active('d'))
            ->orderByAsc('d.id')->execute()->fetchAll('assoc');
        $rests = $db->selectQuery()->from('duty_rests')
            ->select(['id', 'employee_id', 'employee_duty_id', 'rest_date', 'rest_type', 'status', 'approved_at'])
            ->where([
                'employee_id IN' => $ids,
                'rest_date >=' => $from,
                'rest_date <=' => DutyFields::nextDay($to),
                'status IN' => ['Approved', 'Pending', 'Draft'],
            ])->where(AttendanceConfigurationRules::active('duty_rests'))
            ->orderByAsc('id')->execute()->fetchAll('assoc');

        if (!$plansOnly) {
            $this->checkScopes($db, $duties, $start, $to);
        }
        $byEmployee = [];
        foreach ($duties as $duty) {
            $byEmployee[$duty['employee_id']]['duties'][$duty['id']] = $duty;
        }
        foreach ($rests as $rest) {
            $rest['rest_type_label'] = DutyFields::LABELS['rest'][$rest['rest_type']] ?? null;
            $byEmployee[$rest['employee_id']]['rests'][$rest['employee_duty_id']][] = $rest;
        }

        return $byEmployee;
    }

    /** Group each turn on its start date. Only the rest belongs to the following date. */
    public function period(
        array $context,
        string $from,
        string $to,
        array $records,
        ?string $calculated = null,
        bool $plansOnly = false,
    ): array {
        $days = [];
        $duties = $context['duties'] ?? [];
        $rests = $context['rests'] ?? [];
        foreach ($rests as $id => $rows) {
            foreach ($rows as $rest) {
                $date = $rest['rest_date'];
                if ($date < $from || $date > $to || $rest['status'] !== 'Approved') {
                    continue;
                }
                $source = $duties[$id] ?? [];
                $days[$date]['rests'][] = $rest + [
                    'linked' => $this->linked($source, $rest),
                    'duty_policy_id' => $source['duty_policy_id'] ?? null,
                    'duty_date' => $source['duty_date'] ?? null,
                    'policy_name' => $source['policy_name'] ?? null,
                    'duty_type_name' => $source['duty_type_name'] ?? null,
                ];
            }
        }
        foreach ($duties as $id => $duty) {
            $date = $duty['duty_date'];
            if ($date < $from || $date > $to) {
                continue;
            }
            if ($plansOnly) {
                $days[$date]['planned_ids'][] = (int)$id;
                continue;
            }
            $links = array_values(array_filter(
                $rests[$id] ?? [],
                fn($row) => $this->linked($duty, $row),
            ));
            $days[$date]['turns'][] = $this->turn($duty, $links, $records[$date] ?? [], $calculated);
        }
        ksort($days);

        return $days;
    }

    /** Approved rest is HR confirmation of the night part only. Credit still needs its own snapshot. */
    private function linked(array $duty, array $rest): bool
    {
        return ($duty['status'] ?? '') === 'Approved' && $rest['status'] === 'Approved'
            && (int)$duty['id'] === (int)$rest['employee_duty_id']
            && (int)$duty['employee_id'] === (int)$rest['employee_id']
            && ((int)$duty['period_mask'] & self::NIGHT) !== 0
            && $duty['date_effective'] && $duty['date_effective'] <= $duty['duty_date']
            && DutyFields::nextDay($duty['duty_date']) === $rest['rest_date']
            && isset(DutyFields::LABELS['rest'][$rest['rest_type']]);
    }

    /** Policy windows are planned times. Only matching recorded punches can prove elapsed hours. */
    private function turn(array $duty, array $links, array $records, ?string $calculated): array
    {
        $mask = (int)$duty['period_mask'];
        $date = $duty['duty_date'];
        $windows = [];
        $parts = ['morning' => self::MORNING, 'afternoon' => self::AFTERNOON, 'night' => self::NIGHT];
        foreach ($parts as $part => $bit) {
            $start = $duty[$part . '_start'];
            $end = $duty[$part . '_end'];
            if (!($mask & $bit) || !$start || !$end) {
                continue;
            }
            $last = $bit === self::NIGHT && $duty['night_end_next_day'] ? DutyFields::nextDay($date) : $date;
            if ("$date $start" < "$last $end") {
                $windows[$bit] = ['start' => "$date $start", 'end' => "$last $end"];
            }
        }
        $hasPunches = false;
        foreach ($records as $record) {
            if (!empty($record['in_time_root']) && !empty($record['out_time_root'])
                && $record['in_time_root'] < $record['out_time_root']) {
                $hasPunches = true;
                break;
            }
        }
        $turn = [
            'has_recorded_pair' => $hasPunches,
            'id' => (int)$duty['id'],
            'employee_id' => (int)$duty['employee_id'],
            'duty_date' => $date,
            'duty_type_id' => (int)$duty['duty_type_id'],
            'duty_type_code' => $duty['duty_type_code'] ?? null,
            'requires_attendance_log' => (bool)($duty['requires_attendance_log'] ?? true),
            'duty_type_name' => $duty['duty_type_name'],
            'duty_policy_id' => (int)$duty['duty_policy_id'],
            'policy_name' => $duty['policy_name'],
            'night_shift_id' => $duty['night_shift_id'],
            'status' => $duty['status'],
            'status_label' => DutyFields::LABELS['status'][$duty['status']] ?? null,
            'approved_at' => $duty['approved_at'],
            'period_mask' => $mask,
            'windows' => $windows,
            'rest' => count($links) === 1 ? $links[0] : null,
            'hours' => null,
            'verified_mask' => 0,
            'evidence' => null,
            'credit_active' => !empty($duty['type_active']) && !empty($duty['policy_active']),
        ];
        $latest = max(
            $duty['approved_at'],
            $turn['rest']['approved_at'] ?? null,
            $duty['type_modified'],
            $duty['policy_modified'],
        );
        $problem = match (true) {
            $duty['status'] !== 'Approved' => 'Lịch trực chưa được duyệt.',
            !$mask || $mask > 7 || !$duty['date_effective'] || $duty['date_effective'] > $date
                => 'Thiếu loại trực hoặc chính sách đúng hiệu lực.',
            !$turn['credit_active'] || !empty($duty['outside_scope'])
                => 'Loại trực hoặc chính sách đã ngừng sử dụng hoặc ngoài phạm vi nhân viên.',
            count($links) > 1 => 'Nhiều đơn ra trực đã duyệt cùng nguồn.',
            $calculated && $latest > $calculated => 'Thông tin trực thay đổi sau khi tính công.',
            default => null,
        };
        if ($problem) {
            return $turn + ['warning' => $problem];
        }
        if (!$turn['requires_attendance_log']) {
            $turn['verified_mask'] = $mask;
            $turn['evidence'] = 'approved_schedule';

            return $turn;
        }
        if ($links) {
            $turn['verified_mask'] = self::NIGHT;
            $turn['evidence'] = 'approved_rest';
        }
        foreach ($windows as $bit => $window) {
            foreach ($records as $record) {
                $in = $record['first_time_in'] ?? $record['in_time_root'] ?? null;
                $out = $record['last_time_out'] ?? $record['out_time_root'] ?? null;
                if (!$in || !$out || $in > $window['start'] || $out < $window['end']) {
                    continue;
                }
                if (
                    $bit === self::NIGHT && (!$duty['night_shift_id']
                    || substr($in, 0, 10) !== $date
                    || (int)$duty['night_shift_id'] !== (int)($record['shift_id'] ?? 0))
                ) {
                    continue;
                }
                $turn['verified_mask'] |= $bit;
                $turn['evidence'] ??= 'recorded_shift';
                if (
                    $mask === self::NIGHT && $in === $window['start'] && $out === $window['end']
                    && ($record['work_hours'] ?? 0) > 0
                ) {
                    $turn['hours'] = (float)$record['work_hours'];
                }
                break;
            }
        }
        if ($turn['verified_mask'] !== $mask) {
            $turn['warning'] = 'Chưa đủ xác nhận trực hoặc thiếu cặp IN/OUT phù hợp.';
        }

        return $turn;
    }

    /** The two processing stages have flat rows, the report already has date buckets. */
    public function processingSummary(array $context, string $from, string $to, array $rows): array
    {
        return $this->summary($this->processingDays($context, $from, $to, $rows));
    }

    /** Verify once from saved punches, before any end-of-period or NoInOut synthesis. */
    public function processingDays(array $context, string $from, string $to, array $rows): array
    {
        $records = [];
        foreach ($rows as $row) {
            $records[substr($row['work_date'], 0, 10)][] = $row;
        }

        return $this->period($context, $from, $to, $records);
    }

    /** Compact feedback for preview and write responses of both processing stages. */
    public function summary(array $days): array
    {
        $approved = $rests = $verified = 0;
        $nights = $warnings = [];
        foreach ($days as $date => $day) {
            $rests += count($day['rests'] ?? []);
            foreach ($day['turns'] ?? [] as $turn) {
                if ($turn['status'] !== 'Approved') {
                    continue;
                }
                $approved++;
                if ($turn['period_mask'] & self::NIGHT) {
                    $nights[] = $date;
                }
                if (isset($turn['warning'])) {
                    $warnings[] = $date . ' · ' . $turn['warning'];
                } else {
                    $verified++;
                }
            }
        }

        return [
            'approved_duties' => $approved,
            'approved_night_duties' => count($nights),
            'approved_rests' => $rests,
            'night_duty_dates' => $nights,
            'verified_duties' => $verified,
            'warnings' => $warnings,
        ];
    }
}
