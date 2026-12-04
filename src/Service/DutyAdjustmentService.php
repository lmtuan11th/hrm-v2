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
 * Tích hợp đọc dữ liệu RT đã duyệt và lưu snapshot đối soát cùng transaction Attendance.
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
    public function preload(array $employeeIds, string $from, string $to): array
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
        if ($rests === []) {
            return $this->emptyContext();
        }

        $dutyIds = array_values(array_unique(array_map('intval', array_column($rests, 'employee_duty_id'))));
        $duties = $this->load('EmployeeDuties', ['id IN' => $dutyIds]);
        $typeIds = array_values(array_unique(array_filter(array_map('intval', array_column($duties, 'duty_type_id')))));
        $policyIds = array_values(array_unique(array_filter(array_map('intval', array_column($duties, 'duty_policy_id')))));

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
     * Không đụng header khi không có RT Approved trong kỳ.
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
        if ($rests === []) {
            return $data;
        }

        $result = $this->calculator->calculate(array_merge($input, [
            'items' => $data['items'],
            'duty_rests' => $rests,
            'employee_duties' => $context['duties'],
            'duty_types' => $context['types'],
            'duty_policies' => $context['policies'],
            'duty_credit_rules' => $context['rules'],
        ]));

        $data['duty_adjustments'] = $result['snapshots'];
        $data['duty_adjustment_days'] = $result['adjustment_days'];
        $data['duty_checks'] = $result['checks'];
        if ($result['snapshots'] !== []) {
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
    public function assertSourcesStillApproved(array $snapshots, Connection $connection): void
    {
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
        foreach ($snapshots as $row) {
            $rest = $rests->find()->useWriteRole()
                ->where(['id' => (int)$row['duty_rest_id']])
                ->first();
            if ($rest === null || $rest->get('status') !== 'Approved'
                || (int)$rest->get('is_deleted') === 1
                || (int)$rest->get('employee_id') !== (int)$row['employee_id']
                || DutyFields::day($rest->get('rest_date')) !== (string)$row['work_date']) {
                throw new RuntimeException('Đăng ký ra trực đã thay đổi trạng thái trong lúc tính công.');
            }
            $duty = $duties->find()->useWriteRole()
                ->where(['id' => (int)$rest->get('employee_duty_id')])
                ->first();
            if ($duty === null || $duty->get('status') !== 'Approved'
                || (int)$duty->get('is_deleted') === 1
                || (int)$duty->get('employee_id') !== (int)$row['employee_id']
                || (int)$duty->get('duty_policy_id') !== (int)$row['duty_policy_id']
                || DutyFields::nextDay($duty->get('duty_date')) !== (string)$row['work_date']) {
                throw new RuntimeException('Lịch trực nguồn đã thay đổi trong lúc tính công.');
            }
            $type = $types->find()->useWriteRole()
                ->where(AttendanceConfigurationRules::active('DutyTypes'))
                ->where(['id' => (int)$duty->get('duty_type_id')])
                ->first();
            if ($type === null || ((int)$type->get('period_mask') & 4) === 0) {
                throw new RuntimeException('Phân loại trực nguồn không còn chứa phần trực đêm.');
            }
            $rule = $rules->find()->useWriteRole()
                ->where([
                    'duty_policy_id' => (int)$row['duty_policy_id'],
                    'rest_type' => (int)$rest->get('rest_type'),
                    'worked_mask' => (int)$row['worked_mask'],
                    'is_deleted' => 0,
                ])
                ->first();
            if ($rule === null || abs(
                (float)$rule->get('target_paid_days') - (float)$row['target_paid_days']
            ) > 0.00001) {
                throw new RuntimeException('Quy tắc công trực đã thay đổi trong lúc tính công.');
            }
        }
    }

    /**
     * GỌI BÊN TRONG transaction của AttendanceCalculationService::saveEmployee().
     * Bản ghi cùng duty_rest_id được update (không append), và snapshot cũ đã gắn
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

        foreach ($snapshots as $row) {
            if ((int)$row['employee_id'] !== $employeeId) {
                throw new RuntimeException('Dữ liệu đối soát trực không khớp nhân viên.');
            }
            $existing = $table->find()->useWriteRole()
                ->where(['duty_rest_id' => (int)$row['duty_rest_id']])
                ->first();
            if ($existing !== null && (int)$existing->get('employee_id') !== $employeeId) {
                throw new RuntimeException('Bản ghi đối soát hiện có không khớp nhân viên.');
            }
            if ($existing !== null && (int)$existing->get('is_deleted') !== 1
                && (int)$existing->get('attendance_id') !== $attendanceId) {
                // Nếu trùng kỳ công khác, không âm thầm chuyển snapshot sang tháng mới.
                throw new RuntimeException(
                    'Đăng ký RT #' . $row['duty_rest_id'] . ' đã có đối soát tại kỳ công khác; cần kiểm tra kỳ chốt.'
                );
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
                    'Không lưu được duty_daily_adjustments #' . $row['duty_rest_id']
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

    private function load(string $alias, array $conditions): array
    {
        $table = $this->table($alias);
        $query = $table->find()->where($conditions);
        if ($table->getSchema()->hasColumn('is_deleted')) {
            $query->where(AttendanceConfigurationRules::active($alias));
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
