<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeeQualificationsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_qualifications');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('Graduations', ['foreignKey' => 'graduation_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeQualifications.is_deleted' => 0, 'EmployeeQualifications.is_deleted IS' => null]]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = EmployeeQualifications.employee_id')
            ->leftJoin(['Graduation' => 'graduations'], 'Graduation.id = EmployeeQualifications.graduation_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'graduation_name' => 'Graduation.graduation_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator->add('code', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Mã hồ sơ phải là chuỗi.',
        ])
            ->maxLength('code', 32, 'Mã hồ sơ không quá 32 ký tự.')
            ->allowEmptyString('code');
        $validator->integer('employee_id')
            ->greaterThanOrEqual('employee_id', 1)
            ->lessThanOrEqual('employee_id', 2147483647)
            ->requirePresence('employee_id', 'create', 'Vui lòng chọn nhân viên.')
            ->notEmptyString('employee_id', 'Vui lòng chọn nhân viên.');
        $validator->integer('graduation_id')
            ->greaterThanOrEqual('graduation_id', 1)
            ->lessThanOrEqual('graduation_id', 4294967295)
            ->allowEmptyString('graduation_id');
        $validator->add('subject', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chuyên ngành phải là chuỗi.',
        ])
            ->maxLength('subject', 100, 'Chuyên ngành không quá 100 ký tự.')
            ->allowEmptyString('subject');
        $validator->add('academy', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Cơ sở đào tạo phải là chuỗi.',
        ])
            ->maxLength('academy', 100, 'Cơ sở đào tạo không quá 100 ký tự.')
            ->allowEmptyString('academy');
        $validator->add('grade', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Xếp loại phải là chuỗi.',
        ])
            ->maxLength('grade', 50, 'Xếp loại không quá 50 ký tự.')
            ->allowEmptyString('grade');
        $validator->integer('year')
            ->greaterThanOrEqual('year', 1)
            ->lessThanOrEqual('year', 2147483647)
            ->allowEmptyString('year');
        $validator->add('description', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Ghi chú phải là chuỗi.',
        ])
            ->maxLength('description', 100, 'Ghi chú không quá 100 ký tự.')
            ->allowEmptyString('description');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        // V1 checks the effective links on every save. 0 and NULL are both active.
        foreach ([
            'employee_id' => ['Employees', true, 'Nhân viên'],
            'graduation_id' => ['Graduations', false, 'Trình độ tốt nghiệp'],
        ] as $field => [$association, $required, $label]) {
            $rules->add(function (EntityInterface $record) use ($field, $association, $required): bool {
                $id = $record->get($field);
                if ($id === null) {
                    return !$required;
                }

                $target = $this->getAssociation($association)->getTarget();

                return $target->exists([
                    'id' => $id,
                    'OR' => ['is_deleted' => 0, 'is_deleted IS' => null],
                ]);
            }, 'active_' . $field, ['errorField' => $field, 'message' => $label . ' không tồn tại hoặc đã bị xóa.']);
        }

        return $rules;
    }
}
