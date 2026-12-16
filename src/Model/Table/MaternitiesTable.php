<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Maternity;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class MaternitiesTable extends Table
{
    use AttendanceInputQueriesTrait;

    public const WRITE_FIELDS = Maternity::WRITE_FIELDS;
    public const DETAIL_FIELDS = [
        'code',
        'employee_id',
        'date_start',
        'date_end',
        'date_end_real',
        'is_pregnant',
        'description',
    ];
    public const LIST_FIELDS = [
        'code',
        'employee_id',
        'date_start',
        'date_end',
        'date_end_real',
        'description',
    ];
    public const PEOPLE = [
        'employee_id' => 'employee',
    ];
    public const DATES = ['date_start', 'date_end', 'date_end_real'];
    public const PAIRS = [['date_start', 'date_end'], ['date_start', 'date_end_real']];

    /** Keep nullable legacy links visible. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('maternities');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id', 'joinType' => 'LEFT']);
    }

    /** Calendar boundaries used consistently for overlap checks and filters. */
    public function windowColumns(): array
    {
        return [
            'Maternities.date_start',
            'CASE WHEN Maternities.date_end IS NULL OR Maternities.date_end_real > Maternities.date_end '
                . 'THEN Maternities.date_end_real ELSE Maternities.date_end END',
        ];
    }

    /** Enforce column sizes without assigning legacy defaults to nullable flags. */
    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::text($validator, 'description', 100);
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        Rules::dateTime($validator, 'date_start', true);
        Rules::dateTime($validator, 'date_end', true);
        Rules::dateTime($validator, 'date_end_real', false);
        Rules::boolean($validator, 'is_pregnant');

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
