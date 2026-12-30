<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Enum\AppContractType;
use ArrayObject;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AppContractTypesTable extends Table
{
    public const MAX_ID = 4294967295;
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('app_contract_types');
        $this->setDisplayField('app_contract_type_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('AppendixContracts', [
            'className' => Table::class,
            'table' => 'appendix_contracts',
            'foreignKey' => 'appendix_contract_type_id',
        ]);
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
            ->requirePresence('app_contract_type_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('app_contract_type_name', 'Vui lòng nhập tên.')
            ->add('app_contract_type_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('app_contract_type_name', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('app_contract_type')
            ->add('app_contract_type', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->inList('app_contract_type', AppContractType::values(), 'Phân loại phụ lục hợp đồng không hợp lệ.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        return $validator;
    }

    public function hasClassification(): bool
    {
        return $this->getSchema()->hasColumn('app_contract_type');
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['AppContractTypes.is_deleted' => 0, 'AppContractTypes.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'AppContractTypes.code LIKE' => $pattern,
                'AppContractTypes.app_contract_type_name LIKE' => $pattern,
            ]]);
        }

        return $query->orderBy(['AppContractTypes.id' => 'DESC']);
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'appendix_contracts' => 'appendix_contract_type_id',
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
    }}
