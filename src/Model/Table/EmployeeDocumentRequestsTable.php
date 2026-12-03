<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeeDocumentRequestsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_document_requests');
        $this->setPrimaryKey('id');
        $this->setDisplayField('code');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('DocumentRequests', ['foreignKey' => 'document_request_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeDocumentRequests.is_deleted' => 0, 'EmployeeDocumentRequests.is_deleted IS' => null]]);
    }

    public function findWithLabels(SelectQuery $query): SelectQuery
    {
        return $query
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = EmployeeDocumentRequests.employee_id')
            ->leftJoin(['DocumentType' => 'document_requests'], 'DocumentType.id = EmployeeDocumentRequests.document_request_id')
            ->select([
                'employee_code' => 'Employees.code',
                'employee_name' => 'Employees.employee_name',
                'paper_type_name' => 'DocumentType.paper_type_name',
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
        $validator->integer('document_request_id')
            ->greaterThanOrEqual('document_request_id', 1)
            ->lessThanOrEqual('document_request_id', 4294967295)
            ->requirePresence('document_request_id', 'create', 'Vui lòng chọn loại giấy tờ.')
            ->notEmptyString('document_request_id', 'Vui lòng chọn loại giấy tờ.');
        $validator->boolean('is_submit', 'Tình trạng nộp chỉ nhận 0 hoặc 1.')
            ->allowEmptyString('is_submit');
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
            'document_request_id' => ['DocumentRequests', true, 'Loại giấy tờ'],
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
