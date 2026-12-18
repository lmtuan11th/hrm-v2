<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Enum\LeaveDurationType;
use App\Model\Entity\LeaveDay;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class LeaveDaysTable extends Table
{
    public const DATES = ['date_start', 'date_end', 'date_inform', 'created'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('leave_days');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('CurrentApprovers', ['className' => 'Employees', 'foreignKey' => 'current_approve_by']);
        $this->belongsTo('NextApprovers', ['className' => 'Employees', 'foreignKey' => 'next_approve_by']);
        $this->belongsTo('LeaveTypes', ['foreignKey' => 'leave_type_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where([$this->aliasField('is_deleted') => 0]);
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        $query->leftJoin(['Employees' => 'employees'], 'Employees.id = LeaveDays.employee_id');
        $query->leftJoin(['CurrentApprovers' => 'employees'], 'CurrentApprovers.id = LeaveDays.current_approve_by');
        $query->leftJoin(['NextApprovers' => 'employees'], 'NextApprovers.id = LeaveDays.next_approve_by');
        $query->leftJoin(['LeaveTypes' => 'leave_types'], 'LeaveTypes.id = LeaveDays.leave_type_id');
        $query->select([
            'employee_name' => 'Employees.employee_name',
            'employee_code' => 'Employees.code',
            'current_approver_name' => 'CurrentApprovers.employee_name',
            'current_approver_code' => 'CurrentApprovers.code',
            'next_approver_name' => 'NextApprovers.employee_name',
            'next_approver_code' => 'NextApprovers.code',
            'leave_type_name' => 'LeaveTypes.name',
            'leave_type_code' => 'LeaveTypes.code',
        ]);

        return $query;
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        foreach (['current_approve_by', 'next_approve_by'] as $field) {
            Rules::integer($validator, $field, 1, 2147483647);
        }
        Rules::integer($validator, 'leave_type_id', 1, 2147483647, required: true);
        Rules::dateTime($validator, 'date_start', true);
        Rules::dateTime($validator, 'date_end', true);
        Rules::dateTime($validator, 'date_inform', false);
        foreach (['is_feedback', 'is_send_mail', 'is_document_ins', 'is_pregnant'] as $field) {
            Rules::boolean($validator, $field);
        }
        $validator->allowEmptyString('duration_type')
            ->inList('duration_type', LeaveDurationType::values(), 'Hình thức nghỉ không hợp lệ.');
        foreach ([
            'code' => 32,
            'status' => 32,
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
        Rules::references($rules, $this, ['leave_type_id' => 'leave_types'], nullIsActive: false);
        $rules->add(static function (LeaveDay $row): bool {
            if (!$row->isNew() && !$row->isDirty('date_start') && !$row->isDirty('date_end')) {
                return true;
            }
            $start = $row->get('date_start');
            $end = $row->get('date_end');

            return $start === null || $end === null || $start <= $end;
        }, 'timeRange', [
            'errorField' => 'date_end',
            'message' => 'Thời gian kết thúc phải bằng hoặc sau thời gian bắt đầu.',
        ]);

        return $rules;
    }
}
