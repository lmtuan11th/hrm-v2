<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DutyCreditRulesTable extends Table
{
    public const FORMATS = [
        'created' => 'Y-m-d H:i:s',
        'modified' => 'Y-m-d H:i:s',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('duty_credit_rules');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('DutyPolicies', ['foreignKey' => 'duty_policy_id', 'joinType' => 'LEFT']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['DutyPolicies' => 'duty_policies'], 'DutyPolicies.id = DutyCreditRules.duty_policy_id')
            ->select([
                'policy_name' => 'DutyPolicies.policy_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'duty_policy_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::integer($validator, 'rest_type', 0, 3, required: true);
        Rules::integer($validator, 'worked_mask', 0, 3, required: true);
        Rules::decimal($validator, 'target_paid_days', 6, signed: false);
        $validator->requirePresence('target_paid_days', 'create')
            ->notEmptyString('target_paid_days', 'Vui lòng nhập số công.')
            ->lessThanOrEqual('target_paid_days', 3, 'Công mục tiêu phải từ 0 đến 3.');
        Rules::text($validator, 'description', 255);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'duty_policy_id' => 'duty_policies',
        ]);
        Rules::uniqueActive(
            $rules, $this, ['duty_policy_id', 'rest_type', 'worked_mask'],
            'uniqueMatrix', 'Đã có quy tắc cho tổ hợp này.', activeOnly: false,
        );

        return $rules;
    }

    public function hasApprovedDuties(int $policyId): bool
    {
        return $this->getConnection()->selectQuery()->from('employee_duties')->select(['id'])->useWriteRole()
            ->where(Rules::active('employee_duties'))
            ->where(['duty_policy_id' => $policyId, 'status' => 'Approved'])
            ->limit(1)->execute()->fetch('assoc') !== false;
    }
}
