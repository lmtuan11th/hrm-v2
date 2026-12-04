<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class DutyDailyAdjustmentsTable extends Table
{
    public const FORMATS = [
        'work_date' => 'Y-m-d',
        'calculated_at' => 'Y-m-d H:i:s',
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('duty_daily_adjustments');
        $this->setPrimaryKey('id');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
        $this->belongsTo('DutyPolicies', ['foreignKey' => 'duty_policy_id', 'joinType' => 'LEFT']);
        $this->belongsTo('DutyRests', ['foreignKey' => 'duty_rest_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = DutyDailyAdjustments.employee_id')
            ->leftJoin(['DutyPolicies' => 'duty_policies'], 'DutyPolicies.id = DutyDailyAdjustments.duty_policy_id')
            ->select([
                'employee_name' => 'Employees.employee_name',
                'employee_code' => 'Employees.code',
                'policy_name' => 'DutyPolicies.policy_name',
            ]);
    }
}
