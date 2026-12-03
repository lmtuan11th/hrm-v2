<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class EmployeeCertificatesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_certificates');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeCertificates.is_deleted' => 0, 'EmployeeCertificates.is_deleted IS' => null]]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = EmployeeCertificates.employee_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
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
        $validator->add('speciality', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chuyên môn / Chuyên khoa phải là chuỗi.',
        ])
            ->maxLength('speciality', 100, 'Chuyên môn / Chuyên khoa không quá 100 ký tự.')
            ->allowEmptyString('speciality');
        $validator->add('place_issue', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Nơi cấp phải là chuỗi.',
        ])
            ->maxLength('place_issue', 500, 'Nơi cấp không quá 500 ký tự.')
            ->allowEmptyString('place_issue');
        $validator->add('date_issue', 'dateTime', [
            'rule' => static function (mixed $value): bool {
                if (!is_string($value) || str_contains($value, "\0")) {
                    return false;
                }
                $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                return $date !== false && $date->format($format) === $value;
            },
            'message' => 'Ngày cấp không hợp lệ.',
        ])->allowEmptyDateTime('date_issue');
        $validator->add('date_expired', 'dateTime', [
            'rule' => static function (mixed $value): bool {
                if (!is_string($value) || str_contains($value, "\0")) {
                    return false;
                }
                $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                return $date !== false && $date->format($format) === $value;
            },
            'message' => 'Ngày hết hạn không hợp lệ.',
        ])->allowEmptyDateTime('date_expired');
        $validator->boolean('is_practicing', 'Chứng chỉ hành nghề chỉ nhận 0 hoặc 1.')
            ->allowEmptyString('is_practicing');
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

        $rules->add(static function (EntityInterface $record): bool {
            return $record->date_issue === null || $record->date_expired === null
                || $record->date_expired >= $record->date_issue;
        }, 'expiryAfterIssue', ['errorField' => 'date_expired', 'message' => 'Ngày hết hạn không được trước ngày cấp.']);

        return $rules;
    }
}
