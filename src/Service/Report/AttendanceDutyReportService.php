<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceSymbolService;
use App\Service\DutyFields;
use App\Service\DutySnapshot;
use DateTimeImmutable;

/** Source schedules and saved adjustments have different grains. Never replay verification or credit. */
final class AttendanceDutyReportService extends AttendanceActivityReport
{
    public const DESCRIPTION = 'Đối chiếu lịch trực và ra trực với từng khoản điều chỉnh công đã lưu.';
    protected const TABLE = 'employee_duties';
    protected const CATALOG = 'duty_types';
    protected const TYPE_NAME = 'duty_type_name';
    protected const TYPE_FIELDS = 'id code duty_type_name';
    protected const REFERENCES = parent::REFERENCES + ['policy_id' => ['duty_policies', 'policy_name']];
    protected const STATES = parent::STATES + ['NoRule' => 'Chưa có quy tắc', 'Tracked' => 'Chỉ ghi nhận'];
    private const DAYS = [
        'base' => 'Công gốc',
        'target' => 'Công mục tiêu',
        'adjustment' => 'Điều chỉnh',
    ];
    private const METRICS = [
        'turns' => 'Lượt trực',
        'verified' => 'Trực xác nhận',
        'rests' => 'Lượt ra trực',
        'direct' => 'Điều chỉnh trực',
        'rest_credit' => 'Điều chỉnh ra trực',
        'adjustment' => 'Tổng điều chỉnh',
        'unpaid' => 'Chưa tính',
    ];
    private array $policies;
    private array $rules;
    private array $shifts;
    private array $leaveTypes;
    private array $grades;
    private array $leaveCodes;
    private array $workers = [];
    private int $approved = 0;
    private int $calculated = 0;
    private DutySnapshot $reader;
    private AttendanceSymbolResolver $resolver;
    private bool $hasJson;

    /** All filters apply before counting schedules or adjustments. */
    public static function fields(): array
    {
        return [
            'type_id' => 'Loại trực',
            'policy_id' => 'Chính sách',
            'location_id' => 'Nơi làm việc',
            'day_type' => 'Loại ngày công',
            'kind' => 'Nghiệp vụ',
            'status' => 'Trạng thái lịch trực',
            'verification' => 'Xác nhận',
            'state' => 'Trạng thái tính công',
            'requires_log' => 'Yêu cầu chấm công',
            'adjusted' => 'Điều chỉnh khác 0',
            'only_unpaid' => 'Chưa tính công',
            'review' => 'Đối soát',
        ];
    }

    /** An unknown log requirement cannot satisfy either the yes or the no filter. */
    protected function choices(): array
    {
        return parent::choices() + [
            'day_type' => DutyFields::LABELS['day_type'],
            'kind' => ['Duty' => 'Trực', 'Rest' => 'Ra trực'],
            'verification' => [1 => 'Đã xác nhận', 0 => 'Chưa có xác nhận lưu'],
            'requires_log' => [1 => 'Có', 0 => 'Không'],
            'adjusted' => [1 => 'Có', 0 => 'Bằng 0'],
            'only_unpaid' => [1 => 'Chỉ chưa tính công'],
            'review' => [1 => 'Cần đối soát', 0 => 'Không có cảnh báo'],
        ];
    }

    /** Load the symbol versions and reference labels once, including compatibility with rest-only schemas. */
    protected function prepare(): void
    {
        $this->leaveCodes = (require CONFIG . 'attendance_report.php')['leave_codes'];
        $this->reader = new DutySnapshot($this->db);
        $schema = $this->db->getSchemaCollection();
        $this->hasJson = $schema->describe('duty_daily_adjustments')->hasColumn('verification_snapshot');
        $log = $schema->describe('duty_policies')->hasColumn('requires_attendance_log');
        $policy = 'id policy_name modified' . ($log ? ' requires_attendance_log' : '');
        $this->policies = $this->catalogRows('duty_policies', $policy);
        $ruleFields = 'id duty_policy_id worked_mask rest_type target_paid_days modified';
        if ($schema->describe('duty_credit_rules')->hasColumn('duty_mask')) {
            $ruleFields .= ' day_type duty_mask date_effective';
        }
        $this->rules = $this->catalogRows('duty_credit_rules', $ruleFields);
        $this->shifts = $this->catalogRows('shifts', 'id work_hours paid_hours modified');
        $this->leaveTypes = $this->catalogRows('leave_types', 'id code name modified');
        $this->grades = $this->catalogRows('att_grade_types', 'id holiday_leave_id miss_in_out_leave_id');
        $symbols = new AttendanceSymbolService($this->db);
        $symbols->loadForPeriod($this->filters['date_from'], $this->filters['date_to']);
        $this->resolver = new AttendanceSymbolResolver($symbols);
        $this->sheet('detail', 'Chi tiết trực', self::STAFF + [
            'date' => 'Ngày trực', 'code' => 'Mã trực', 'name' => 'Tên loại trực', 'day_type' => 'Loại ngày',
            'policy' => 'Chính sách', 'requires' => 'Yêu cầu log', 'status' => 'Lịch trực',
            'verification' => 'Xác nhận', 'state' => 'Tính công',
        ] + self::DAYS + ['note' => 'Ghi chú']);
        $this->sheet('rests', 'Chi tiết ra trực', self::STAFF + [
            'source_date' => 'Ngày trực nguồn', 'date' => 'Ngày ra trực', 'duration' => 'Thời lượng',
            'rest_type' => 'Loại ra trực', 'policy' => 'Chính sách', 'status' => 'Trạng thái đơn',
            'state' => 'Tính công',
        ] + self::DAYS + ['note' => 'Ghi chú']);
        $this->sheet('credits', 'Đối soát công trực', self::STAFF + [
            'date' => 'Ngày công', 'kind' => 'Nghiệp vụ', 'sources' => 'Nguồn', 'symbol' => 'Ký hiệu công',
            'policy' => 'Chính sách áp dụng', 'rule' => 'Quy tắc áp dụng',
        ] + self::DAYS + [
            'verification' => 'Xác nhận', 'state' => 'Tính công', 'calculated_at' => 'Thời điểm tính',
            'note' => 'Cảnh báo',
        ]);
        $this->sheet('employees', 'Tổng hợp theo nhân viên');
    }

    /** Only non-deleted reference rows can supply a current label. */
    private function catalogRows(string $table, string $fields): array
    {
        return array_column($this->query($table, $fields)->execute()->fetchAll('assoc'), null, 'id');
    }

    /** Limit snapshot reading to attendance headers with saved results in the selected work dates. */
    private function adjustments(array $ids): array
    {
        $fields = ['d.id', 'd.attendance_id', 'd.employee_id', 'd.work_date'];
        if ($this->hasJson) {
            $fields[] = 'd.verification_snapshot';
        }
        $rows = $this->db->selectQuery()->from(['d' => 'duty_daily_adjustments'])
            ->innerJoin(['a' => 'attendances'], 'a.id = d.attendance_id AND a.employee_id = d.employee_id')
            ->select($fields)->where(Rules::active('a'))->where(Rules::active('d'))
            ->where([
                'd.employee_id IN' => $ids,
                'd.work_date >=' => $this->filters['date_from'],
                'd.work_date <=' => $this->filters['date_to'],
            ])->orderByAsc('d.id')->execute()->fetchAll('assoc');
        $raw = array_column($rows, null, 'id');
        $headers = array_values(array_unique(array_column($rows, 'attendance_id')));
        $result = [];
        foreach ($this->reader->load($headers) as $dates) {
            foreach ($dates as $date => $entries) {
                foreach ($entries as $entry) {
                    if (!isset($raw[$entry['id']])) {
                        continue;
                    }
                    $json = $raw[$entry['id']]['verification_snapshot'] ?? null;
                    $entry['meta'] = json_decode((string)$json, true);
                    $result[$entry['employee_id']][$date][] = $entry;
                }
            }
        }

        return $result;
    }

    /** A rest may refer to the night before the first selected date. */
    protected function batch(array $ids): void
    {
        $from = $this->filters['date_from'];
        $to = $this->filters['date_to'];
        $fields = 'id employee_id duty_date duty_type_id duty_policy_id status';
        $turns = $this->grouped($this->query('employee_duties', $fields)->where([
            'employee_id IN' => $ids, 'duty_date <=' => $to,
            'duty_date >=' => (new DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d'),
        ])->orderByAsc('id'));
        $fields = 'id employee_id employee_duty_id rest_date rest_type status';
        $rests = $this->grouped($this->query('duty_rests', $fields)->where([
            'employee_id IN' => $ids, 'rest_date >=' => $from, 'rest_date <=' => $to,
        ])->orderByAsc('id'), 'rest_date');
        $credits = $this->adjustments($ids);
        if (!$turns && !$rests && !$credits) {
            return;
        }
        $items = $this->items($ids, [
            'first_time_in', 'last_time_out', 'break_time_start', 'break_time_end', 'work_hours', 'work_paid_hours',
            'paid_leave_hours', 'un_paid_leave_hours', 'holiday_hours', 'holiday_night_hours', 'weekend_hours',
            'weekend_night_hours', 'is_holiday', 'leave_type_id1', 'leave_type_id2', 'leave_type_id3',
            'leave_hours1', 'leave_hours2', 'leave_hours3', 'overtime_hours1', 'overtime_hours2',
            'overtime_hours3', 'overtime_hours4',
        ]);
        $work = $this->grouped($this->query('workdays', 'employee_id work_date workday_type')
            ->where($this->range($ids, 'work_date'))->orderByAsc('id'), 'work_date');
        $grades = $this->grouped($this->query('att_grades', 'employee_id date_effective att_grade_type_id')
            ->where(['employee_id IN' => $ids, 'date_effective <' => $this->stop])
            ->orderByDesc('date_effective')->orderByDesc('id'));
        foreach ($ids as $id) {
            $lookup = array_column($turns[$id] ?? [], null, 'id');
            $daily = [];
            foreach ($lookup as $turn) {
                if ($turn['duty_date'] >= $from) {
                    $daily[$turn['duty_date']][] = $turn;
                }
            }
            $dates = $daily + ($rests[$id] ?? []) + ($credits[$id] ?? []);
            ksort($dates);
            foreach ($dates as $date => $_) {
                $person = $this->person($id, $date);
                if (!$person) {
                    continue;
                }
                $grade = [];
                foreach ($grades[$id] ?? [] as $record) {
                    if ($record['date_effective'] <= "$date 00:00:00") {
                        $grade = $this->grades[$record['att_grade_type_id']] ?? [];
                        break;
                    }
                }
                $this->day(
                    $person,
                    $date,
                    $lookup,
                    $daily[$date] ?? [],
                    $rests[$id][$date] ?? [],
                    $credits[$id][$date] ?? [],
                    $items[$id][$date] ?? [],
                    $work[$id][$date] ?? [],
                    $grade,
                );
            }
        }
    }

    /** Reuse the timesheet resolver with saved turns only, never a newly inferred confirmation. */
    private function symbol(string $date, array $items, array $entries, array $rests, array $grade): array
    {
        $codes = $this->leaveCodes;
        foreach ($items as &$item) {
            $shift = $this->shifts[$item['shift_id']] ?? null;
            $changed = $item['stamp'] && ($shift['modified'] ?? null) > $item['stamp'];
            $item['shift_hours'] = $changed ? null : ($shift['work_hours'] ?? null);
            $item['paid_hours'] = $changed ? null : ($shift['paid_hours'] ?? $item['shift_hours']);
            foreach ($this->buckets($item, 'leave', 3) as $id => $_) {
                $leave = $this->leaveTypes[$id] ?? [];
                $kind = $codes[$leave['code'] ?? ''] ?? null;
                if ($item['workday_type'] === 'Holiday' && $id === (int)($grade['holiday_leave_id'] ?? 0)) {
                    $kind = 'Holiday';
                }
                $item['leaves'][$id] = $leave + ['kind' => $kind];
            }
        }
        unset($item);
        $info = ['miss_in_out_leave_id' => (int)($grade['miss_in_out_leave_id'] ?? 0)];
        foreach ($entries as $entry) {
            if (isset($entry['turns'])) {
                $info['turns'] = $entry['turns'];
            }
        }
        $info['rests'] = array_values(array_filter($rests, static fn($r) => $r['status'] === 'Approved'));
        $cell = $this->resolver->resolve($date, $items, $entries);

        return $this->resolver->withDuty($date, $cell, $info, $items, $entries, true);
    }

    /** Link each schedule to its saved row. Only the reconciliation table owns merged amounts. */
    private function day(
        array $person,
        string $date,
        array $lookup,
        array $turns,
        array $rests,
        array $entries,
        array $items,
        array $work,
        array $grade,
    ): void {
        $sources = [];
        foreach ($turns as $turn) {
            $sources['D' . $turn['id']] = [$turn, null];
        }
        foreach ($rests as &$rest) {
            $turn = $lookup[$rest['employee_duty_id']] ?? [];
            $rest['linked'] = ($turn['status'] ?? '') === 'Approved'
                && DutyFields::nextDay($turn['duty_date']) === $date;
            $rest['duty_policy_id'] = $turn['duty_policy_id'] ?? null;
            $sources['R' . $rest['id']] = [$turn, $rest];
        }
        unset($rest);
        $headers = array_unique([...array_column($entries, 'attendance_id'), ...array_column($items, 'attendance_id')]);
        $conflict = count($headers) > 1 || $this->ambiguous($items);
        $cell = $entries && !$conflict ? $this->symbol($date, $items, $entries, $rests, $grade) : [];
        $dayType = $items[0]['workday_type'] ?? $work[0]['workday_type'] ?? '';
        $mapped = [];
        foreach ($entries as $entry) {
            if (isset($entry['duty_rest_id'])) {
                $mapped['R' . $entry['duty_rest_id']] = [$entry, []];
            }
            foreach ($entry['turns'] ?? [] as $turn) {
                $mapped['D' . $turn['id']] = [$entry, $turn];
            }
        }
        $included = [];
        $selected = [];
        foreach ($sources + $mapped as $key => $_) {
            [$turn, $rest] = $sources[$key] ?? [[], null];
            [$entry, $saved] = $mapped[$key] ?? [[], []];
            $isRest = $key[0] === 'R';
            $kind = $isRest ? 'Rest' : 'Duty';
            $orphan = !isset($sources[$key]);
            $policyId = (int)($entry['duty_policy_id'] ?? $turn['duty_policy_id'] ?? 0);
            $policy = $this->policies[$policyId] ?? [];
            $typeId = (int)($saved['duty_type_id'] ?? $turn['duty_type_id'] ?? 0);
            $type = $this->types[$typeId] ?? [];
            $dayKind = $entry['meta']['day_type'] ?? $dayType;
            $requires = $saved['requires_attendance_log'] ?? $policy['requires_attendance_log'] ?? null;
            $verified = (bool)$entry && !$conflict;
            $status = $isRest ? ($rest['status'] ?? '') : ($turn['status'] ?? '');
            $active = $status === 'Approved';
            $state = match (true) {
                $conflict, $orphan => 'Review',
                !$entry && !$active => 'Excluded',
                !$entry => 'Uncalculated',
                !$isRest && !isset($entry['duty_credit_rule_id']) && !empty($entry['meta']['tracking_only'])
                    => 'NoRule',
                !empty($entry['meta']['tracking_only']) => 'Tracked',
                default => 'Calculated',
            };
            $notes = $entry ? ($cell['warnings'] ?? []) : [];
            $ruleId = $entry['duty_credit_rule_id'] ?? null;
            $rule = $this->rules[$ruleId] ?? null;
            if ($ruleId && (!$rule || (int)$rule['duty_policy_id'] !== $policyId)) {
                $notes[] = 'Quy tắc đã lưu không còn khớp danh mục hiện tại.';
            } elseif ($rule && $rule['modified'] > $entry['calculated_at']) {
                $notes[] = 'Quy tắc hiện tại đã thay đổi sau khi tính công.';
            }
            if ($orphan || ($entry && !$active)) {
                $notes[] = 'Nguồn hiện tại thiếu hoặc không còn được duyệt.';
            }
            if ($conflict) {
                $notes[] = 'Trùng kỳ tính công hoặc ca. Không cộng các khoản chưa xác định.';
            }
            if (!$entry && $active) {
                $notes[] = 'Chưa có kết quả lưu. Chưa thể kết luận về log hay quy tắc.';
            }
            if ($isRest && empty($rest['linked'])) {
                $notes[] = 'Cần kiểm tra lịch trực nguồn.';
            }
            if ($entry && (!$entry['meta'] || !empty($saved['legacy']))) {
                $notes[] = 'Thiếu thông tin xác nhận lịch sử.';
            }
            if ($entry && ($policy['modified'] ?? null) > $entry['calculated_at']) {
                $notes[] = 'Chính sách đã thay đổi sau khi tính công.';
            }
            if ($entry && ($turn['duty_policy_id'] ?? $policyId) != $policyId) {
                $notes[] = 'Chính sách hiện tại khác kết quả đã lưu.';
            }
            if (
                $entry && !$isRest && isset($saved['requires_attendance_log'], $policy['requires_attendance_log'])
                && (bool)$requires !== (bool)$policy['requires_attendance_log']
            ) {
                $notes[] = 'Yêu cầu log hiện tại khác khi tính công.';
            }
            $amount = $verified ? (float)$entry['adjustment_paid_days'] : null;
            $adjusted = $amount === null ? null : (int)($amount != 0);
            if (
                !$this->matches('kind', $kind) || !$this->matches('type_id', $typeId)
                || !$this->matches('policy_id', $policyId) || !$this->matches('status', $turn['status'] ?? '')
                || !$this->matches('day_type', $dayKind) || !$this->matches('verification', (int)$verified)
                || !$this->matches('requires_log', $requires === null ? null : (int)$requires)
                || !$this->matches('adjusted', $adjusted) || !$this->matches('review', (int)(bool)$notes)
                || !$this->passes($state, null)
            ) {
                continue;
            }
            $historical = $saved['policy_name'] ?? $entry['policy_name'] ?? null;
            $policyLabel = $historical ? "$historical (#$policyId)" : ($policyId ? "#$policyId" : null);
            if (!$historical && isset($policy['policy_name'])) {
                $policyLabel .= ' · Hiện tại ' . $policy['policy_name'];
            }
            $requireLabel = $requires === null ? null : ($requires ? 'Có' : 'Không');
            if ($requireLabel && !isset($saved['requires_attendance_log'])) {
                $requireLabel .= ' (hiện tại)';
            }
            $shared = count($entry['turns'] ?? []) > 1;
            $restType = $entry['rest_type'] ?? $rest['rest_type'] ?? null;
            $row = $person + [
                'date' => $date,
                'code' => $saved['duty_type_code'] ?? $type['code'] ?? null,
                'name' => $saved['duty_type_name'] ?? $type['duty_type_name'] ?? null,
                'day_type' => DutyFields::LABELS['day_type'][$dayKind] ?? null,
                'policy' => $policyLabel,
                'requires' => $requireLabel,
                'status' => DutyFields::LABELS['status'][$status] ?? null,
                'verification' => $verified ? 'Đã xác nhận' : 'Chưa có xác nhận lưu',
                'state' => self::STATES[$state],
                'kind' => $isRest ? 'Ra trực' : 'Trực',
                'source_date' => $turn['duty_date'] ?? null,
                'rest_type' => DutyFields::LABELS['rest'][$restType] ?? null,
                'duration' => match ((string)$restType) {
                    '0' => 'Ở lại làm',
                    '1', '2' => 'Nửa ngày',
                    '3' => 'Cả ngày',
                    default => null,
                },
                'base' => $verified ? (float)$entry['base_paid_days'] : null,
                'target' => $verified ? (float)$entry['target_paid_days'] : null,
                'adjustment' => $amount,
                'note' => implode(' ', array_unique($notes)),
            ];
            $links = [
                'Lịch trực' => $turn['id'] ?? null,
                'Ra trực' => $rest['id'] ?? null,
                'Yêu cầu log' => $requireLabel,
                'Xác nhận' => $saved['evidence_label'] ?? null,
                'Chính sách hiện tại' => $policy['policy_name'] ?? null,
                'Yêu cầu log hiện tại' => $policy['requires_attendance_log'] ?? null,
                'Quy tắc hiện tại' => $rule,
            ];
            if (!$orphan) {
                $detail = $row;
                if ($shared) {
                    $detail['base'] = $detail['target'] = $detail['adjustment'] = null;
                    $detail['note'] .= ' Kết quả gộp nhiều lịch. Xem bảng đối soát.';
                }
                $this->append($isRest ? 'rests' : 'detail', $detail, $key, [$links]);
                if (!$isRest) {
                    $this->workers[$person['employee_id']] = true;
                    $this->approved += (int)$active;
                }
                $this->calculated += (int)($verified && $state === 'Calculated');
                $this->employee($row, [
                    'turns' => (int)!$isRest,
                    'rests' => (int)$isRest,
                    'verified' => (int)($verified && !$isRest),
                    'unpaid' => (int)($state === 'Uncalculated'),
                ], $isRest ? null : $typeId, 1);
                if (!$isRest && $row['code']) {
                    $this->dynamic['type_' . $typeId] = $row['code'] . " (#$typeId)";
                }
            }
            if ($entry) {
                $selected[$entry['id']][] = $key;
            }
            if ($entry && !isset($included[$entry['id']])) {
                $creditId = $entry['id'];
                $row['sources'] = $isRest ? 'Ra trực #' . $entry['duty_rest_id']
                    : 'Lịch #' . implode(', #', array_column($entry['turns'], 'id'));
                $row['symbol'] = $cell['symbol'] ?? null;
                $row['rule'] = isset($entry['duty_credit_rule_id']) ? '#' . $entry['duty_credit_rule_id'] : null;
                $row['calculated_at'] = $entry['calculated_at'];
                $snapshot = array_intersect_key($entry, array_flip([
                    'id', 'attendance_id', 'duty_policy_id', 'duty_credit_rule_id', 'source_duty_ids',
                    'employee_duty_id', 'duty_rest_id', 'worked_mask', 'verified_mask', 'base_paid_days',
                    'target_paid_days', 'adjustment_paid_days', 'calculated_at',
                ]));
                $snapshot['verification_snapshot'] = $this->verification($entry['meta']);
                $included[$creditId] = [$row, $links, $snapshot];
            }
        }
        // DutySnapshot supplies accounting order (rest first) and one row for each merged outcome.
        foreach ($entries as $entry) {
            $creditId = $entry['id'];
            if (!isset($included[$creditId])) {
                continue;
            }
            [$row, $links, $snapshot] = $included[$creditId];
            if (count($selected[$creditId]) < count($entry['turns'] ?? [])) {
                $row['base'] = $row['target'] = $row['adjustment'] = null;
                $row['note'] .= ' Bộ lọc chỉ chọn một phần lịch gộp. Không phân bổ khoản này.';
                $this->warnings['partial'] = 'Có khoản gộp ngoài phạm vi lọc. Xem chi tiết đối soát.';
            }
            $this->append('credits', $row, 'A' . $creditId, [$links, $snapshot]);
            $field = isset($entry['duty_rest_id']) ? 'rest_credit' : 'direct';
            $this->employee($row, ['adjustment' => $row['adjustment'], $field => $row['adjustment']]);
        }
    }

    /** Limit the historical JSON to the fields written by the duty workflow. */
    private function verification(mixed $meta): ?array
    {
        if (!is_array($meta)) {
            return null;
        }
        $result = array_intersect_key($meta, array_flip([
            'day_type', 'policy_name', 'rest_type', 'tracking_only', 'result_paid_days',
        ]));
        foreach ($meta['turns'] ?? [] as $turn) {
            $result['turns'][] = array_intersect_key($turn, array_flip([
                'id', 'duty_type_id', 'duty_type_code', 'duty_type_name', 'policy_name', 'requires_attendance_log',
                'evidence', 'verified_mask', 'windows', 'night_shift_id', 'hours', 'has_recorded_pair',
            ]));
        }

        return $result;
    }

    /** Never sum the base or target across successive rest and direct steps. */
    protected function finish(): void
    {
        $this->employees(self::METRICS);
        foreach (['detail', 'rests', 'credits'] as $tab) {
            unset($this->sheets[$tab]['totals']['base'], $this->sheets[$tab]['totals']['target']);
        }
        $totals = $this->sheets['employees']['totals'];
        $this->summary = [
            'Nhân viên có lịch' => count($this->workers),
            'Lịch đã duyệt' => $this->approved,
            'Trực xác nhận' => $totals['verified'] ?? 0,
            'Lượt ra trực' => $totals['rests'] ?? 0,
            'Lượt đã tính' => $this->calculated,
            'Lượt chưa tính' => $totals['unpaid'] ?? 0,
            'Điều chỉnh trực' => $totals['direct'] ?? null,
            'Điều chỉnh ra trực' => $totals['rest_credit'] ?? null,
            'Tổng điều chỉnh' => $totals['adjustment'] ?? null,
        ];
    }
}
