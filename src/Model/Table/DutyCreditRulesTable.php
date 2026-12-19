<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class DutyCreditRulesTable extends Table
{
    public const FORMATS = [
        'date_effective' => 'Y-m-d',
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
        Rules::integer($validator, 'rest_type', 0, 3);
        Rules::integer($validator, 'worked_mask', 0, 3);
        Rules::integer($validator, 'duty_mask', 1, 7);
        $validator->allowEmptyString('day_type')
            ->inList('day_type', array_keys(DutyFields::LABELS['day_type']), 'Loại ngày không hợp lệ.')
            ->allowEmptyDate('date_effective')
            ->add('date_effective', 'sqlDate', [
                'rule' => static fn(mixed $value): bool => is_string($value) && DutyFields::validDate($value),
                'message' => 'Ngày hiệu lực không hợp lệ.',
            ]);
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

        $rules->add(static function (EntityInterface $row): bool {
            $direct = $row->get('day_type') !== null;
            if ($direct) {
                return $row->get('duty_mask') !== null && $row->get('date_effective') !== null
                    && $row->get('rest_type') === null && $row->get('worked_mask') === null;
            }

            return $row->get('rest_type') !== null && $row->get('worked_mask') !== null
                && $row->get('duty_mask') === null && $row->get('date_effective') === null;
        }, 'creditScope', [
            'errorField' => 'duty_policy_id',
            'message' => 'Chọn đủ thông tin cho một nhóm quy tắc trực hoặc ra trực.',
        ]);
        Rules::uniqueActive(
            $rules,
            $this,
            ['duty_policy_id', 'day_type', 'duty_mask', 'date_effective'],
            'uniqueDirect',
            'Đã có quy tắc trực cho tổ hợp và ngày hiệu lực này.',
            activeOnly: false,
        );

        return $rules;
    }

    /** Retired snapshots also protect the applied rule. */
    public function hasSnapshot(int $ruleId): bool
    {
        return $this->getConnection()->selectQuery()->from('duty_daily_adjustments')->select(['id'])->useWriteRole()
            ->where(['duty_credit_rule_id' => $ruleId])->limit(1)->execute()->fetch('assoc') !== false;
    }

    public function hasApprovedDuties(int $policyId): bool
    {
        return $this->getConnection()->selectQuery()->from('employee_duties')->select(['id'])->useWriteRole()
            ->where(Rules::active('employee_duties'))
            ->where(['duty_policy_id' => $policyId, 'status' => 'Approved'])
            ->limit(1)->execute()->fetch('assoc') !== false;
    }
}
