<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\AttendanceConfigurationRules as Rules;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AttGradesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('att_grades');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('AttGradeTypes', ['foreignKey' => 'att_grade_type_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active('AttGrades'));
    }

    public function findWithNames(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = AttGrades.employee_id')
            ->leftJoin(['AttGradeTypes' => 'att_grade_types'], 'AttGradeTypes.id = AttGrades.att_grade_type_id')
            ->select([
                'employee_name' => 'Employees.employee_name',
                'employee_code' => 'Employees.code',
                'grade_name' => 'AttGradeTypes.att_grade_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        Rules::integer($validator, 'employee_id', 1, 2147483647, required: true);
        Rules::integer($validator, 'att_grade_type_id', 1, Rules::MAX_UNSIGNED_ID, required: true);
        Rules::dateTime($validator, 'date_effective', true);
        foreach (['code' => 32, 'description' => 100] as $field => $length) {
            Rules::text($validator, $field, $length);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        Rules::uniqueActive($rules, $this, ['code'], 'uniqueActiveCode', 'Mã đã tồn tại trong danh mục.');
        Rules::references($rules, $this, ['employee_id' => 'employees', 'att_grade_type_id' => 'att_grade_types']);
        Rules::uniqueActive(
            $rules,
            $this,
            ['employee_id', 'date_effective'],
            'uniqueEmployeeEffective',
            'Nhân viên đã có phân công tại cùng thời điểm hiệu lực.'
        );

        return $rules;
    }
}
