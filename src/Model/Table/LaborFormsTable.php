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

class LaborFormsTable extends Table
{
    public const MAX_ID = 4294967295;

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('labor_forms');
        $this->setDisplayField('labor_form_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('JobTitles', [
            'className' => Table::class,
            'table' => 'job_titles',
            'foreignKey' => 'job_title_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (['code', 'labor_form_name', 'job_title_id', 'bonus_rate', 'description'] as $field) {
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
            ->requirePresence('labor_form_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('labor_form_name', 'Vui lòng nhập tên.')
            ->add('labor_form_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('labor_form_name', 50, 'Tối đa 50 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('job_title_id')
            ->add('job_title_id', 'unsignedId', [
                'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
                    ]) !== false,
                'message' => 'Vui lòng chọn danh mục liên kết hợp lệ.',
            ]);

        $validator
            ->allowEmptyString('bonus_rate')
            ->add('bonus_rate', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,8}(?:\.\d{1,4})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 8 chữ số nguyên và 4 chữ số thập phân.',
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

        $rules->add(function (EntityInterface $entity): bool {
            $id = $entity->get('job_title_id');
            if (!$entity->isDirty('job_title_id') || $id === null) {
                return true;
            }

            return $this->getAssociation('JobTitles')->getTarget()->find()
                ->useWriteRole()
                ->select(['JobTitles.id'])
                ->where(['JobTitles.id' => $id])
                ->where(['OR' => ['JobTitles.is_deleted' => 0, 'JobTitles.is_deleted IS' => null]])
                ->epilog('FOR UPDATE')
                ->first() !== null;
        }, 'activeReference', [
            'errorField' => 'job_title_id',
            'message' => 'Danh mục liên kết không tồn tại hoặc đã bị xóa.',
        ]);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['LaborForms.is_deleted' => 0, 'LaborForms.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = '', ?int $parentId = null): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'LaborForms.code LIKE' => $pattern,
                'LaborForms.labor_form_name LIKE' => $pattern,
            ]]);
        }
        if ($parentId !== null) {
            $query->where(['LaborForms.job_title_id' => $parentId]);
        }

        return $query->orderBy(['LaborForms.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find('visible')
            ->useWriteRole()
            ->select(['LaborForms.id'])
            ->where(['LaborForms.code' => $code]);
        if ($id !== null) {
            $query->where(['LaborForms.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'employees' => 'labor_form_id',
            'work_histories' => 'labor_form_id',
            'job_titles' => 'labor_form_id',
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

    /** @return list<array{id: int, name: ?string}> */
    public function jobTitleOptions(): array
    {
        return $this->getAssociation('JobTitles')->getTarget()->find()
            ->select(['id' => 'JobTitles.id', 'name' => 'JobTitles.job_title_name'])
            ->where(['OR' => ['JobTitles.is_deleted' => 0, 'JobTitles.is_deleted IS' => null]])
            ->orderBy(['JobTitles.job_title_name' => 'ASC', 'JobTitles.id' => 'ASC'])
            ->enableHydration(false)
            ->toArray();
    }
}
