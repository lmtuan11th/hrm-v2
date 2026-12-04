<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\DutyRest;
use App\Model\Entity\EmployeeDuty;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DutyRestsTable extends Table
{
    public const FORMATS = [
        'source_duty_date' => 'Y-m-d',
        'rest_date' => 'Y-m-d',
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
        'approved_at' => 'Y-m-d H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('duty_rests');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
        $this->belongsTo('EmployeeDuties', ['foreignKey' => 'employee_duty_id', 'joinType' => 'LEFT']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = DutyRests.employee_id')
            ->leftJoin(['EmployeeDuties' => 'employee_duties'], 'EmployeeDuties.id = DutyRests.employee_duty_id')
            ->select([
                'employee_name' => 'Employees.employee_name',
                'employee_code' => 'Employees.code',
                'source_duty_date' => 'EmployeeDuties.duty_date',
                'source_code' => 'EmployeeDuties.code',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'employee_duty_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::integer($validator, 'rest_type', 0, 3, required: true);
        Rules::text($validator, 'description', 500);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'employee_duty_id' => 'employee_duties',
        ]);
        Rules::uniqueActive($rules, $this, ['employee_duty_id'], 'uniqueSource', 'Lịch trực đã có đăng ký ra trực.');
        Rules::uniqueActive($rules, $this, ['employee_id', 'rest_date'], 'uniqueEmployeeDay', 'Nhân viên đã có đăng ký ra trực trong ngày.');
        $rules->add(function (DutyRest $row): bool {
            $source = $this->approvedNightDuty((int)$row->get('employee_duty_id'));

            return $source !== null && (int)$source->get('employee_id') === (int)$row->get('employee_id')
                && DutyFields::nextDay($source->get('duty_date')) === DutyFields::day($row->get('rest_date'));
        }, 'approvedNightDuty', ['errorField' => 'employee_duty_id', 'message' => 'Chỉ đăng ký ra trực cho lịch trực đêm đã duyệt.']);

        return $rules;
    }

    public function approvedNightDuty(int $id): ?EmployeeDuty
    {
        return $this->getAssociation('EmployeeDuties')->getTarget()->find('approvedNight')->useWriteRole()
            ->select(['EmployeeDuties.id', 'EmployeeDuties.employee_id', 'EmployeeDuties.duty_date'])
            ->where(['EmployeeDuties.id' => $id])->first();
    }

    public function hasSnapshot(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'duty_daily_adjustments', ['duty_rest_id'], $id);
    }

    public function hasRequest(int $sourceId, int $employeeId, string $day): bool
    {
        return $this->find('visible')->useWriteRole()->select(['id'])->where(['OR' => [
            ['employee_duty_id' => $sourceId],
            ['employee_id' => $employeeId, 'rest_date' => $day],
        ]])->first() !== null;
    }
}
