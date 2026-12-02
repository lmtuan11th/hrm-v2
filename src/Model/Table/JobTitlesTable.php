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

class JobTitlesTable extends Table
{
    public const MAX_ID = 4294967295;

    private const OPTION_FIELDS = [
        'position_id' => ['Positions', 'position_name'],
        'employee_type_id' => ['EmployeeTypes', 'employee_type_name'],
        'employee_group_id' => ['EmployeeGroups', 'employee_group_name'],
        'employee_level_id' => ['EmployeeLevels', 'employee_level_name'],
        'labor_form_id' => ['LaborForms', 'labor_form_name'],
        'labor_type_id' => ['LaborTypes', 'labor_type_name'],
        'payroll_table_id' => ['PayrollTables', 'payroll_table_name'],
        'payroll_group_id' => ['PayrollGroups', 'payroll_group_name'],
        'cost_center_id' => ['CostCenters', 'cost_center_name'],
        'att_grade_type_id' => ['AttGradeTypes', 'att_grade_name'],
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('job_titles');
        $this->setDisplayField('job_title_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Positions', [
            'foreignKey' => 'position_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('EmployeeTypes', [
            'foreignKey' => 'employee_type_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('EmployeeGroups', [
            'foreignKey' => 'employee_group_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('EmployeeLevels', [
            'foreignKey' => 'employee_level_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('LaborForms', [
            'foreignKey' => 'labor_form_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('LaborTypes', [
            'foreignKey' => 'labor_type_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('PayrollTables', [
            'className' => Table::class,
            'table' => 'payroll_tables',
            'foreignKey' => 'payroll_table_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('PayrollGroups', [
            'className' => Table::class,
            'table' => 'payroll_groups',
            'foreignKey' => 'payroll_group_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('CostCenters', [
            'className' => Table::class,
            'table' => 'cost_centers',
            'foreignKey' => 'cost_center_id',
            'joinType' => 'LEFT',
        ]);
        $this->belongsTo('AttGradeTypes', [
            'className' => Table::class,
            'table' => 'att_grade_types',
            'foreignKey' => 'att_grade_type_id',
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
            ->requirePresence('job_title_name', 'create', 'Vui lòng nhập tên.')
            ->notEmptyString('job_title_name', 'Vui lòng nhập tên.')
            ->add('job_title_name', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('job_title_name', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('description')
            ->add('description', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('description', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('job_title_name_en')
            ->add('job_title_name_en', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('job_title_name_en', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('job_title_name_ins')
            ->add('job_title_name_ins', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('job_title_name_ins', 100, 'Tối đa 100 ký tự.');

        $validator
            ->allowEmptyString('annual_leave_days')
            ->add('annual_leave_days', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,10}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 10 chữ số nguyên và 2 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('bonus_rate')
            ->add('bonus_rate', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,8}(?:\.\d{1,4})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 8 chữ số nguyên và 4 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('max_ins_accident')
            ->add('max_ins_accident', 'decimalRange', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A-?0*\d{1,10}(?:\.\d{1,2})?\z/D', (string)$value) === 1,
                'message' => 'Nhập số tối đa 10 chữ số nguyên và 2 chữ số thập phân.',
            ]);

        $validator
            ->allowEmptyString('color_type')
            ->add('color_type', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('color_type', 32, 'Tối đa 32 ký tự.');

        $validator
            ->allowEmptyString('style')
            ->add('style', 'string', ['rule' => $isText, 'message' => 'Vui lòng nhập văn bản hợp lệ.'])
            ->maxLength('style', 32, 'Tối đa 32 ký tự.');

        $validator
            ->allowEmptyString('is_assign_uniform')
            ->add('is_assign_uniform', 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
            ]);

        $validator
            ->allowEmptyString('probation_days')
            ->add('probation_days', 'integerRange', [
                'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => -2147483648, 'max_range' => 2147483647],
                    ]) !== false,
                'message' => 'Nhập số nguyên trong phạm vi hợp lệ.',
            ]);

        $validator
            ->allowEmptyString('headcount')
            ->add('headcount', 'integerRange', [
                'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => -2147483648, 'max_range' => 2147483647],
                    ]) !== false,
                'message' => 'Nhập số nguyên trong phạm vi hợp lệ.',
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

        return $rules;
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['OR' => ['JobTitles.is_deleted' => 0, 'JobTitles.is_deleted IS' => null]]);
    }

    public function findSearch(
        SelectQuery $query,
        string $keyword = '',
        ?int $positionId = null,
        ?int $employeeTypeId = null,
        ?int $employeeGroupId = null,
    ): SelectQuery {
        $query = $this->findVisible($query);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'JobTitles.code LIKE' => $pattern,
                'JobTitles.job_title_name LIKE' => $pattern,
            ]]);
        }

        if ($positionId !== null) {
            $query->where(['JobTitles.position_id' => $positionId]);
        }
        if ($employeeTypeId !== null) {
            $query->where(['JobTitles.employee_type_id' => $employeeTypeId]);
        }
        if ($employeeGroupId !== null) {
            $query->where(['JobTitles.employee_group_id' => $employeeGroupId]);
        }

        return $query->orderBy(['JobTitles.id' => 'DESC']);
    }

    public function hasCodeCollision(string $code, ?int $id): bool
    {
        $query = $this->find('visible')
            ->useWriteRole()
            ->select(['JobTitles.id'])
            ->where(['JobTitles.code' => $code]);
        if ($id !== null) {
            $query->where(['JobTitles.id !=' => $id]);
        }

        return $query->first() !== null;
    }

    public function isReferenced(int $id): bool
    {
        $connection = $this->getConnection();
        $references = [
            'employees' => 'job_title_id',
            'work_histories' => 'job_title_id',
            'labor_forms' => 'job_title_id',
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
