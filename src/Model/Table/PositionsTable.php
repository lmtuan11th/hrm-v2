<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Service\OptionService;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class PositionsTable extends Table
{
    public const MAX_ID = 4294967295;

    private const OPTION_FIELDS = [
        'att_grade_type_id' => ['AttGradeTypes', 'att_grade_name'],
        'payroll_group_id' => ['PayrollGroups', 'payroll_group_name'],
        'salary_rank_id' => ['SalaryRanks', 'salary_rank_name'],
        'salary_rank_detail_id' => ['SalaryRankDetails', 'salary_rank_detail_name', 'salary_rank_id'],
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('positions');
        $this->setDisplayField('position_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('AttGradeTypes', [
            'className' => Table::class,
            'table' => 'att_grade_types',
            'foreignKey' => 'att_grade_type_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('PayrollGroups', [
            'className' => Table::class,
            'table' => 'payroll_groups',
            'foreignKey' => 'payroll_group_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('SalaryRanks', [
            'className' => Table::class,
            'table' => 'salary_ranks',
            'foreignKey' => 'salary_rank_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('SalaryRankDetails', [
            'className' => Table::class,
            'table' => 'salary_rank_details',
            'foreignKey' => 'salary_rank_detail_id',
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
            ->requirePresence('position_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('position_name', 'Vui lòng nhập tên.')
            ->add('position_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('position_name', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('position_name_en')
            ->add('position_name_en', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('position_name_en', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('position_name_ins')
            ->add('position_name_ins', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('position_name_ins', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('annual_leave_days')
            ->add('annual_leave_days', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,10}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 10 chữ số nguyên và 2 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('is_sign_nda')
            ->add('is_sign_nda', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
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

        $rules->add(function (EntityInterface $entity): bool {
            $detailId = $entity->get('salary_rank_detail_id');
            if ($detailId === null || (!$entity->isDirty('salary_rank_id') && !$entity->isDirty('salary_rank_detail_id'))) {
                return true;
            }

            $rankId = $entity->get('salary_rank_id');
            if ($rankId === null) {
                return false;
            }

            return $this->getAssociation('SalaryRankDetails')->getTarget()->find()
                ->useWriteRole()
                ->select(['SalaryRankDetails.id'])
                ->where(['SalaryRankDetails.id' => $detailId, 'SalaryRankDetails.salary_rank_id' => $rankId])
                ->where(['OR' => ['SalaryRankDetails.is_deleted' => 0, 'SalaryRankDetails.is_deleted IS' => null]])
                ->epilog('FOR UPDATE')
                ->first() !== null;
        }, 'matchingSalaryRank', [
            'errorField' => 'salary_rank_detail_id',
            'message' => 'Bậc lương phải thuộc ngạch lương đã chọn.',
        ]);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['Positions.is_deleted' => 0, 'Positions.is_deleted IS' => null]]);
    }

    public function findSearch(
        SelectQuery $query,
        string $keyword = '',
        ?int $attGradeTypeId = null,
    ): SelectQuery {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'Positions.code LIKE' => $pattern,
                'Positions.position_name LIKE' => $pattern,
            ]]);
        }

        if ($attGradeTypeId !== null) {
            $query->where(['Positions.att_grade_type_id' => $attGradeTypeId]);
        }

        return $query->orderBy(['Positions.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find('visible')
            ->useWriteRole()
            ->select(['Positions.id'])
            ->where(['Positions.code' => $code]);
        if ($id !== null) {
            $query->where(['Positions.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'employees' => 'position_id',
            'work_histories' => 'position_id',
            'job_titles' => 'position_id',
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
