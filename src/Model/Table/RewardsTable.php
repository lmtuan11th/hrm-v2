<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class RewardsTable extends Table
{
    public const DATE_FIELDS = ['date_issued', 'date_effective', 'date_expiry'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('rewards');
        $this->setPrimaryKey('id');
        $this->setDisplayField('reward_no');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('RewardTypes', ['foreignKey' => 'reward_type_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['Rewards.is_deleted' => 0]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = Rewards.employee_id')
            ->leftJoin(['RewardTypes' => 'reward_types'], 'RewardTypes.id = Rewards.reward_type_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'type_name' => 'RewardTypes.reward_type_name',
            ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        foreach ([
            'code' => [32, true],
            'reward_no' => [32, true],
            'department_submit' => [100, false],
            'reward_reason' => [200, false],
            'reward_material' => [100, false],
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
            'reward_type_id' => true,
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
        $validator->add('reward_value', 'decimal18_2', [
            'rule' => static fn(mixed $value): bool => is_string($value)
                && preg_match('/\A0*[0-9]{1,16}(?:\.[0-9]{1,2})?\z/', $value) === 1,
            'message' => 'Giá trị phải không âm, tối đa 16 chữ số nguyên và 2 chữ số thập phân.',
        ])->allowEmptyString('reward_value');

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
            return $record->reward_no !== null && trim((string)$record->reward_no) !== '';
        }, 'requiredDecision', ['errorField' => 'reward_no', 'message' => 'Vui lòng nhập số quyết định.']);
        $rules->add(static function (EntityInterface $record): bool {
            $start = $record->date_effective;
            $end = $record->date_expiry;

            return $start === null || $end === null || $end->format('Y-m-d') >= $start->format('Y-m-d');
        }, 'validPeriod', ['errorField' => 'date_expiry', 'message' => 'Ngày hết hiệu lực không được trước ngày hiệu lực.']);

        foreach ([
            'employee_id' => ['Employees', true],
            'reward_type_id' => ['RewardTypes', true],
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
