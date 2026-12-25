<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceFormulaRegistry;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use RuntimeException;

class AttGradeTypesTable extends Table
{
    public const SHIFT_FIELDS = [
        'shift_monday_id', 'shift_tuesday_id', 'shift_wednesday_id', 'shift_thursday_id', 'shift_friday_id', 'shift_saturday_id', 'shift_sunday_id',
    ];
    public const LEAVE_FIELDS = ['miss_in_out_leave_id', 'pregnant_leave_id', 'business_leave_id', 'holiday_leave_id'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('att_grade_types');
        $this->setDisplayField('att_grade_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('AttGrades', ['foreignKey' => 'att_grade_type_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active('AttGradeTypes'));
    }

    public function validationDefault(Validator $validator): Validator
    {
        foreach (['code' => 32, 'att_grade_name' => 100] as $field => $length) {
            Rules::text($validator, $field, $length, required: true);
        }
        Rules::text($validator, 'description', 100);
        Rules::text($validator, 'annual_seniority_type', 32);
        $registry = new AttendanceFormulaRegistry();
        foreach (AttendanceFormulaRegistry::LENGTHS as $field => $length) {
            Rules::text($validator, $field, $length);
            $validator->add($field, 'expression', [
                'rule' => static function (mixed $value) use ($registry, $field): bool|string {
                    if (!is_string($value)) {
                        return false;
                    }
                    try {
                        $registry->validate($field, $value);

                        return true;
                    } catch (RuntimeException $error) {
                        return $error->getMessage();
                    }
                },
                'message' => 'Công thức không hợp lệ.',
            ]);
        }
        foreach (['w_from', 'w_end', 'l_from', 'l_end', 'ot_from', 'ot_end'] as $field) {
            Rules::integer($validator, $field, 1, 31);
        }
        foreach (['w_closed', 'w_deposit'] as $field) {
            Rules::integer($validator, $field, -2147483648, 2147483647);
        }
        $validator->inList('method_count_type', ['Addition', 'Subtraction'], 'Giá trị không hợp lệ.')
            ->allowEmptyString('method_count_type');
        $validator->inList('tracking_method_type', ['InOut', 'NoInOut'], 'Giá trị không hợp lệ.')
            ->allowEmptyString('tracking_method_type');
        foreach (['min_work_day', 'annual_leave_on_year', 'annual_seniority_year', 'annual_advance_no'] as $field) {
            Rules::decimal($validator, $field, 10);
        }
        foreach (['is_overtime', 'is_annual_probation', 'annual_is_advance'] as $field) {
            Rules::boolean($validator, $field);
        }
        foreach ([
            'shift_monday_id',
            'shift_tuesday_id',
            'shift_wednesday_id',
            'shift_thursday_id',
            'shift_friday_id',
            'shift_saturday_id',
            'shift_sunday_id',
            'miss_in_out_leave_id',
            'pregnant_leave_id',
            'business_leave_id',
            'holiday_leave_id',
        ] as $field) {
            Rules::integer($validator, $field, 1, Rules::MAX_UNSIGNED_ID);
        }

        return $validator;
    }

    /** A daily formula requires both its configuration and its audit column. */
    public function dailyFormulaAvailable(): bool
    {
        return $this->getSchema()->hasColumn(AttendanceFormulaRegistry::DAILY)
            && $this->getConnection()->getSchemaCollection()->describe('attendance_items')
                ->hasColumn(AttendanceFormulaRegistry::RESULT);
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueActiveCode', 'Mã đã tồn tại trong danh mục.');
        Rules::references($rules, $this, array_fill_keys(self::SHIFT_FIELDS, 'shifts') + array_fill_keys(self::LEAVE_FIELDS, 'leave_types'));

        return $rules;
    }

    public function isReferenced(int $id): bool
    {
        return Rules::hasActiveReference($this->getConnection(), 'att_grades', ['att_grade_type_id'], $id);
    }
}
