<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

final class LeaveBudgetDetailsTable extends Table
{
    /** Map calculated month rows. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('leave_budget_details');
        $this->setPrimaryKey('id');
        $this->belongsTo('LeaveBudgets', ['foreignKey' => 'leave_budget_id']);
    }

    /** Validate server-produced month values. */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('leave_budget_id')->greaterThan('leave_budget_id', 0)
            ->requirePresence('leave_budget_id', 'create')->notEmptyString('leave_budget_id')
            ->date('month')->requirePresence('month', 'create')->notEmptyDate('month');
        $numbers = [
            'budget', 'add_in', 'used', 'used_in_month', 'used_last_year', 'remain_last_year', 'expired_last_year',
            'remain',
        ];
        foreach ($numbers as $field) {
            $validator->decimal($field)->allowEmptyString($field);
        }

        return $validator;
    }

    /** A month belongs to one master and appears only once. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['leave_budget_id', 'month']), [
            'errorField' => 'month',
            'message' => 'Tháng đã có trong quỹ phép.',
        ]);
        $rules->add($rules->existsIn(['leave_budget_id'], 'LeaveBudgets'));

        return $rules;
    }
}
