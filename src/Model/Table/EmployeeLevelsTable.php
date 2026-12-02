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

class EmployeeLevelsTable extends Table
{
    public const MAX_ID = 4294967295;

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_levels');
        $this->setDisplayField('employee_level_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
    }

    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        foreach (['code', 'employee_level_name', 'description', 'salary_range_from', 'salary_range_to', 'bonus_rate'] as $field) {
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
            ->requirePresence('employee_level_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('employee_level_name', 'Vui lòng nhập tên.')
            ->add('employee_level_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('employee_level_name', 50, 'Tối đa 50 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('salary_range_from')
            ->add('salary_range_from', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A0*\d{1,16}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số không âm, tối đa 16 chữ số nguyên và 2 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('salary_range_to')
            ->add('salary_range_to', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A0*\d{1,16}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số không âm, tối đa 16 chữ số nguyên và 2 chữ số thập phân.',
            ]);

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

        $rules->add(function (EntityInterface $entity): bool {
            if (!$entity->isDirty('salary_range_from') && !$entity->isDirty('salary_range_to')) {
                return true;
            }
            $from = $entity->get('salary_range_from');
            $to = $entity->get('salary_range_to');
            if ($from === null || $to === null) {
                return true;
            }

            return strcmp($this->salarySortKey((string)$from), $this->salarySortKey((string)$to)) <= 0;
        }, 'salaryRange', [
            'errorField' => 'salary_range_to',
            'message' => 'Mức lương đến phải lớn hơn hoặc bằng mức lương từ.',
        ]);

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['EmployeeLevels.is_deleted' => 0, 'EmployeeLevels.is_deleted IS' => null]]);
    }

    public function findSearch(SelectQuery $query, string $keyword = ''): SelectQuery
    {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'EmployeeLevels.code LIKE' => $pattern,
                'EmployeeLevels.employee_level_name LIKE' => $pattern,
            ]]);
        }

        return $query->orderBy(['EmployeeLevels.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find('visible')
            ->useWriteRole()
            ->select(['EmployeeLevels.id'])
            ->where(['EmployeeLevels.code' => $code]);
        if ($id !== null) {
            $query->where(['EmployeeLevels.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'employees' => 'employee_level_id',
            'work_histories' => 'employee_level_id',
            'job_titles' => 'employee_level_id',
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

    /** Compare DECIMAL(18,2) without binary floating-point conversion. */
    private function salarySortKey(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $absolute = str_pad(ltrim($whole, '-0'), 16, '0', STR_PAD_LEFT) . str_pad($fraction, 2, '0');
        if (!str_starts_with($amount, '-') || trim($absolute, '0') === '') {
            return '1' . $absolute;
        }

        return '0' . strtr($absolute, '0123456789', '9876543210');
    }
}
