<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class EmployeeTypesTable extends Table
{
    public const MAX_ID = 4294967295;

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_types');
        $this->setDisplayField('employee_type_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (['code', 'employee_type_name', 'bonus_rate', 'description'] as $field) {
            if (is_string($data[$field] ?? null)) {
                $value = preg_replace('/\A[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+\z/u', '', $data[$field]);
                $data[$field] = $value === '' ? null : ($value ?? $data[$field]);
            }
        }
    }

    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");

        $validator
            ->requirePresence('code', 'create', 'Vui lòng nhập mã.')
            ->notEmptyString('code', 'Vui lòng nhập mã.')
            ->add('code', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('code', 32, 'Tối đa 32 ký tự.');

        $validator
            ->requirePresence('employee_type_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('employee_type_name', 'Vui lòng nhập tên.')
            ->add('employee_type_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('employee_type_name', 50, 'Tối đa 50 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('bonus_rate')
            ->add('bonus_rate', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,12}(?:\.\d{1,6})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 12 chữ số nguyên và 6 chữ số thập phân.',
            ]);

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(function (EntityInterface $entity): bool {
            if (!$entity->isNew() && !$entity->isDirty('code')) {
                return true;
            }

            $id = $entity->get('id');

            return !$this->hasCodeCollision((string)$entity->get('code'), $id === null ? null : (int)$id);
        }, 'uniqueCode', [
            'errorField' => 'code',
            'message' => 'Mã đã tồn tại trong danh mục đang hoạt động.',
        ]);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeTypes.is_deleted' => 0, 'EmployeeTypes.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'EmployeeTypes.code LIKE' => $pattern,
                'EmployeeTypes.employee_type_name LIKE' => $pattern,
            ]]);
        }

        return $query->orderBy(['EmployeeTypes.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find('visible')
            ->useWriteRole()
            ->select(['EmployeeTypes.id'])
            ->where(['EmployeeTypes.code' => $code]);
        if ($id !== null) {
            $query->where(['EmployeeTypes.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'employees' => 'employee_type_id',
            'work_histories' => 'employee_type_id',
            'job_titles' => 'employee_type_id',
        ];
        foreach ($references as $table => $field) {
            $match = $connection->selectQuery()
                ->select(['id'])
                ->from($table)
                ->where([$field => $id])
                ->where(['OR' => ['is_deleted' => 0, 'is_deleted IS' => null]])
                ->limit(1)
                ->execute()
                ->fetch('assoc');
            if ($match !== false) {
                return true;
            }
        }

        return false;
    }
}
