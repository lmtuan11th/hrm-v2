<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class DisciplinesTable extends Table
{
    public const DATE_FIELDS = ['date_violation', 'date_review', 'date_issued', 'date_start', 'date_end'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('disciplines');
        $this->setPrimaryKey('id');
        $this->setDisplayField('discipline_no');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('DisciplineTypes', ['foreignKey' => 'discipline_type_id']);
        $this->belongsTo('FaultTypes', ['foreignKey' => 'fault_type_id']);
        $this->belongsTo('SignedEmployees', ['className' => 'Employees', 'foreignKey' => 'employee_signed_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['Disciplines.is_deleted' => 0]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = Disciplines.employee_id')
            ->leftJoin(['DisciplineTypes' => 'discipline_types'], 'DisciplineTypes.id = Disciplines.discipline_type_id')
            ->leftJoin(['FaultTypes' => 'fault_types'], 'FaultTypes.id = Disciplines.fault_type_id')
            ->leftJoin(['SignedEmployees' => 'employees'], 'SignedEmployees.id = Disciplines.employee_signed_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'type_name' => 'DisciplineTypes.discipline_type_name',
                'fault_type_name' => 'FaultTypes.fault_type_name',
                'signed_employee_code' => 'SignedEmployees.code',
                'signed_employee_name' => 'SignedEmployees.employee_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        foreach ([
            'code' => [32, true],
            'discipline_no' => [32, true],
            'discipline_level' => [32, false],
            'discipline_reason' => [200, false],
            'description_fault' => [1000, false],
            'description' => [100, false],
        ] as $field => [$length, $required]) {
            $validator->add($field, 'text', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
                ->maxLength($field, $length, 'Tối đa ' . $length . ' ký tự.');
            if ($required) {
                $validator->requirePresence($field, 'create')->notEmptyString($field);
            } else {
                $validator->allowEmptyString($field);
            }
        }
        foreach ([
            'employee_id' => true,
            'discipline_type_id' => true,
            'fault_type_id' => false,
            'employee_signed_id' => false,
        ] as $field => $required) {
            $validator->integer($field)
                ->greaterThanOrEqual($field, 1)
                ->lessThanOrEqual($field, 2147483647);
            if ($required) {
                $validator->requirePresence($field, 'create')->notEmptyString($field, 'Vui lòng chọn giá trị.');
            } else {
                $validator->allowEmptyString($field);
            }
        }
        foreach (self::DATE_FIELDS as $field) {
            $validator->add($field, 'recordDate', [
                'rule' => static function (mixed $value): bool {
                    if (!is_string($value) || str_contains($value, "\0")) {
                        return false;
                    }
                    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
    
                    return $date !== false && $date->format($format) === $value;
                },
                'message' => 'Ngày không hợp lệ.',
            ])->allowEmptyDateTime($field);
        }
        $validator->add('discipline_value', 'decimal18_2', [
            'rule' => static fn(mixed $value): bool => is_string($value)
                && preg_match('/\A0*[0-9]{1,16}(?:\.[0-9]{1,2})?\z/', $value) === 1,
            'message' => 'Giá trị phải không âm, tối đa 16 chữ số nguyên và 2 chữ số thập phân.',
        ])->allowEmptyString('discipline_value');

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['code']), 'uniqueCode', [
            'errorField' => 'code',
            'message' => 'Mã hồ sơ đã tồn tại, kể cả bản ghi đã xóa.',
        ]);
        $rules->add(static function (EntityInterface $record): bool {
            return $record->code !== null && trim((string)$record->code) !== '';
        }, 'requiredCode', ['errorField' => 'code', 'message' => 'Vui lòng nhập mã hồ sơ.']);
        $rules->add(static function (EntityInterface $record): bool {
            return $record->discipline_no !== null && trim((string)$record->discipline_no) !== '';
        }, 'requiredDecision', ['errorField' => 'discipline_no', 'message' => 'Vui lòng nhập số quyết định.']);
        $rules->add(static function (EntityInterface $record): bool {
            $start = $record->date_start;
            $end = $record->date_end;

            return $start === null || $end === null || $end->format('Y-m-d') >= $start->format('Y-m-d');
        }, 'validPeriod', ['errorField' => 'date_end', 'message' => 'Ngày kết thúc không được trước ngày bắt đầu.']);

        foreach ([
            'employee_id' => ['Employees', true],
            'discipline_type_id' => ['DisciplineTypes', true],
            'fault_type_id' => ['FaultTypes', false],
            'employee_signed_id' => ['SignedEmployees', false],
        ] as $field => [$alias, $required]) {
            $rules->add(function (EntityInterface $record) use ($field, $alias, $required): bool {
                $id = $record->get($field);
                if ($id === null) {
                    return !$required;
                }

                // Preserve the existing assignment when editing other fields of a historical record.
                if (!$record->isNew() && !$record->isDirty($field)) {
                    return true;
                }

                return $this->getAssociation($alias)->getTarget()->exists(['id' => $id, 'is_deleted' => 0]);
            }, 'active_' . $field, ['errorField' => $field, 'message' => 'Liên kết không tồn tại hoặc đã bị xóa.']);
        }

        return $rules;
    }
}
