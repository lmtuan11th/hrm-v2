<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\WorkHistory;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class WorkHistoriesTable extends Table
{
    public const DATES = ['date_effective', 'date_expiry', 'date_quit'];
    public const FILTER_IDS = ['employee_id', 'org_structure_id', 'location_id', 'position_id', 'att_grade_type_id'];
    public const STATUSES = [
        'pending' => 'Chờ hiệu lực',
        'active' => 'Hiện hành',
        'expired' => 'Hết hiệu lực',
        'quit' => 'Đã nghỉ việc',
        'unknown' => 'Chưa xác định',
    ];

    // Only register ORM associations for existing models. Other lookups use verified physical tables.
    public const REFERENCES = [
        'employee_id' => ['employees', 'employee_name', 'Employees'],
        'direct_supervisor_id' => ['employees', 'employee_name', 'DirectSupervisors'],
        'senior_manager_id' => ['employees', 'employee_name', 'SeniorManagers'],
        'org_structure_id' => ['org_structures', 'org_structure_name', 'OrgStructures'],
        'location_id' => ['locations', 'location_name', null],
        'position_id' => ['positions', 'position_name', 'Positions'],
        'job_title_id' => ['job_titles', 'job_title_name', 'JobTitles'],
        'employee_type_id' => ['employee_types', 'employee_type_name', 'EmployeeTypes'],
        'employee_group_id' => ['employee_groups', 'employee_group_name', 'EmployeeGroups'],
        'employee_level_id' => ['employee_levels', 'employee_level_name', 'EmployeeLevels'],
        'att_grade_type_id' => ['att_grade_types', 'att_grade_name', 'AttGradeTypes'],
        'labor_form_id' => ['labor_forms', 'labor_form_name', 'LaborForms'],
        'labor_type_id' => ['labor_types', 'labor_type_name', 'LaborTypes'],
        'reason_resign_id' => ['reason_resigns', 'reason_resign_name', 'ReasonResigns'],
        'payroll_table_id' => ['payroll_tables', 'payroll_table_name', null],
        'payroll_group_id' => ['payroll_groups', 'payroll_group_name', null],
        'cost_center_id' => ['cost_centers', 'cost_center_name', null],
    ];

    private ?array $available = null;

    /** Keep the three employee roles distinct for nullable legacy links. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('work_histories');
        $this->setDisplayField('code');
        $this->setPrimaryKey('id');
        $this->addBehavior('Timestamp');
        foreach (self::REFERENCES as $field => [$source, , $alias]) {
            if ($alias !== null) {
                $this->belongsTo($alias, [
                    'className' => $source === 'employees' ? 'Employees' : $alias,
                    'foreignKey' => $field,
                    'joinType' => 'LEFT',
                ]);
            }
        }
        $this->hasMany('Attendances', ['foreignKey' => 'work_history_id']);
    }

    /** Validate new assignments without making optional imported fields mandatory. */
    public function validationDefault(Validator $validator): Validator
    {
        $limits = ['code' => 32, 'employee_code' => 32, 'description' => 100, 'other_reason_resign' => 500];
        foreach ($limits as $field => $limit) {
            Rules::text($validator, $field, $limit);
        }
        foreach (self::REFERENCES as $field => [$table]) {
            $max = $table === 'employees' ? 2147483647 : Rules::MAX_UNSIGNED_ID;
            Rules::integer($validator, $field, 1, $max, $field === 'employee_id');
        }
        Rules::integer($validator, 'job_rotation_type', 0, Rules::MAX_UNSIGNED_ID);
        foreach (self::DATES as $field) {
            Rules::dateTime($validator, $field, $field === 'date_effective');
        }

        return $validator;
    }

    /** Missing optional catalogs must not prevent a read or clear a stored ID. */
    public function availableReferences(): array
    {
        if ($this->available === null) {
            $tables = $this->getConnection()->getSchemaCollection()->listTables();
            $this->available = array_filter(
                self::REFERENCES,
                static fn(array $ref): bool => in_array($ref[0], $tables, true),
            );
        }

        return $this->available;
    }

    /** Employee choices use the separate bounded search endpoint. */
    public function formOptions(): array
    {
        $options = [];
        foreach ($this->availableReferences() as $field => [$source, $label]) {
            if ($source === 'employees') {
                continue;
            }
            if ($source === 'org_structures') {
                $orgs = $this->getAssociation('OrgStructures')->getTarget();
                $options[$field] = (new OrgStructureHierarchyService($orgs))->getTreeOptions();
            } else {
                $target = new Table(['table' => $source, 'connection' => $this->getConnection()]);
                $parent = $source === 'job_titles' ? 'position_id' : null;
                $options[$field] = OptionService::getList($target, $label, $parent);
            }
        }

        return $options;
    }

    /** Some imported rows use NULL for the active flag. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        return $query->where(Rules::active('WorkHistories'));
    }

    /** Compare calendar dates inclusively, even when a legacy timestamp includes a time. */
    public function findIntersecting(
        SelectQuery $query,
        int|array $employeeId,
        string $from,
        ?string $to = null,
    ): SelectQuery {
        $query->where([
            (is_array($employeeId) ? 'WorkHistories.employee_id IN' : 'WorkHistories.employee_id') => $employeeId,
            'WorkHistories.date_effective IS NOT' => null,
            'OR' => ['WorkHistories.date_expiry IS' => null, 'WorkHistories.date_expiry >=' => $from . ' 00:00:00'],
        ]);
        if ($to !== null) {
            $query->where(['WorkHistories.date_effective <=' => $to . ' 23:59:59']);
        }

        return $query;
    }

    /** Resolve names in one query without excluding archived references. */
    public function findDisplay(SelectQuery $query, bool $detail = false): SelectQuery
    {
        $fields = $detail ? array_keys(WorkHistory::FIELDS) : ['code', 'employee_id', ...self::DATES];
        foreach (['id', 'employee_code', ...$fields] as $field) {
            $query->select(['WorkHistories.' . $field]);
        }
        foreach ($this->availableReferences() as $field => [$table, $label]) {
            if (!$detail && !in_array($field, [...self::FILTER_IDS, 'job_title_id'], true)) {
                continue;
            }
            $alias = 'ref_' . substr($field, 0, -3);
            $name = substr($field, 0, -3) . '_name';
            $query->leftJoin([$alias => $table], "$alias.id = WorkHistories.$field")
                ->select([$name => "$alias.$label"]);
            if ($detail) {
                $query->select([$field . '_deleted' => "$alias.is_deleted"]);
            }
        }

        return $query->enableHydration(false);
    }

    /** Apply the as-of date independently of the current status. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'WorkHistories.code LIKE' => $pattern,
                'WorkHistories.employee_code LIKE' => $pattern,
                'ref_employee.code LIKE' => $pattern,
                'ref_employee.employee_name LIKE' => $pattern,
            ]]);
        }
        foreach (self::FILTER_IDS as $field) {
            if ($filters[$field] !== '') {
                $query->where(['WorkHistories.' . $field => (int)$filters[$field]]);
            }
        }
        if ($filters['at'] !== '') {
            $day = $filters['at'];
            $query->where(['WorkHistories.date_effective <=' => $day . ' 23:59:59'])
                ->where(['OR' => [
                    'WorkHistories.date_expiry IS' => null,
                    'WorkHistories.date_expiry >=' => $day . ' 00:00:00',
                ]])
                ->where(['OR' => [
                    'WorkHistories.date_quit IS' => null,
                    'WorkHistories.date_quit >' => $day . ' 23:59:59',
                ]]);
        }

        // Status is always relative to today. The as-of filter is independent.
        $today = date('Y-m-d');
        $status = "CASE WHEN WorkHistories.date_effective IS NULL THEN 'unknown'
            WHEN WorkHistories.date_effective > '$today 23:59:59' THEN 'pending'
            WHEN WorkHistories.date_quit <= '$today 23:59:59' THEN 'quit'
            WHEN WorkHistories.date_expiry < '$today 00:00:00' THEN 'expired'
            ELSE 'active' END";
        $query->select(['status' => $query->expr($status)]);
        if ($filters['status'] !== '') {
            $query->where($query->expr()->eq($query->expr($status), $filters['status'], 'string'));
        }
        $sorts = [
            'code' => 'WorkHistories.code',
            'employee_code' => 'WorkHistories.employee_code',
            'employee_name' => 'ref_employee.employee_name',
            'date_effective' => 'WorkHistories.date_effective',
            'date_expiry' => 'WorkHistories.date_expiry',
            'date_quit' => 'WorkHistories.date_quit',
        ];
        $sort = $filters['sort_by'] ?: 'date_effective';
        $direction = strtoupper($filters['sort_direction'] ?: 'desc');
        if (!isset($sorts[$sort]) || !in_array($direction, ['ASC', 'DESC'], true)) {
            throw new ApiProblemException('Thứ tự sắp xếp không hợp lệ.', 400);
        }

        return $query->orderBy([$sorts[$sort] => $direction, 'WorkHistories.id' => 'DESC']);
    }
}
