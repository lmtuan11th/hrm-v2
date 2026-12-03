<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\OrgStructureHierarchyService;
use ArrayObject;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class OrgStructuresTable extends Table
{
    public const MAX_ID = 4294967295;

    private const TEXT_FIELDS = [
        'code' => 32,
        'org_structure_name' => 100,
        'org_structure_name_en' => 100,
        'org_structure_level' => 32,
        'address' => 100,
        'description' => 100,
    ];

    private const REFERENCES = [
        'manager_id' => 'employees',
        'senior_manager_id' => 'employees',
        'region_id' => 'regions',
        'province_id' => 'provinces',
        'district_id' => 'districts',
        'ward_id' => 'wards',
        'company_id' => 'companies',
        'location_id' => 'locations',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('org_structures');
        $this->setPrimaryKey('id');
        $this->setDisplayField('org_structure_name');
        $this->addBehavior('Timestamp');
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach ($data as $field => $value) {
            if (is_string($value)) {
                $clean = preg_replace('/\A[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+\z/u', '', $value);
                $data[$field] = $clean === '' ? null : ($clean ?? $value);
            }
        }
        if (in_array($data['parent_id'] ?? null, [0, '0'], true)) {
            $data['parent_id'] = null;
        }
    }

    public function validationDefault(Validator $validator): Validator
    {
        $isText = static fn(mixed $value): bool => is_string($value)
            && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0");
        foreach (self::TEXT_FIELDS as $field => $length) {
            if (in_array($field, ['code', 'org_structure_name'], true)) {
                $validator->requirePresence($field, 'create', 'Vui lòng nhập trường này.')
                    ->notEmptyString($field, 'Vui lòng nhập trường này.');
            } else {
                $validator->allowEmptyString($field);
            }
            $validator->add($field, 'text', ['rule' => $isText, 'message' => 'Văn bản không hợp lệ.'])
                ->maxLength($field, $length, "Tối đa $length ký tự.");
        }

        foreach (['parent_id', ...array_keys(self::REFERENCES)] as $field) {
            $validator->allowEmptyString($field)->add($field, 'referenceId', [
                'rule' => static fn(mixed $value): bool => self::integerInRange($value, 1, self::MAX_ID),
                'message' => 'ID danh mục liên kết không hợp lệ.',
            ]);
        }

        $validator->allowEmptyString('order_number')->add('order_number', 'integerRange', [
            'rule' => static fn(mixed $value): bool => self::integerInRange($value, -2147483648, 2147483647),
            'message' => 'Thứ tự phải là số nguyên trong phạm vi hợp lệ.',
        ]);
        $validator->allowEmptyString('headcount_plan')->add('headcount_plan', 'decimalRange', [
            'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                && preg_match('/\A-?0*\d{1,10}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
            'message' => 'Biên chế dự kiến có tối đa 10 chữ số nguyên và 2 chữ số thập phân.',
        ]);

        foreach (['date_start', 'date_end'] as $field) {
            $validator->allowEmptyString($field)->add($field, 'timestamp', [
                'rule' => static function (mixed $value): bool {
                    if (!is_string($value) || preg_match('/\A[1-9]\d{3}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/D', $value) !== 1) {
                        return false;
                    }
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);

                    return $date !== false && $date->format('Y-m-d H:i:s') === $value;
                },
                'message' => 'Nhập ngày giờ theo định dạng YYYY-MM-DD HH:mm:ss.',
            ]);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(function (EntityInterface $row): bool {
            if (!$row->isNew() && !$row->isDirty('code')) {
                return true;
            }
            $query = $this->find('visible')->useWriteRole()->where(['OrgStructures.code' => $row->get('code')]);
            if (!$row->isNew()) {
                $query->where(['OrgStructures.id !=' => $row->get('id')]);
            }

            return $query->select(['id'])->first() === null;
        }, 'uniqueCode', ['errorField' => 'code', 'message' => 'Mã đã tồn tại trong cây đang hoạt động.']);

        $rules->add(function (EntityInterface $row): bool {
            $parent = $row->get('parent_id');
            if (!$row->isDirty('parent_id') || $parent === null) {
                return true;
            }

            return (new OrgStructureHierarchyService($this))->canAssignParent(
                (int)$parent,
                $row->isNew() ? null : (int)$row->get('id'),
            );
        }, 'validParent', [
            'errorField' => 'parent_id',
            'message' => 'Đơn vị cha không còn hiệu lực hoặc tạo vòng lặp.',
        ]);

        foreach (self::REFERENCES as $field => $source) {
            $rules->add(
                fn(EntityInterface $row): bool => !$row->isDirty($field) || $row->get($field) === null
                    || $this->activeReference($source, ['id' => $row->get($field)]),
                'activeReference_' . $field,
                ['errorField' => $field, 'message' => 'Danh mục liên kết không tồn tại hoặc đã xóa.'],
            );
        }
        foreach (['district_id' => 'province_id', 'ward_id' => 'district_id'] as $child => $parent) {
            $rules->add(function (EntityInterface $row) use ($child, $parent): bool {
                if ($row->get($child) === null || (!$row->isDirty($child) && !$row->isDirty($parent))) {
                    return true;
                }

                return (int)$row->get($parent) > 0 && $this->activeReference(
                    self::REFERENCES[$child],
                    ['id' => $row->get($child), $parent => $row->get($parent)],
                );
            }, 'validAddress_' . $child, [
                'errorField' => $child,
                'message' => 'Địa chỉ phải thuộc cấp trên đã chọn.',
            ]);
        }

        $rules->add(
            static function (EntityInterface $row): bool {
                $start = $row->get('date_start');
                $end = $row->get('date_end');

                return (!$row->isDirty('date_start') && !$row->isDirty('date_end'))
                    || $start === null || $end === null || $start <= $end;
            },
            'dateRange',
            ['errorField' => 'date_end', 'message' => 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.'],
        );

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['OrgStructures.is_deleted' => 0, 'OrgStructures.is_deleted IS' => null]]);
    }

    /**
     * Serialize V2 tree writes before reading or validating the graph. InnoDB
     * acquires locks in PK order, including the insertion range at REPEATABLE READ.
     */
    public function lockForWrite(): void
    {
        if ($this->getConnection()->getWriteDriver() instanceof Mysql) {
            $this->find()->useWriteRole()->select(['id'])->orderByAsc('id')->epilog('FOR UPDATE')->all()->toList();
        }
    }

    public function isReferenced(int $id): bool
    {
        foreach ([
            'org_structures' => 'parent_id',
            'employees' => 'org_structure_id',
            'work_histories' => 'org_structure_id',
            'org_rosters' => 'org_structure_id',
        ] as $source => $field) {
            if ($this->activeReference($source, [$field => $id])) {
                return true;
            }
        }

        return false;
    }

    private function activeReference(string $source, array $conditions): bool
    {
        $connection = $this->getConnection();
        $query = $connection->selectQuery()->select(['id'])->from($source)
            ->where($conditions)
            ->where(['OR' => ['is_deleted' => 0, 'is_deleted IS' => null]])
            ->limit(1);

        if ($connection->inTransaction() && $connection->getWriteDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }

        return $query->execute()->fetch('assoc') !== false;
    }

    private static function integerInRange(mixed $value, int $min, int $max): bool
    {
        return (is_int($value) || is_string($value)) && filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]) !== false;
    }
}
