<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class EmployeeBankAccountsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_bank_accounts');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('BankOne', ['className' => 'Banks', 'foreignKey' => 'bank_id_1']);
        $this->belongsTo('BankTwo', ['className' => 'Banks', 'foreignKey' => 'bank_id_2']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeBankAccounts.is_deleted' => 0, 'EmployeeBankAccounts.is_deleted IS' => null]]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = EmployeeBankAccounts.employee_id')
            ->leftJoin(['BankOne' => 'banks'], 'BankOne.id = EmployeeBankAccounts.bank_id_1')
            ->leftJoin(['BankTwo' => 'banks'], 'BankTwo.id = EmployeeBankAccounts.bank_id_2')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'bank_name_1' => 'BankOne.bank_name',
                'bank_name_2' => 'BankTwo.bank_name',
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
        $validator->boolean('is_transfer', 'Chuyển khoản chỉ nhận 0 hoặc 1.')
            ->allowEmptyString('is_transfer');
        $validator->boolean('is_cash', 'Tiền mặt chỉ nhận 0 hoặc 1.')
            ->allowEmptyString('is_cash');
        $validator->integer('bank_id_1')
            ->greaterThanOrEqual('bank_id_1', 1)
            ->lessThanOrEqual('bank_id_1', 4294967295)
            ->allowEmptyString('bank_id_1');
        $validator->add('bank_branch_1', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chi nhánh phải là chuỗi.',
        ])
            ->maxLength('bank_branch_1', 100, 'Chi nhánh không quá 100 ký tự.')
            ->allowEmptyString('bank_branch_1');
        $validator->add('account_name', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chủ tài khoản phải là chuỗi.',
        ])
            ->maxLength('account_name', 100, 'Chủ tài khoản không quá 100 ký tự.')
            ->allowEmptyString('account_name');
        $validator->add('account_no', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Số tài khoản phải là chuỗi.',
        ])
            ->maxLength('account_no', 100, 'Số tài khoản không quá 100 ký tự.')
            ->allowEmptyString('account_no');
        $validator->add('iban', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'IBAN phải là chuỗi.',
        ])
            ->maxLength('iban', 100, 'IBAN không quá 100 ký tự.')
            ->allowEmptyString('iban');
        $validator->add('swift_code', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'SWIFT phải là chuỗi.',
        ])
            ->maxLength('swift_code', 100, 'SWIFT không quá 100 ký tự.')
            ->allowEmptyString('swift_code');
        $validator->add('sort_code', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Sort code phải là chuỗi.',
        ])
            ->maxLength('sort_code', 100, 'Sort code không quá 100 ký tự.')
            ->allowEmptyString('sort_code');
        $validator->add('date_expiry_1', 'dateTime', [
            'rule' => static function (mixed $value): bool {
                if (!is_string($value) || str_contains($value, "\0")) {
                    return false;
                }
                $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                return $date !== false && $date->format($format) === $value;
            },
            'message' => 'Ngày hết hạn không hợp lệ.',
        ])->allowEmptyDateTime('date_expiry_1');
        $validator->integer('bank_id_2')
            ->greaterThanOrEqual('bank_id_2', 1)
            ->lessThanOrEqual('bank_id_2', 4294967295)
            ->allowEmptyString('bank_id_2');
        $validator->add('bank_branch_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chi nhánh phải là chuỗi.',
        ])
            ->maxLength('bank_branch_2', 100, 'Chi nhánh không quá 100 ký tự.')
            ->allowEmptyString('bank_branch_2');
        $validator->add('account_name_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Chủ tài khoản phải là chuỗi.',
        ])
            ->maxLength('account_name_2', 100, 'Chủ tài khoản không quá 100 ký tự.')
            ->allowEmptyString('account_name_2');
        $validator->add('account_no_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Số tài khoản phải là chuỗi.',
        ])
            ->maxLength('account_no_2', 100, 'Số tài khoản không quá 100 ký tự.')
            ->allowEmptyString('account_no_2');
        $validator->add('iban_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'IBAN phải là chuỗi.',
        ])
            ->maxLength('iban_2', 100, 'IBAN không quá 100 ký tự.')
            ->allowEmptyString('iban_2');
        $validator->add('swift_code_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'SWIFT phải là chuỗi.',
        ])
            ->maxLength('swift_code_2', 100, 'SWIFT không quá 100 ký tự.')
            ->allowEmptyString('swift_code_2');
        $validator->add('sort_code_2', 'text', [
            'rule' => static fn(mixed $value): bool => is_string($value),
            'message' => 'Sort code phải là chuỗi.',
        ])
            ->maxLength('sort_code_2', 100, 'Sort code không quá 100 ký tự.')
            ->allowEmptyString('sort_code_2');
        $validator->add('date_expiry_2', 'dateTime', [
            'rule' => static function (mixed $value): bool {
                if (!is_string($value) || str_contains($value, "\0")) {
                    return false;
                }
                $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                return $date !== false && $date->format($format) === $value;
            },
            'message' => 'Ngày hết hạn không hợp lệ.',
        ])->allowEmptyDateTime('date_expiry_2');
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
            'bank_id_1' => ['BankOne', false, 'Ngân hàng 1'],
            'bank_id_2' => ['BankTwo', false, 'Ngân hàng 2'],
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
