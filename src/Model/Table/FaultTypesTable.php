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

class FaultTypesTable extends Table
{
    public const MAX_ID = 2147483647;


    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('fault_types');
        $this->setDisplayField('fault_type_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (array_keys($data->getArrayCopy()) as $field) {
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
            ->requirePresence('fault_type_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('fault_type_name', 'Vui lòng nhập tên.')
            ->add('fault_type_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('fault_type_name', 150, 'Tối đa 150 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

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
            'message' => 'Mã đã tồn tại, kể cả bản ghi đã xóa.',
        ]);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['FaultTypes.is_deleted' => 0]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'FaultTypes.code LIKE' => $pattern,
                'FaultTypes.fault_type_name LIKE' => $pattern,
            ]]);
        }

        return $query->orderBy(['FaultTypes.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find()
            ->useWriteRole()
            ->select(['FaultTypes.id'])
            ->where(['FaultTypes.code' => $code]);
        if ($id !== null) {
            $query->where(['FaultTypes.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'disciplines' => 'fault_type_id',
        ];
        foreach ($references as $table => $field) {
            $match = $connection->selectQuery()
                ->select(['id'])
                ->from($table)
                ->where([$field => $id])
                ->where(['is_deleted' => 0])
                ->limit(1)
                ->execute()
                ->fetch('assoc');
            if ($match !== false) {
                return true;
            }
        }

        return false;
    }}
