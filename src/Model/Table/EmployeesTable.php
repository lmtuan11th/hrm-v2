<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Enum\MaritalStatus;
use App\Service\EmployeeAddressValidator;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use App\Service\PermissionService;
use Cake\Database\Driver\Mysql;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeImmutable;

class EmployeesTable extends Table
{
    public const MAX_ID = 2147483647;

    private const REFERENCES = [
        'org_structure_id' => ['org_structures', 'org_structure_name', null],
        'location_id' => ['locations', 'location_name', null],
        'position_id' => ['positions', 'position_name', null],
        'job_title_id' => ['job_titles', 'job_title_name', 'position_id'],
        'employee_type_id' => ['employee_types', 'employee_type_name', null],
        'employee_group_id' => ['employee_groups', 'employee_group_name', null],
        'employee_level_id' => ['employee_levels', 'employee_level_name', null],
        'direct_supervisor_id' => ['employees', 'employee_name', null],
        'senior_manager_id' => ['employees', 'employee_name', null],
        'original_employee_id' => ['employees', 'employee_name', null],
        'candidate_id' => ['candidates', 'candidate_name', null],
        'labor_form_id' => ['labor_forms', 'labor_form_name', null],
        'labor_type_id' => ['labor_types', 'labor_type_name', null],
        'cost_center_id' => ['cost_centers', 'cost_center_name', null],
        'place_of_birth_id' => ['provinces', 'name', null],
        'place_id_number_id' => ['provinces', 'name', null],
        'origin_id' => ['provinces', 'name', null],
        'nationality_id' => ['nationalities', 'nationality_name', null],
        'ethnic_id' => ['ethnics', 'name', null],
        'religion_id' => ['religions', 'religion_name', null],
        'graduation_id' => ['graduations', 'graduation_name', null],
        'education_id' => ['educations', 'education_name', 'graduation_id'],
        'att_grade_type_id' => ['att_grade_types', 'att_grade_name', null],
        'payroll_group_id' => ['payroll_groups', 'payroll_group_name', null],
        'payroll_table_id' => ['payroll_tables', 'payroll_table_name', null],
        'reason_resign_id' => ['reason_resigns', 'reason_resign_name', null],
    ];

    private const TEXT_LENGTHS = [
        'code' => 32,
        'employee_name' => 100,
        'nick_name' => 50,
        'card_code' => 32,
        'place_of_birth' => 200,
        'gender' => 32,
        'business_phone' => 32,
        'mobile_phone' => 32,
        'home_phone' => 32,
        'business_email' => 50,
        'private_email' => 50,
        'emergency_contact_tem_adress' => 500,
        'emergency_contact_adress' => 500,
        'emergency_contact_name' => 50,
        'emergency_relation_type' => 32,
        'emergency_contact_phone' => 50,
        'termination_type' => 32,
        'other_reason_resign' => 500,
        'back_list_reason' => 500,
        'id_number' => 32,
        'place_id_number' => 50,
        'passport_no' => 32,
        'place_passport' => 50,
        'origin_country' => 200,
        'pit_code' => 32,
        'place_pit_code' => 50,
        'temporary_address' => 500,
        'permanent_address' => 500,
        'household_name' => 100,
        'household_phone' => 32,
        'household_book_no' => 50,
        'household_papers_type' => 100,
        'household_id_number' => 32,
        'house_hold_date_of_birth' => 32,
        'house_holder_relation_type' => 32,
        'house_hold_code' => 50,
        'social_ins_no' => 200,
        'social_ins_issued_place' => 300,
        'status_book_social' => 100,
        'health_type' => 100,
        'blood_group' => 50,
        'description_health' => 200,
        'shoe_size' => 100,
        'pant_size' => 100,
        'coat_size' => 100,
        'picture' => 200,
        'status' => 32,
        'file_attached' => 500,
        'file_attached1' => 500,
        'description' => 100,
    ];

    private const DATE_FIELDS = [
        'date_card_code',
        'dob',
        'date_effective',
        'date_employment',
        'date_end_probation',
        'date_quit',
        'date_quit_request',
        'date_id_number',
        'date_passport',
        'date_expiry_passport',
        'date_pit_code',
        'social_ins_register_date',
        'social_ins_issued_date',
        'unemployment_ins_register_date',
        'union_joined_date',
        'date_handover',
    ];

    private const FLAGS = ['is_black_list', 'socical_ins_no_join', 'is_handover'];
    private const NUMBERS = ['annual_leave_days', 'height', 'weight'];
    private const INTEGERS = ['yob', 'job_rotation_type'];
    private const REFERENCE_TYPES = ['nationalities', 'locations', 'countries', 'provinces', 'districts', 'wards'];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employees');
        $this->setDisplayField('employee_name');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp', ['events' => [
            'Model.beforeSave' => ['date_create' => 'new', 'date_update' => 'always'],
        ]]);
        $this->hasOne('Users', ['foreignKey' => 'employee_id']);
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
        $this->belongsTo('Ethnics', ['foreignKey' => 'ethnic_id']);
        $this->belongsTo('Positions', ['foreignKey' => 'position_id']);
        $this->belongsTo('JobTitles', ['foreignKey' => 'job_title_id']);
        $this->belongsTo('Educations', ['foreignKey' => 'education_id']);
        $this->belongsTo('Graduations', ['foreignKey' => 'graduation_id']);
        $this->belongsTo('Religions', ['foreignKey' => 'religion_id']);
        $this->belongsTo('EmployeeTypes', ['foreignKey' => 'employee_type_id']);
        $this->belongsTo('EmployeeGroups', ['foreignKey' => 'employee_group_id']);
        $this->belongsTo('EmployeeLevels', ['foreignKey' => 'employee_level_id']);
        $this->belongsTo('LaborForms', ['foreignKey' => 'labor_form_id']);
        $this->belongsTo('LaborTypes', ['foreignKey' => 'labor_type_id']);
        $this->belongsTo('ReasonResigns', ['foreignKey' => 'reason_resign_id']);
        $this->belongsTo('DirectSupervisors', ['className' => 'Employees', 'foreignKey' => 'direct_supervisor_id']);
        $this->belongsTo('SeniorManagers', ['className' => 'Employees', 'foreignKey' => 'senior_manager_id']);
    }

    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(['Employees.is_deleted' => 0]);
    }

    /** @return list<int>|null Null denotes company-wide access, an empty list denies export. */
    public function exportUnits(int $userId): ?array
    {
        if ((new PermissionService())->isAdministrator($userId)) {
            return null;
        }
        $actor = $this->find('visible')
            ->innerJoin(['Actor' => 'users'], 'Actor.employee_id = Employees.id')
            ->where(['Actor.id' => $userId, 'Actor.is_active' => 1])
            ->select(['Employees.org_structure_id'])
            ->enableHydration(false)
            ->useWriteRole()
            ->first();
        $unit = (int)($actor['org_structure_id'] ?? 0);
        if ($unit <= 0) {
            return [];
        }

        $organizations = $this->getAssociation('OrgStructures')->getTarget();

        return (new OrgStructureHierarchyService($organizations))->getSelfAndDescendantIds($unit);
    }

    /** Resolve additional profile fields in the same query as the list, using only single-row references. */
    public function selectExportFields(SelectQuery $query, array $fields, ?array $units): void
    {
        $selected = $query->clause('select');
        foreach ($fields as $field) {
            if (isset($selected[$field]) || isset($selected['Employees__' . $field])) {
                continue;
            }
            $reference = self::REFERENCES[$field] ?? null;
            if (preg_match('/^(?:permanent|temporary)_(country|province|district|ward)_id$/', $field, $match)) {
                $reference = [($match[1] === 'country' ? 'countries' : $match[1] . 's'), 'name'];
            }
            if ($reference === null) {
                $query->select(['Employees.' . $field]);
                continue;
            }

            [$table, $label] = $reference;
            $alias = 'Ref_' . $field;
            $conditions = ["$alias.id = Employees.$field"];
            if ($table === 'employees') {
                $conditions["$alias.is_deleted"] = 0;
                if ($units !== null) {
                    $conditions["$alias.org_structure_id IN"] = $units;
                }
            }
            $query->leftJoin([$alias => $table], $conditions)
                ->select([$field => "$alias.$label"]);
            // The result key is the profile field, but its value is the joined label.
            $query->getSelectTypeMap()->addDefaults([$field => 'string']);
        }
    }

    public function validationDefault(Validator $validator): Validator
    {
        foreach (self::TEXT_LENGTHS as $field => $length) {
            if (in_array($field, ['code', 'employee_name'], true)) {
                $validator->requirePresence($field, 'create', 'Vui lòng nhập trường này.')
                    ->notEmptyString($field, 'Vui lòng nhập trường này.');
            } else {
                $validator->allowEmptyString($field);
            }

            $validator->add($field, 'text', [
                'rule' => static fn(mixed $value): bool => is_string($value)
                    && mb_check_encoding($value, 'UTF-8') && !str_contains($value, "\0"),
                'message' => 'Nội dung văn bản không hợp lệ.',
            ])->maxLength($field, $length, "Tối đa $length ký tự.");
        }
        $validator->inList('gender', ['Male', 'Female', 'Other'], 'Giới tính không hợp lệ.');
        $validator->allowEmptyString('marital_status')
            ->add('marital_status', 'integer', [
                'rule' => 'isInteger',
                'message' => 'Tình trạng hôn nhân không hợp lệ.',
                'last' => true,
            ])
            ->inList('marital_status', MaritalStatus::values(), 'Tình trạng hôn nhân không hợp lệ.');

        $references = array_keys(self::REFERENCES);
        foreach (EmployeeAddressValidator::GROUPS as $group) {
            foreach (array_keys(EmployeeAddressValidator::LEVELS) as $level) {
                $references[] = $group . '_' . $level . '_id';
            }
        }
        foreach (array_merge($references, self::INTEGERS) as $field) {
            $isReference = in_array($field, $references, true);
            $validator->allowEmptyString($field)->add($field, 'integerRange', [
                'rule' => static fn(mixed $value): bool => (is_int($value) || is_string($value))
                    && filter_var($value, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => $isReference ? 1 : -2147483648, 'max_range' => self::MAX_ID],
                    ]) !== false,
                'message' => $isReference ? 'ID danh mục không hợp lệ.' : 'Số nguyên ngoài phạm vi.',
            ]);
        }

        foreach (self::NUMBERS as $field) {
            $validator->allowEmptyString($field)->add($field, 'finite', [
                'rule' => static fn(mixed $value): bool => is_numeric($value) && is_finite((float)$value),
                'message' => 'Vui lòng nhập số hợp lệ.',
            ]);
        }
        foreach (self::FLAGS as $field) {
            $validator->allowEmptyString($field)->add($field, 'flag', [
                'rule' => static fn(mixed $value): bool => in_array($value, [true, false, 0, 1, '0', '1'], true),
                'message' => 'Chỉ chấp nhận 0, 1 hoặc để trống.',
            ]);
        }
        foreach (self::DATE_FIELDS as $field) {
            $validator->allowEmptyString($field)->add($field, 'profileDate', [
                'rule' => static function (mixed $value): bool {
                    if (!is_string($value) || preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?\z/D', $value) !== 1) {
                        return false;
                    }
                    $format = strlen($value) === 10 ? 'Y-m-d' : 'Y-m-d H:i:s';
                    $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

                    return $date !== false && $date->format($format) === $value;
                },
                'message' => 'Ngày không hợp lệ. Dùng YYYY-MM-DD hoặc YYYY-MM-DD HH:mm:ss.',
            ]);
        }

        return $validator;
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add(function (EntityInterface $employee): bool {
            if (!$employee->isNew() && !$employee->isDirty('code')) {
                return true;
            }
            $query = $this->find('visible')->useWriteRole()->where(['Employees.code' => $employee->get('code')]);
            if (!$employee->isNew()) {
                $query->where(['Employees.id !=' => $employee->get('id')]);
            }

            return $query->select(['id'])->first() === null;
        }, 'uniqueCode', ['errorField' => 'code', 'message' => 'Mã nhân viên đã tồn tại.']);

        foreach (self::REFERENCES as $field => [$source]) {
            $rules->add(
                fn(EntityInterface $employee): bool => !$employee->isDirty($field) || $employee->get($field) === null
                    || $this->hasReference($source, ['id' => $employee->get($field)]),
                'activeReference_' . $field,
                ['errorField' => $field, 'message' => 'Danh mục liên kết không tồn tại hoặc đã xóa.'],
            );
        }
        foreach (['job_title_id' => 'position_id', 'education_id' => 'graduation_id'] as $child => $parent) {
            $rules->add(function (EntityInterface $employee) use ($child, $parent): bool {
                if ($employee->get($child) === null || (!$employee->isDirty($child) && !$employee->isDirty($parent))) {
                    return true;
                }

                return (int)$employee->get($parent) > 0 && $this->hasReference(
                    self::REFERENCES[$child][0],
                    ['id' => $employee->get($child), $parent => $employee->get($parent)],
                );
            }, 'matchingParent_' . $child, ['errorField' => $child, 'message' => 'Danh mục không thuộc cấp trên đã chọn.']);
        }

        return $rules;
    }

    public function supportsOption(string $type): bool
    {
        return in_array($type, ['employee_statuses', 'marital_statuses'], true)
            || in_array($type, self::REFERENCE_TYPES, true)
            || in_array($type, array_column(self::REFERENCES, 0), true);
    }

    public function getOptions(string $type, ?int $parent = null): array
    {
        if ($type === 'marital_statuses') {
            return OptionService::getMaritalStatuses();
        }
        if ($type === 'employee_statuses') {
            // HRM V1 stores an optional string. Expose the values used by visible profiles for exact filtering.
            $statuses = $this->find('visible')->select(['status'])->distinct()
                ->where(['Employees.status IS NOT' => null, 'Employees.status !=' => ''])
                ->orderBy(['Employees.status' => 'ASC'])
                ->all()->extract('status');
            $options = [];
            foreach ($statuses as $status) {
                $status = trim($status);
                if ($status === '') {
                    continue;
                }
                $options[$status] = [
                    'id' => $status,
                    'name' => self::statusLabel($status),
                ];
            }

            return array_values($options);
        }
        if (in_array($type, self::REFERENCE_TYPES, true)) {
            return OptionService::getReferenceList($this->getConnection(), $type, $parent);
        }
        if ($type === 'org_structures') {
            $table = $this->getAssociation('OrgStructures')->getTarget();

            return (new OrgStructureHierarchyService($table))->getTreeOptions();
        }
        foreach (self::REFERENCES as [$source, $label, $parentField]) {
            if ($source === $type) {
                $target = new Table(['table' => $source, 'connection' => $this->getConnection()]);

                return OptionService::getList($target, $label, $parentField, $parent);
            }
        }

        return [];
    }

    public static function statusLabel(string $status): string
    {
        return match (strtolower($status)) {
            '-1' => 'Trạng thái cũ (mã âm)',
            'null' => 'Trạng thái cũ (mã rỗng)',
            'undefined' => 'Trạng thái cũ (mã chưa xác định)',
            default => $status,
        };
    }

    private function hasReference(string $source, array $where): bool
    {
        $query = $this->getConnection()->selectQuery()->select(['id'])->from($source)
            ->where($where)
            ->where(['OR' => ['is_deleted' => 0, 'is_deleted IS' => null]])
            ->limit(1);
        if ($source === 'payroll_tables' && $this->getConnection()->getDriver() instanceof Mysql) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        return $query->execute()->fetch('assoc') !== false;
    }
}
