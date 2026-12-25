<?php

declare(strict_types=1);

namespace App\Service;

use Cake\Chronos\ChronosDate;
use Cake\Chronos\ChronosTime;
use Cake\Database\Connection;
use Cake\Datasource\FactoryLocator;
use Cake\Datasource\Locator\LocatorInterface;
use Cake\ORM\Table;
use DateTimeInterface;
use RuntimeException;

/**
 * Tích hợp đọc dữ liệu trực và RT đã duyệt và lưu snapshot đối soát cùng transaction Attendance.
 * Không thao tác Workdays, AttendanceItems, Overtimes hoặc LeaveDays.
 */
final class DutyAdjustmentService
{
    private readonly LocatorInterface $tables;
    private DutyCreditEngine $calculator;

    public function __construct(?LocatorInterface $tables = null)
    {
        $this->tables = $tables ?? FactoryLocator::get('Table');
        $this->calculator = new DutyCreditEngine();
    }

    /**
     * Tiền nạp theo lô nhân viên và khoảng bao phủ kỳ công, tránh truy vấn từng ngày.
     * $from, $to là YYYY-MM-DD; $to không bao gồm trong truy vấn.
     */
    public function preload(array $employeeIds, string $from, string $to, array $assignments = []): array
    {
        if ($employeeIds === []) {
            return $this->emptyContext();
        }

        $rests = $this->load('DutyRests', [
            'employee_id IN' => $employeeIds,
            'rest_date >=' => $from,
            'rest_date <' => $to,
            'status' => 'Approved',
        ]);
        $directPolicies = [];
        foreach ($assignments as $assignment) {
            foreach ($assignment['duties'] ?? [] as $duty) {
                if ($duty['status'] === 'Approved') {
                    $directPolicies[(int)$duty['duty_policy_id']] = true;
                }
            }
        }
        if (!$rests && !$directPolicies) {
            return $this->emptyContext();
        }

        $dutyIds = array_values(array_unique(array_map('intval', array_column($rests, 'employee_duty_id'))));
        $duties = $dutyIds ? $this->load('EmployeeDuties', ['id IN' => $dutyIds]) : [];
        $typeIds = array_values(array_unique(array_filter(array_map('intval', array_column($duties, 'duty_type_id')))));
        $policyIds = array_unique(array_merge(array_keys($directPolicies), array_column($duties, 'duty_policy_id')));

        return [
            'rests' => $rests,
            'duties' => $duties,
            'types' => $typeIds === [] ? [] : $this->load('DutyTypes', ['id IN' => $typeIds]),
            'policies' => $policyIds === [] ? [] : $this->load('DutyPolicies', ['id IN' => $policyIds]),
            'rules' => $policyIds === [] ? [] : $this->load('DutyCreditRules', [
                'duty_policy_id IN' => $policyIds,
            ]),
        ];
    }

    /**
     * Dữ liệu $data đến trực tiếp từ AttendanceLegacyEngine::calculateEmployee().
     * Chỉ cộng chênh lệch, không cộng tổng mục tiêu vào header.
     */
    public function apply(array $data, array $context, array $input): array
    {
        $employeeId = (int)$input['employee_id'];
        $rests = array_values(array_filter($context['rests'], static fn(array $r): bool =>
            (int)($r['employee_id'] ?? 0) === $employeeId
        ));

        $data['duty_adjustments'] = [];
        $data['duty_adjustment_days'] = 0.0;
        $data['duty_checks'] = [];
        $data['duty_base_paid_work_day'] = $data['header']['paid_work_day'] ?? 0;
        if (!$rests && empty($input['duty_days'])) {
            return $data;
        }

        $schema = $this->table('DutyDailyAdjustments')->getSchema();
        $result = $this->calculator->calculate(array_merge($input, [
            'track_unpriced' => $schema->hasColumn('employee_duty_id') && $schema->hasColumn('verification_snapshot'),
            'items' => $data['items'],
            'paid_base_by_date' => $data['paid_base_by_date'] ?? [],
            'duty_rests' => $rests,
            'employee_duties' => $context['duties'],
            'duty_types' => $context['types'],
            'duty_policies' => $context['policies'],
            'duty_credit_rules' => $context['rules'],
        ]));

        $data['duty_adjustments'] = $result['snapshots'];
        $data['duty_adjustment_days'] = $result['adjustment_days'];
        $data['duty_checks'] = $result['checks'];
        if ($result['adjustment_days'] != 0.0) {
            $data['header']['paid_work_day'] = round(
                (float)($data['header']['paid_work_day'] ?? 0) + $result['adjustment_days'],
                2
            );
        }
        return $data;
    }

    /**
     * Gọi SAU KHI khóa Employees FOR UPDATE, trước khi lưu Attendance.
     * Tránh dùng dữ liệu phê duyệt / mức công đã bị sửa trong lúc tính ngoài transaction.
     */
    public function assertSourcesStillApproved(
        array $snapshots,
        Connection $connection,
        array $workdays,
        array $recorded,
    ): void {
        if ($snapshots === []) {
            return;
        }
        $rests = $this->table('DutyRests');
        $duties = $this->table('EmployeeDuties');
        $types = $this->table('DutyTypes');
        $rules = $this->table('DutyCreditRules');
        foreach ([$rests, $duties, $types, $rules] as $table) {
            if ($table->getConnection() !== $connection) {
                throw new RuntimeException('Nguồn duyệt ra trực phải dùng chung kết nối với bảng công.');
            }
        }
        $direct = array_filter($snapshots, static fn(array $row): bool => isset($row['employee_duty_id']));
        if ($direct) {
            $this->verifyDirectSources($direct, $connection, $workdays, $recorded);
        }
        $restIds = array_filter(array_column($snapshots, 'duty_rest_id'));
        if (!$restIds) {
            return;
        }
        $registrations = $rests->find()->useWriteRole()->where(['id IN' => $restIds])->all()->indexBy('id')->toArray();
        $dutyIds = array_column($registrations, 'employee_duty_id');
        $sources = $dutyIds ? $duties->find()->useWriteRole()->where(['id IN' => $dutyIds])
            ->all()->indexBy('id')->toArray() : [];
        $typeIds = array_column($sources, 'duty_type_id');
        $catalog = $typeIds ? $types->find()->useWriteRole()->where(AttendanceConfigurationRules::active('DutyTypes'))
            ->where(['id IN' => $typeIds])->all()->indexBy('id')->toArray() : [];
        $matrix = [];
        foreach ($this->load('DutyCreditRules', [
            'duty_policy_id IN' => array_unique(array_column($snapshots, 'duty_policy_id')),
        ], lock: true) as $rule) {
            if (isset($rule['rest_type'])) {
                $matrix[$rule['duty_policy_id']][$rule['rest_type']][$rule['worked_mask']] = $rule;
            }
        }
        foreach ($snapshots as $row) {
            if (isset($row['employee_duty_id'])) {
                continue;
            }
            $rest = $registrations[$row['duty_rest_id']] ?? null;
            if ($rest === null || $rest->get('status') !== 'Approved'
                || (int)$rest->get('is_deleted') === 1
                || (int)$rest->get('employee_id') !== (int)$row['employee_id']
                || DutyFields::day($rest->get('rest_date')) !== (string)$row['work_date']) {
                throw new RuntimeException('Đăng ký ra trực đã thay đổi trạng thái trong lúc tính công.');
            }
            $duty = $sources[$rest->get('employee_duty_id')] ?? null;
            if ($duty === null || $duty->get('status') !== 'Approved'
                || (int)$duty->get('is_deleted') === 1
                || (int)$duty->get('employee_id') !== (int)$row['employee_id']
                || (int)$duty->get('duty_policy_id') !== (int)$row['duty_policy_id']
                || DutyFields::nextDay($duty->get('duty_date')) !== (string)$row['work_date']) {
                throw new RuntimeException('Lịch trực nguồn đã thay đổi trong lúc tính công.');
            }
            $type = $catalog[$duty->get('duty_type_id')] ?? null;
            if ($type === null || ((int)$type->get('period_mask') & 4) === 0) {
                throw new RuntimeException('Phân loại trực nguồn không còn chứa phần trực đêm.');
            }
            $rule = $matrix[$row['duty_policy_id']][$rest->get('rest_type')][$row['worked_mask']] ?? null;
            if (!$rule || (int)$rule['id'] !== (int)$row['duty_credit_rule_id']
                || abs((float)$rule['target_paid_days'] - (float)$row['target_paid_days']) > 0.00001) {
                throw new RuntimeException('Quy tắc công trực đã thay đổi trong lúc tính công.');
            }
        }
    }

    /** Verify approval and rule again after locking the employee. */
    private function verifyDirectSources(
        array $rows,
        Connection $connection,
        array $workdays,
        array $recorded,
    ): void {
        $id = (int)reset($rows)['employee_id'];
        $dates = array_column($rows, 'work_date');
        $from = min($dates);
        $to = max($dates);
        $evidence = new DutyEvidenceService();
        $context = $evidence->load($connection, [$id], $from, $to);
        $days = $evidence->processingDays($context[$id] ?? [], $from, $to, $recorded);
        $rules = $this->load('DutyCreditRules', [
            'duty_policy_id IN' => array_values(array_unique(array_column($rows, 'duty_policy_id'))),
        ], lock: true);
        foreach ($rows as $row) {
            $date = $row['work_date'];
            $source = $this->calculator->directSource(
                $days[$date]['turns'] ?? [], $id, $date, $workdays, $rules, trackUnpriced: true,
            );
            if (!$source || array_diff_assoc($source, $row)) {
                throw new RuntimeException("Lịch, xác nhận hoặc quy tắc trực ngày {$date} đã thay đổi trong lúc tính.");
            }
        }
    }

    /**
     * GỌI BÊN TRONG transaction của AttendanceCalculationService::saveEmployee().
     * Cập nhật theo khóa nguồn của từng nghiệp vụ. Snapshot cũ đã gắn
     * attendance cũ được đánh dấu is_deleted=1. Preview KHÔNG gọi hàm này.
     */
    public function syncSnapshots(
        array $snapshots,
        int $attendanceId,
        array $oldAttendanceIds,
        int $employeeId,
        int $userId
    ): void {
        $table = $this->table('DutyDailyAdjustments');
        if ($oldAttendanceIds !== []) {
            $table->updateAll(
                [
                    'is_deleted' => 1,
                    'modified_by' => (string)$userId,
                    'modified' => date('Y-m-d H:i:s'),
                ],
                [
                    'attendance_id IN' => $oldAttendanceIds,
                    'employee_id' => $employeeId,
                    'OR' => ['is_deleted' => 0, 'is_deleted IS' => null],
                ]
            );
        }

        $indexed = [];
        foreach (['employee_duty_id', 'duty_rest_id'] as $field) {
            $ids = array_filter(array_column($snapshots, $field));
            if ($ids && $table->getSchema()->hasColumn($field)) {
                $indexed[$field] = $table->find()->useWriteRole()->where([$field . ' IN' => $ids])
                    ->all()->indexBy($field)->toArray();
            }
        }
        foreach ($snapshots as $row) {
            if ((int)$row['employee_id'] !== $employeeId) {
                throw new RuntimeException('Dữ liệu đối soát trực không khớp nhân viên.');
            }
            $source = isset($row['employee_duty_id']) ? 'employee_duty_id' : 'duty_rest_id';
            $existing = $indexed[$source][$row[$source]] ?? null;
            if ($existing !== null && (int)$existing->get('employee_id') !== $employeeId) {
                throw new RuntimeException('Bản ghi đối soát hiện có không khớp nhân viên.');
            }
            if ($existing !== null && (int)$existing->get('is_deleted') !== 1
                && (int)$existing->get('attendance_id') !== $attendanceId) {
                // Nếu trùng kỳ công khác, không âm thầm chuyển snapshot sang tháng mới.
                throw new RuntimeException(
                    'Nguồn ' . $source . ' #' . $row[$source] . ' đã có đối soát tại kỳ công khác.',
                );
            }

            $meta = json_decode($row['verification_snapshot'], true, flags: JSON_THROW_ON_ERROR);
            if ($table->getSchema()->hasColumn('verification_snapshot')) {
                $meta['tracking_only'] = $row['tracking_only'] ?? false;
                $meta['result_paid_days'] = round($row['base_paid_days'] + $row['adjustment_paid_days'], 2);
                $row['verification_snapshot'] = json_encode($meta, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            } else {
                if (!empty($row['tracking_only']) || in_array(false, array_column($meta['turns'] ?? [], 'requires_attendance_log'), true)) {
                    throw new RuntimeException('Cần nâng cấp dữ liệu xác nhận trực trước khi ghi công trực.');
                }
                unset($row['verification_snapshot']);
            }
            unset($row['tracking_only']);
            if (!$table->getSchema()->hasColumn('duty_credit_rule_id')) {
                if (isset($row['employee_duty_id'])) {
                    throw new RuntimeException('Cần áp dụng cấu trúc công trực trước khi ghi.');
                }
                unset($row['duty_credit_rule_id']);
            }
            $fields = array_merge($row, [
                'attendance_id' => $attendanceId,
                'calculated_at' => date('Y-m-d H:i:s'),
                'modified_by' => (string)$userId,
                'modified' => date('Y-m-d H:i:s'),
                'is_deleted' => 0,
            ]);
            $entity = $existing ?? $table->newEmptyEntity();
            if ($existing === null) {
                $fields['created_by'] = (string)$userId;
                $fields['created'] = date('Y-m-d H:i:s');
            }
            // set() từng field: không phụ thuộc Entity::_accessible ở các field audit.
            foreach ($fields as $field => $value) {
                $entity->set($field, $value);
            }
            if (!$table->save($entity, ['atomic' => false, 'checkRules' => false])) {
                throw new RuntimeException(
                    'Không lưu được duty_daily_adjustments cho ' . $source . ' #' . $row[$source],
                );
            }
        }
    }

    private function emptyContext(): array
    {
        return [
            'rests' => [],
            'duties' => [],
            'types' => [],
            'policies' => [],
            'rules' => [],
        ];
    }

    private function table(string $alias): Table
    {
        return $this->tables->get($alias);
    }

    /** Lock effective rule versions only during the final transaction check. */
    private function load(string $alias, array $conditions, bool $lock = false): array
    {
        $table = $this->table($alias);
        $query = $table->find()->useWriteRole()->where($conditions);
        if ($table->getSchema()->hasColumn('is_deleted')) {
            $query->where(AttendanceConfigurationRules::active($alias));
        }
        if ($lock) {
            AttendanceConfigurationRules::locked($query, $table->getConnection());
        }
        $rows = $query->enableHydration(false)->toArray();
        foreach ($rows as &$row) {
            foreach ($row as &$value) {
                if ($value instanceof ChronosDate) {
                    $value = DutyFields::day($value);
                } elseif ($value instanceof ChronosTime) {
                    $value = $value->format('H:i:s');
                } elseif ($value instanceof DateTimeInterface) {
                    $value = $value->format('Y-m-d H:i:s');
                }
            }
            unset($value);
        }
        unset($row);
        return $rows;
    }
}
