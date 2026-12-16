<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Holiday;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class HolidaysTable extends Table
{
    use AttendanceInputQueriesTrait;

    public const WRITE_FIELDS = Holiday::WRITE_FIELDS;
    public const DETAIL_FIELDS = [
        'code',
        'holiday_name',
        'holiday_type',
        'country_id',
        'holiday_date',
        'description',
    ];
    public const LIST_FIELDS = [
        'code',
        'holiday_name',
        'holiday_type',
        'country_id',
        'holiday_date',
        'description',
    ];
    public const PEOPLE = [];
    public const DATES = ['holiday_date'];

    /** Keep nullable legacy links visible. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('holidays');
        $this->setDisplayField('holiday_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    /** Calendar boundaries used consistently for overlap checks and filters. */
    public function windowColumns(): array
    {
        return ['Holidays.holiday_date', 'Holidays.holiday_date'];
    }

    /** Enforce column sizes without assigning legacy defaults to nullable flags. */
    public function validationDefault(Validator $validator): Validator
    {
        Rules::text($validator, 'code', 32);
        Rules::text($validator, 'description', 100);
        Rules::text($validator, 'holiday_name', 100, true);
        Rules::text($validator, 'holiday_type', 32);
        Rules::integer($validator, 'country_id', 1, 2147483647);
        Rules::dateTime($validator, 'holiday_date', true);

        return $validator;
    }

    /** Validate only newly assigned references, retaining historical IDs. */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::references($rules, $this, [
            'country_id' => 'countries',
        ]);

        return $rules;
    }

    /** A country is metadata, not a restriction on the Workday calendar. */
    public function formOptions(): array
    {
        return ['countries' => OptionService::getReferenceList($this->getConnection(), 'countries')];
    }
}
