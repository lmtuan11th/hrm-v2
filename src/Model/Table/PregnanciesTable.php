<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Enum\PregnancyEarlyType;
use App\Model\Entity\Pregnancy;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class PregnanciesTable extends Table
{
    use AttendanceInputQueriesTrait;

    public const WRITE_FIELDS = Pregnancy::WRITE_FIELDS;
    public const DETAIL_FIELDS = [
        'code',
        'employee_id',
        'date_start',
        'date_end',
        'pregnancy_type',
        'early_type',
        'children_name',
        'children_birthday',
        'is_pregnant',
        'description',
        'relative_id',
    ];
    public const LIST_FIELDS = [
        'code',
        'employee_id',
        'date_start',
        'date_end',
        'pregnancy_type',
        'early_type',
        'description',
    ];
    public const PEOPLE = [
        'employee_id' => 'employee',
    ];
    public const DATES = ['date_start', 'date_end', 'children_birthday'];
    public const PAIRS = [['date_start', 'date_end']];

    /** Keep nullable legacy links visible. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('pregnancies');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
    }

    /** Calendar boundaries used consistently for overlap checks and filters. */
    public function windowColumns(): array
    {
        return ['Pregnancies.date_start', 'Pregnancies.date_end'];
    }

    /** Enforce column sizes without assigning legacy defaults to nullable flags. */
    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::text($validator, 'description', 100);
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        Rules::dateTime($validator, 'date_start', true);
        Rules::dateTime($validator, 'date_end', true);
        Rules::dateTime($validator, 'children_birthday', false);
        Rules::text($validator, 'children_name', 100);
        Rules::text($validator, 'pregnancy_type', 32);
        Rules::boolean($validator, 'is_pregnant');
        $validator->allowEmptyString('early_type')
            ->inList('early_type', array_keys(PregnancyEarlyType::options()), 'Hình thức áp dụng không hợp lệ.');

        return $validator;
    }

    /** Validate only newly assigned references, retaining historical IDs. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'employee_id' => 'employees',
        ]);

        return $rules;
    }
}
