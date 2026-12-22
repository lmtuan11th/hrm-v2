<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

final class LeaveBudgetsTable extends Table
{
    /** Map the annual header and its monthly snapshots. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('leave_budgets');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->hasMany('LeaveBudgetDetails', ['foreignKey' => 'leave_budget_id']);
    }

    /** Validate only permitted carry fields and server-generated identity. */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('employee_id')->greaterThan('employee_id', 0)
            ->requirePresence('employee_id', 'create')->notEmptyString('employee_id')
            ->integer('year_budget')->range('year_budget', [1900, 9998])
            ->requirePresence('year_budget', 'create')->notEmptyString('year_budget')
            ->scalar('leave_type')->inList('leave_type', ['AnnualLeave'])
            ->requirePresence('leave_type', 'create')->notEmptyString('leave_type')
            ->date('month_start')->requirePresence('month_start', 'create')->notEmptyDate('month_start')
            ->date('month_end')->requirePresence('month_end', 'create')->notEmptyDate('month_end');

        return $this->validationCarry($validator);
    }

    /** Validate the manual form independently of the generated header identity. */
    public function validationCarry(Validator $validator): Validator
    {
        return $validator
            ->decimal('addin_last_year')->range('addin_last_year', [0, 99999999.9999])
            ->add('addin_last_year', 'fourDecimals', [
                'rule' => static fn($value): bool => is_scalar($value)
                    && preg_match('/\A\d{1,8}(?:\.\d{1,4})?\z/', (string)$value) === 1,
                'message' => 'Phép tồn tối đa 8 chữ số nguyên và 4 chữ số lẻ.',
            ])
            ->allowEmptyDate('expire_last_year')->date('expire_last_year')
            ->allowEmptyString('description')->maxLength('description', 100);
    }

    /** Visible header lookup for report and detail screens. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active($this->getAlias()));
    }

    /** The business key remains unique even if a row was soft-deleted. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['employee_id', 'leave_type', 'year_budget']), [
            'errorField' => 'employee_id',
            'message' => 'Quỹ phép của nhân viên trong năm đã tồn tại.',
        ]);
        $rules->add($rules->existsIn(['employee_id'], 'Employees'));

        return $rules;
    }
}
