<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Overtime;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class OvertimesTable extends Table
{
    public const DATES = ['work_date', 'in_time', 'out_time', 'created'];
    public const SLOTS = [1, 2, 3, 4];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('overtimes');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('CurrentApprovers', ['className' => 'Employees', 'foreignKey' => 'current_approve_by']);
        $this->belongsTo('NextApprovers', ['className' => 'Employees', 'foreignKey' => 'next_approve_by']);
        $this->belongsTo('Shifts', ['foreignKey' => 'shift_id']);
        foreach (self::SLOTS as $slot) {
            $this->belongsTo('OvertimeTypes' . $slot, [
                'className' => 'OvertimeTypes',
                'foreignKey' => 'overtime_type_id' . $slot,
            ]);
        }
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where([$this->aliasField('is_deleted') => 0]);
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        $query->leftJoin(['Employees' => 'employees'], 'Employees.id = Overtimes.employee_id');
        $query->leftJoin(['CurrentApprovers' => 'employees'], 'CurrentApprovers.id = Overtimes.current_approve_by');
        $query->leftJoin(['NextApprovers' => 'employees'], 'NextApprovers.id = Overtimes.next_approve_by');
        $query->leftJoin(['Shifts' => 'shifts'], 'Shifts.id = Overtimes.shift_id');
        $query->select([
            'employee_name' => 'Employees.employee_name',
            'employee_code' => 'Employees.code',
            'current_approver_name' => 'CurrentApprovers.employee_name',
            'current_approver_code' => 'CurrentApprovers.code',
            'next_approver_name' => 'NextApprovers.employee_name',
            'next_approver_code' => 'NextApprovers.code',
            'shift_name' => 'Shifts.shift_name',
            'shift_code' => 'Shifts.code',
        ]);

        foreach (self::SLOTS as $slot) {
            $alias = 'OvertimeTypes' . $slot;
            $query->leftJoin([$alias => 'overtime_types'], $alias . '.id = Overtimes.overtime_type_id' . $slot)
                ->select([
                    'overtime_type_' . $slot . '_name' => $alias . '.overtime_type_name',
                    'overtime_type_' . $slot . '_code' => $alias . '.code',
                ]);
        }

        return $query;
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        foreach (['current_approve_by', 'next_approve_by'] as $field) {
            Rules::integer($validator, $field, 1, 2147483647);
        }
        Rules::integer($validator, 'shift_id', 1, 2147483647);
        Rules::decimal($validator, 'approved_hours', 10, signed: false);
        foreach (self::SLOTS as $slot) {
            Rules::integer($validator, 'overtime_type_id' . $slot, 1, 2147483647);
            Rules::decimal($validator, 'register_hours' . $slot, 10, signed: false);
        }
        Rules::dateTime($validator, 'work_date', true);
        Rules::dateTime($validator, 'in_time', false);
        Rules::dateTime($validator, 'out_time', false);
        foreach (['is_feedback', 'is_send_mail'] as $field) {
            Rules::boolean($validator, $field);
        }
        foreach ([
            'code' => 32,
            'duration_type' => 32,
            'status' => 32,
            'reason_ot' => 200,
            'feedback_comment' => 1000,
            'reject_comment' => 1000,
            'description' => 100,
        ] as $field => $length) {
            Rules::text($validator, $field, $length);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'employee_id' => 'employees',
            'current_approve_by' => 'employees',
            'next_approve_by' => 'employees',
        ], activeOnly: false);
        $types = array_fill_keys(array_map(static fn(int $slot): string => 'overtime_type_id' . $slot, self::SLOTS), 'overtime_types');
        Rules::references($rules, $this, ['shift_id' => 'shifts'] + $types, nullIsActive: false);
        foreach (self::SLOTS as $slot) {
            $hours = 'register_hours' . $slot;
            $type = 'overtime_type_id' . $slot;
            $rules->add(static function (Overtime $row) use ($hours, $type): bool {
                return (!$row->isNew() && !$row->isDirty($hours) && !$row->isDirty($type))
                    || (($row->get($hours) === null) === ($row->get($type) === null));
            }, 'hoursAndType' . $slot, [
                'errorField' => $type,
                'message' => 'Nhập cùng số giờ và loại tăng ca cho nhóm ' . $slot . '.',
            ]);
        }
        $rules->add(static function (Overtime $row): bool {
            if (!$row->isNew() && !$row->isDirty('in_time') && !$row->isDirty('out_time')) {
                return true;
            }
            $start = $row->get('in_time');
            $end = $row->get('out_time');

            return ($start === null && $end === null) || ($start !== null && $end !== null && $start <= $end);
        }, 'timeRange', [
            'errorField' => 'out_time',
            'message' => 'Nhập đủ hai mốc tăng ca. Mốc kết thúc phải bằng hoặc sau mốc bắt đầu.',
        ]);

        return $rules;
    }
}
