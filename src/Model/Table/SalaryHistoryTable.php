<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;
use DateTimeInterface;

/** Effective-dated employee records share the payroll write lock and catalog validation. */
abstract class SalaryHistoryTable extends PayrollCatalogTable
{
    protected const EFFECTIVE_FIELD = 'date_effective';
    protected const DATE_FIELDS = ['date_effective'];
    protected const REQUIRED_DATES = ['date_effective'];
    protected const FILTER_FIELDS = ['employee_id' => 'reference', 'date_from' => 'date', 'date_to' => 'date'];
    protected const CODE_SCOPE = ['employee_id', 'date_effective'];
    protected const TEXT_FIELDS = ['description' => 100];
    protected const REQUIRED_REFERENCES = ['employee_id'];
    protected const AMOUNT_FIELD = null;
    protected const RATE_FIELD = null;

    /**
     * Empty scope denies access until the controller has checked permissions.
     */
    protected ?array $organizationIds = [];

    /** Register the same employee and department sources used by the HR screens. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('Employees', ['foreignKey' => 'employee_id']);
        $this->belongsTo('OrgStructures', ['foreignKey' => 'org_structure_id']);
    }

    /** Resolve the actor's permitted organization tree from their linked, active employee. */
    public function setActorScope(int $userId, bool $all): void
    {
        if ($all) {
            $this->organizationIds = null;

            return;
        }
        $employee = $this->getConnection()->selectQuery()
            ->from('users')->innerJoin('employees', 'employees.id = users.employee_id')
            ->select(['org_structure_id' => 'employees.org_structure_id'])
            ->where(['users.id' => $userId, 'users.is_active' => 1] + Rules::active('employees'))
            ->useWriteRole()->execute()->fetch('assoc');
        $unit = (int)($employee['org_structure_id'] ?? 0);
        $this->organizationIds = $unit > 0 ? $this->hierarchy()->getSelfAndDescendantIds($unit) : [];
        if (!$this->organizationIds) {
            throw new ApiProblemException('Tài khoản chưa có phạm vi truy cập dữ liệu lương.', 403);
        }
    }

    /** Reuse the existing tree service without exposing unrelated departments. */
    private function hierarchy(): OrgStructureHierarchyService
    {
        return new OrgStructureHierarchyService($this->getAssociation('OrgStructures')->getTarget());
    }

    /** Use the same scope for list, detail, export, edit and delete. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        $employees = $this->getAssociation('Employees')->getTarget();
        $permitted = $employees->find()->select(['Employees.id'])->where(Rules::active('Employees'));
        if ($this->organizationIds !== null) {
            if (!$this->organizationIds) {
                return $query->where(['1 = 0']);
            }
            $permitted->where(['Employees.org_structure_id IN' => $this->organizationIds]);
        }

        return $query->where([
            $this->aliasField('is_deleted') => 0,
            $this->aliasField('employee_id') . ' IN' => $permitted,
        ]);
    }

    /** Return only employee labels and IDs, never salary fields. */
    public function employeeOptions(string $keyword): array
    {
        return OptionService::searchEmployees(
            $this->getAssociation('Employees')->getTarget(),
            $keyword,
            $this->organizationIds,
        );
    }

    /** Only load active catalog options. Employee search is bounded separately. */
    public function referenceOptions(): array
    {
        $options = ['org_structure_id' => $this->hierarchy()->getTreeOptions($this->organizationIds)];
        $labels = [];
        foreach (static::REFERENCES as $field => [$alias, $label]) {
            if ($field === 'employee_id') {
                continue;
            }
            $labels[$alias] ??= OptionService::getList($this->getAssociation($alias)->getTarget(), $label);
            $options[$field] = $labels[$alias];
        }

        return $options;
    }

    /** Allow a single department root and expand only its permitted descendants. */
    public function queryFields(): array
    {
        return [...parent::queryFields(), 'org_structure_id'];
    }

    /** Match current employee departments without changing work history assignments. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        $query->innerJoin(['SalaryEmployee' => 'employees'], 'SalaryEmployee.id = ' . $this->aliasField('employee_id'));
        parent::findFiltered($query, $filters);
        if ($filters['org_structure_id'] !== '') {
            $unit = filter_var($filters['org_structure_id'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => self::MAX_ID],
            ]);
            if ($unit === false) {
                throw new ApiProblemException('Bộ phận không hợp lệ.', 422);
            }
            $ids = $this->hierarchy()->getSelfAndDescendantIds($unit, $this->organizationIds);
            $query->where($ids ? ['SalaryEmployee.org_structure_id IN' => $ids] : ['1 = 0']);
        }

        return $query;
    }

    /** Find employee details by code or name, or search the description. */
    protected function applyKeyword(SelectQuery $query, string $pattern): void
    {
        $query->where(['OR' => [
            'SalaryEmployee.code LIKE' => $pattern,
            'SalaryEmployee.employee_name LIKE' => $pattern,
            $this->aliasField('description') . ' LIKE' => $pattern,
        ]]);
    }

    /** Include the employee and current department labels in the authorized projection. */
    protected function projection(SelectQuery $query, bool $list = false): SelectQuery
    {
        return parent::projection($query, $list)
            ->leftJoin(['SalaryOrg' => 'org_structures'], 'SalaryOrg.id = RefEmployees.org_structure_id')
            ->select([
                'employee_code' => 'RefEmployees.code',
                'employee_name' => 'RefEmployees.employee_name',
                'org_structure_name' => 'SalaryOrg.org_structure_name',
            ]);
    }

    /** Keep joined sorting within the approved display fields. */
    protected function extraSorts(): array
    {
        return [
            'employee_code' => 'RefEmployees.code',
            'employee_name' => 'RefEmployees.employee_name',
            'org_structure_name' => 'SalaryOrg.org_structure_name',
        ];
    }

    /** Normalize calendar dates to midnight and accept only strictly grouped decimal strings. */
    public function beforeMarshal(EventInterface $event, ArrayObject $data): void
    {
        parent::beforeMarshal($event, $data);
        foreach (static::DATE_FIELDS as $field) {
            $date = $data[$field] ?? null;
            if (is_string($date) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
                $data[$field] = $date . ' 00:00:00';
            }
        }
        foreach (static::DECIMAL_FIELDS as $field) {
            $value = $data[$field] ?? null;
            if (is_string($value) && preg_match('/\A-?\d{1,3}(?:,\d{3})+(?:\.\d{1,4})?\z/', $value)) {
                $data[$field] = str_replace(',', '', $value);
            }
        }
    }

    /** Validate required employee and effective date, exact decimal amounts and optional rates. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);

        foreach (static::DATE_FIELDS as $field) {
            $validator->add($field, 'calendarDay', [
                'rule' => static fn(mixed $value): bool => is_string($value) && str_ends_with($value, ' 00:00:00'),
                'message' => 'Vui lòng chọn ngày hiệu lực.',
            ]);
        }
        if (static::AMOUNT_FIELD !== null) {
            $validator->requirePresence(static::AMOUNT_FIELD, 'create', 'Vui lòng nhập số tiền.')
                ->notEmptyString(static::AMOUNT_FIELD, 'Vui lòng nhập số tiền.')
                ->add(static::AMOUNT_FIELD, 'nonNegative', [
                    'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                        && !str_starts_with((string)$value, '-'),
                    'message' => 'Số tiền không được âm.',
                ]);
        }
        if (static::RATE_FIELD !== null) {
            $validator->add(static::RATE_FIELD, 'decimal20_6', [
                'rule' => static fn(mixed $value): bool => (is_string($value) || is_int($value))
                    && preg_match('/\A0*\d{1,14}(?:\.\d{1,6})?\z/', (string)$value) === 1,
                'message' => 'Nhập số không âm, tối đa 14 chữ số nguyên và 6 chữ số thập phân.',
            ])->allowEmptyString(static::RATE_FIELD);
        }

        return $validator;
    }

    /** Prevent moving a saved record to a different employee or duplicating a calendar day. */
    protected function guardUpdate(EntityInterface $row): void
    {
        if (!$row->isNew() && $row->isDirty('employee_id')) {
            throw new ApiProblemException('Không thể đổi nhân viên trên bản ghi đã lưu.', 422);
        }
        $this->guardEmployee($row);
        $this->checkHistory($row);
    }

    /** Check uniqueness for a point-in-time salary history under the employee lock. */
    protected function checkHistory(EntityInterface $row): void
    {
        $day = $row->get('date_effective')->format('Y-m-d');
        $query = $this->find()->select(['id'])->where([
            'employee_id' => $row->get('employee_id'),
            'date_effective >=' => $day . ' 00:00:00',
            'date_effective <=' => $day . ' 23:59:59',
            'is_deleted' => 0,
        ]);
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->get('id')]);
        }
        if (Rules::locked($query, $this->getConnection())->first() !== null) {
            throw new ApiProblemException('Nhân viên đã có bản ghi tại ngày hiệu lực này.', 409);
        }
    }

    /** Recheck employee access on the write connection before deleting an assignment. */
    protected function guardDelete(EntityInterface $row): void
    {
        $this->guardEmployee($row);
    }

    /** Serialize employee writes and reject a stale or out-of-scope selection. */
    private function guardEmployee(EntityInterface $row): void
    {
        $employees = $this->getAssociation('Employees')->getTarget();
        $query = $employees->find()->select(['id'])
            ->where(['id' => $row->get('employee_id')] + Rules::active('Employees'));
        if ($this->organizationIds !== null) {
            $query->where($this->organizationIds
                ? ['Employees.org_structure_id IN' => $this->organizationIds] : ['1 = 0']);
        }
        if (Rules::locked($query, $this->getConnection())->first() === null) {
            throw new ApiProblemException('Nhân viên không khả dụng trong phạm vi được phép.', 403);
        }
        if (!$row->isNew() && in_array('payrolls', $this->getConnection()->getSchemaCollection()->listTables(), true)) {
            // No finalized-status enum is confirmed yet. Protect any existing result that may use this record.
            $original = $row->getOriginal(static::EFFECTIVE_FIELD);
            $effective = $row->get(static::EFFECTIVE_FIELD);
            $from = ($original instanceof DateTimeInterface && $original < $effective ? $original : $effective)
                ->format('Y-m-01');
            $used = $this->getConnection()->selectQuery()->from('payrolls')->select(['id'])->useWriteRole()
                ->where([
                    'employee_id' => $row->get('employee_id'),
                    'payroll_month >=' => $from,
                    'is_deleted' => 0,
                ])->limit(1)->execute()->fetch('assoc');
            if ($used !== false) {
                throw new ApiProblemException(
                    'Đã có bảng lương trong khoảng hiệu lực. Cần đối soát trước khi sửa hoặc xóa.',
                    409,
                );
            }
        }
    }
}
