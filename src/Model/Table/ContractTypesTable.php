<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\ContractPrintService;
use App\Service\OptionService;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class ContractTypesTable extends Table
{
    public const MAX_ID = 4294967295;

    private const OPTION_FIELDS = [
        'next_contract_id' => ['NextContractTypes', 'contract_type_name'],
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('contract_types');
        $this->setDisplayField('contract_type_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->hasMany('Contracts', [
            'className' => Table::class,
            'table' => 'contracts',
            'foreignKey' => 'contract_type_id',
        ]);
        $this->belongsTo('NextContractTypes', [
            'className' => 'ContractTypes',
            'foreignKey' => 'next_contract_id',
            'joinType' => 'LEFT',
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
            ->requirePresence('contract_type_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('contract_type_name', 'Vui lòng nhập tên.')
            ->add('contract_type_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('contract_type_name', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('contract_type')
            ->add('contract_type', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('contract_type', 32, 'Tối đa 32 ký tự.');

        $validator
            ->allowEmptyString('duration_month')
            ->add('duration_month', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,8}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 8 chữ số nguyên và 2 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('is_social_ins')
            ->add('is_social_ins', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
            ]);

        $validator
            ->allowEmptyString('is_health_ins')
            ->add('is_health_ins', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
            ]);

        $validator
            ->allowEmptyString('is_un_employ_ins')
            ->add('is_un_employ_ins', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
            ]);

        $validator
            ->allowEmptyString('day_expire_warning')
            ->add('day_expire_warning', 'integerRange', [
                'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => -2147483648, 'max_range' => 2147483647],
                    ]) !== false,
                'message' => 'Nhập số nguyên trong phạm vi hợp lệ.',
            ]);

        $validator->allowEmptyString('print_template_key')
            ->add('print_template_key', 'template', [
                'rule' => static fn(mixed $value): bool => is_string($value)
                    && isset(ContractPrintService::TEMPLATES[$value]),
                'message' => 'Mẫu in hợp đồng không hợp lệ.',
            ]);

        foreach (array_keys(self::OPTION_FIELDS) as $field) {
            $validator
                ->allowEmptyString($field)
                ->add($field, 'unsignedId', [
                    'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                        && filter_var($value, FILTER_VALIDATE_INT, [
                            'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
                        ]) !== false,
                    'message' => 'Vui lòng chọn danh mục liên kết hợp lệ.',
                ]);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        foreach (self::OPTION_FIELDS as $field => [$association]) {
            $rules->add(function (EntityInterface $entity) use ($field, $association): bool {
                $id = $entity->get($field);
                if (!$entity->isDirty($field) || $id === null) {
                    return true;
                }

                $target = $this->getAssociation($association)->getTarget();
                $alias = $target->getAlias();

                return $target->find()
                    ->useWriteRole()
                    ->select([$alias . '.id'])
                    ->where([$alias . '.id' => $id])
                    ->where(['OR' => [$alias . '.is_deleted' => 0, $alias . '.is_deleted IS' => null]])
                    ->epilog('FOR UPDATE')
                    ->first() !== null;
            }, 'activeReference_' . $field, [
                'errorField' => $field,
                'message' => 'Danh mục liên kết không tồn tại hoặc đã bị xóa.',
            ]);
        }

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['ContractTypes.is_deleted' => 0, 'ContractTypes.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'ContractTypes.code LIKE' => $pattern,
                'ContractTypes.contract_type_name LIKE' => $pattern,
            ]]);
        }

        return $query->orderBy(['ContractTypes.id' => 'DESC']);
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'contracts' => 'contract_type_id',
            'contract_types' => 'next_contract_id',
        ];
        foreach ($references as $table => $field) {
            $query = $connection->selectQuery()
                ->select(['id'])
                ->from($table)
                ->where([$field => $id])
                ->where(['OR' => ['is_deleted' => 0, 'is_deleted IS' => null]])
                ->limit(1);
            if ($table === 'contract_types') {
                $query->where(['id !=' => $id]);
            }
            if ($query->execute()->fetch('assoc') !== false) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, list<array{id: int, name: ?string, code: ?string, parent_id: ?int}>> */
    public function formOptions(): array
    {
        $options = [];
        foreach (self::OPTION_FIELDS as $field => $config) {
            [$association, $labelField] = $config;
            $target = $this->getAssociation($association)->getTarget();
            $options[$field] = OptionService::getList($target, $labelField, $config[2] ?? null);
        }

        return $options;
    }
}
