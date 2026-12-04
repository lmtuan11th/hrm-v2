<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\EmployeeDuty;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeeDutiesTable extends Table
{
    public const FORMATS = [
        'duty_date' => 'Y-m-d',
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
        'approved_at' => 'Y-m-d H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_duties');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
        $this->belongsTo('DutyTypes', ['foreignKey' => 'duty_type_id', 'joinType' => 'LEFT']);
        $this->belongsTo('DutyPolicies', ['foreignKey' => 'duty_policy_id', 'joinType' => 'LEFT']);
        $this->belongsTo('Shifts', ['foreignKey' => 'night_shift_id', 'joinType' => 'LEFT']);
        $this->hasMany('DutyRests', ['foreignKey' => 'employee_duty_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = EmployeeDuties.employee_id')
            ->leftJoin(['DutyTypes' => 'duty_types'], 'DutyTypes.id = EmployeeDuties.duty_type_id')
            ->leftJoin(['DutyPolicies' => 'duty_policies'], 'DutyPolicies.id = EmployeeDuties.duty_policy_id')
            ->leftJoin(['Shifts' => 'shifts'], 'Shifts.id = EmployeeDuties.night_shift_id')
            ->select([
                'employee_name' => 'Employees.employee_name',
                'employee_code' => 'Employees.code',
                'duty_type_name' => 'DutyTypes.duty_type_name',
                'policy_name' => 'DutyPolicies.policy_name',
                'shift_name' => 'Shifts.shift_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        DutyFields::date($validator, 'duty_date');
        Rules::integer($validator, 'duty_type_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::integer($validator, 'duty_policy_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::integer($validator, 'night_shift_id', 1, Rules::MAX_UNSIGNED_ID);
        Rules::text($validator, 'description', 500);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'employee_id' => 'employees',
            'duty_type_id' => 'duty_types',
            'duty_policy_id' => 'duty_policies',
            'night_shift_id' => 'shifts',
        ]);
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueCode', 'Mã phân công đã tồn tại.');
        Rules::uniqueActive($rules, $this, ['employee_id', 'duty_date'], 'uniqueEmployeeDay', 'Nhân viên đã có phân công trong ngày.');
        $rules->add(function (EmployeeDuty $row): bool {
            if (!$row->isNew() && array_intersect(
                ['employee_id', 'duty_date', 'duty_type_id', 'duty_policy_id', 'night_shift_id'],
                $row->getDirty(),
            ) === []) {
                return true;
            }

            return $this->validateAssignment($row);
        }, 'assignmentScope', ['errorField' => 'duty_policy_id', 'message' => 'Chính sách hoặc loại trực không áp dụng cho ngày trực.']);

        return $rules;
    }

    public function findApprovedNight(SelectQuery $query): SelectQuery
    {
        return $query->find('visible')->find('withNames')
            ->where(['EmployeeDuties.status' => 'Approved'])
            ->where(Rules::active('DutyTypes'))
            ->andWhere('(DutyTypes.period_mask & 4) <> 0');
    }

    public function hasRest(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'duty_rests', ['employee_duty_id'], $id);
    }

    private function validateAssignment(EmployeeDuty $row): bool
    {
        $policy = $this->getAssociation('DutyPolicies')->getTarget()->find('visible')->useWriteRole()
            ->where(['DutyPolicies.id' => $row->get('duty_policy_id')])->first();
        $type = $this->getAssociation('DutyTypes')->getTarget()->find('visible')->useWriteRole()
            ->where(['DutyTypes.id' => $row->get('duty_type_id')])->first();
        $day = DutyFields::day($row->get('duty_date'));
        if ($policy === null || $type === null || !$policy->get('is_active') || !$type->get('is_active')
            || DutyFields::day($policy->get('date_effective')) > $day) {
            return false;
        }

        if ($row->get('night_shift_id') !== null && (((int)$type->get('period_mask') & DutyFields::NIGHT) === 0)) {
            $row->setError('night_shift_id', ['nightOnly' => 'Chỉ chọn ca đêm nếu loại trực có phần đêm.']);
            return false;
        }

        $employeeId = (int)$row->get('employee_id');
        foreach (['org_structure_id' => 'work_histories', 'att_grade_type_id' => 'att_grades'] as $scope => $source) {
            if (!$policy->get($scope)) {
                continue;
            }
            $query = $this->getConnection()->selectQuery()->from($source)->select([$scope])->useWriteRole()
                ->where(Rules::active($source))
                ->where(['employee_id' => $employeeId, 'date_effective <' => $day . ' 23:59:59'])
                ->orderBy(['date_effective' => 'DESC'])->limit(1);
            if ($source === 'work_histories') {
                $query->where(['OR' => ['date_expiry IS' => null, 'date_expiry >=' => $day . ' 00:00:00']]);
            }
            $record = $query->execute()->fetch('assoc');
            if ($record === false || (int)$record[$scope] !== (int)$policy->get($scope)) {
                $row->setError('duty_policy_id', [
                    'scope' => 'Chính sách không khớp đơn vị hoặc phương thức công của nhân viên tại ngày trực.',
                ]);
                return false;
            }
        }

        return true;
    }
}
