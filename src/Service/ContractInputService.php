<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Table\CurrenciesTable;
use Cake\Datasource\EntityInterface;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;
use DateTimeInterface;

/** Input rules shared by the contract and its salary-adjustment appendix. */
final class ContractInputService
{
    public const MONEY_FIELDS = [
        'basic_salary', 'insurance_salary', 'allowance_value1', 'allowance_value2', 'allowance_value3',
        'allowance_value4', 'allowance_value5', 'allowance_value6', 'allowance_value7', 'allowance_value8', 'allowance_value9',
    ];

    public const CURRENCY_FIELDS = CurrenciesTable::CONTRACT_FIELDS;

    public const SALARY_FIELDS = [
        'salary_rank_id' => true,
        'salary_rank_detail_id' => true,
        'personal_rate' => true,
        'basic_salary' => true,
        'insurance_salary' => true,
        'allowance_value1' => true,
        'allowance_value2' => true,
        'allowance_value3' => true,
        'allowance_value4' => true,
        'allowance_value5' => true,
        'allowance_value6' => true,
        'allowance_value7' => true,
        'allowance_value8' => true,
        'allowance_value9' => true,
    ];

    public function patch(
        Table $table,
        EntityInterface $record,
        array $input,
        array $allowed,
        array $dates,
        CurrenciesTable $currencies,
    ): void {
        $values = [];
        $errors = [];
        foreach (array_intersect_key($input, $allowed) as $field => $value) {
            if (isset(self::CURRENCY_FIELDS[$field])) {
                continue;
            }
            if ($value !== null && !is_scalar($value)) {
                $errors[$field] = 'Kiểu dữ liệu không hợp lệ.';
                continue;
            }
            if (is_string($value)) {
                $value = trim($value);
                if ($value === '') {
                    $value = null;
                }
            }
            if ($field === 'personal_rate' || in_array($field, self::MONEY_FIELDS, true)) {
                $value = is_int($value) ? (string)$value : $value;
            }
            $stored = $record->get($field);
            if (in_array($field, $dates, true) && is_string($value) && strlen($value) === 10 && $stored instanceof DateTimeInterface) {
                $value .= ' ' . $stored->format('H:i:s');
            }
            $values[$field] = $value;
        }
        $this->applyCurrencyFields(
            $record,
            array_intersect_key($input, $allowed, self::CURRENCY_FIELDS),
            $currencies,
            $values,
            $errors
        );
        $table->patchEntity($record, $values, ['fields' => array_keys($values), 'associated' => []]);
        foreach ($errors as $field => $message) {
            $record->setError($field, [$message]);
        }
    }

    private function applyCurrencyFields(
        EntityInterface $record,
        array $input,
        CurrenciesTable $table,
        array &$values,
        array &$errors,
    ): void
    {
        $changes = [];
        foreach ($input as $field => $value) {
            $original = $record->get($field);
            if ($value === null || $value === '') {
                $id = null;
            } elseif ((is_int($value) || (is_string($value) && ctype_digit($value)))
                && (int)$value >= 0 && (int)$value <= CurrenciesTable::MAX_ID
            ) {
                $id = (int)$value;
            } else {
                $errors[$field] = 'ID tiền tệ không hợp lệ.';
                continue;
            }
            if ($id !== ($original === null ? null : (int)$original)) {
                if ($id === 0) {
                    $errors[$field] = 'ID tiền tệ không hợp lệ.';
                } else {
                    $changes[$field] = $id;
                }
            }
        }
        if ($changes === []) {
            return;
        }
        if (!$table->isInstalled()) {
            foreach ($changes as $field => $id) {
                $errors[$field] = 'Danh mục tiền tệ chưa được cài đặt.';
            }

            return;
        }
        $ids = array_values(array_unique(array_filter($changes)));
        $active = [];
        if ($ids !== []) {
            $query = $table->find('visible')->select(['id'])
                ->where(['Currencies.id IN' => $ids])->orderBy(['Currencies.id' => 'ASC']);
            $active = $table->lockSelection($query)->all()->extract('id')->toList();
        }
        foreach ($changes as $field => $id) {
            if ($id === null || in_array($id, $active, true)) {
                $values[$field] = $id;
            } else {
                $errors[$field] = 'Tiền tệ không tồn tại hoặc đã bị xóa.';
            }
        }
    }

    public static function validation(Validator $validator, array $textFields, array $required, array $dates, array $ids): Validator
    {
        $textFields += array_fill_keys(self::MONEY_FIELDS, 100);
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        foreach ($textFields as $field => $length) {
            $validator->add($field, 'text', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
                ->maxLength($field, $length, 'Tối đa ' . $length . ' ký tự.');
            if (!in_array($field, $required, true)) {
                $validator->allowEmptyString($field);
            }
        }
        foreach ($ids as $field) {
            $max = in_array($field, ['employee_id', 'employee_signed_id'], true) ? 2147483647 : 4294967295;
            $validator->integer($field)->greaterThanOrEqual($field, 1)->lessThanOrEqual($field, $max);
            if (!in_array($field, $required, true)) {
                $validator->allowEmptyString($field);
            }
        }
        foreach ($dates as $field) {
            $validator->add($field, 'contractDate', [
                'rule' => static function (mixed $value): bool {
                    if (!is_string($value) || str_contains($value, "\0") || substr($value, 0, 4) < '1000') {
                        return false;
                    }
                    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                    return $date !== false && $date->format($format) === $value;
                },
                'message' => 'Ngày không hợp lệ.',
            ]);
            if (!in_array($field, $required, true)) {
                $validator->allowEmptyDateTime($field);
            }
        }
        foreach ($required as $field) {
            $validator->requirePresence($field, 'create', 'Vui lòng điền trường này.');
            if (in_array($field, $dates, true)) {
                $validator->notEmptyDateTime($field, 'Vui lòng chọn ngày.');
            } else {
                $validator->notEmptyString($field, 'Vui lòng điền trường này.');
            }
        }
        $validator->add('personal_rate', 'decimal12_4', [
            'rule' => static fn(mixed $value): bool => is_string($value)
                && preg_match('/\A-?0*[0-9]{1,8}(?:\.[0-9]{1,4})?\z/', $value) === 1,
            'message' => 'Hệ số có tối đa 8 chữ số nguyên và 4 chữ số thập phân.',
        ])->allowEmptyString('personal_rate');

        return $validator;
    }

    public static function linkRules(RulesChecker $rules, Table $table, array $required, array $references): RulesChecker
    {
        foreach ($required as $field) {
            $rules->add(static fn(EntityInterface $record): bool => $record->get($field) !== null && $record->get($field) !== '',
                'required_' . $field, ['errorField' => $field, 'message' => 'Vui lòng điền trường này.']);
        }
        foreach ($references as $field => $alias) {
            $rules->add(static function (EntityInterface $record) use ($table, $field, $alias): bool {
                $id = $record->get($field);
                if ($id === null || (!$record->isNew() && !$record->isDirty($field))) {
                    return true;
                }

                $target = $table->getAssociation($alias)->getTarget();
                $conditions = ['id' => $id, 'is_deleted' => 0];
                if (in_array($field, ['salary_rank_id', 'salary_rank_detail_id'], true)) {
                    $query = $target->find()->select([$target->aliasField('id')])->where($conditions);

                    return AttendanceConfigurationRules::locked($query, $target->getConnection())->first() !== null;
                }

                return $target->exists($conditions);
            }, 'active_' . $field, ['errorField' => $field, 'message' => 'Liên kết không tồn tại hoặc đã bị xóa.']);
        }
        $rules->add(static function (EntityInterface $record) use ($table): bool {
            if ($record->salary_rank_detail_id === null || (!$record->isNew() &&
                !$record->isDirty('salary_rank_id') && !$record->isDirty('salary_rank_detail_id'))
            ) {
                return true;
            }

            if ($record->salary_rank_id === null) {
                return false;
            }
            $target = $table->getAssociation('SalaryRankDetails')->getTarget();
            $query = $target->find()->select([$target->aliasField('id')])->where([
                'id' => $record->salary_rank_detail_id,
                'salary_rank_id' => $record->salary_rank_id,
                'is_deleted' => 0,
            ]);

            return AttendanceConfigurationRules::locked($query, $target->getConnection())->first() !== null;
        }, 'salaryRankParent', ['errorField' => 'salary_rank_detail_id', 'message' => 'Bậc lương không thuộc ngạch đã chọn.']);

        $rules->add(static function (EntityInterface $record) use ($table): bool {
            if ($record->work_history_id === null || (!$record->isNew() &&
                !$record->isDirty('work_history_id') && !$record->isDirty('employee_id'))
            ) {
                return true;
            }

            return $table->getAssociation('WorkHistories')->getTarget()->exists([
                'id' => $record->work_history_id,
                'employee_id' => $record->employee_id,
                'is_deleted' => 0,
            ]);
        }, 'employeeHistory', ['errorField' => 'work_history_id', 'message' => 'Quá trình công tác không thuộc nhân viên đã chọn.']);

        return $rules;
    }
}
