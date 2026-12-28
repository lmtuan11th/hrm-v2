<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\ProductPersonal;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\Payroll\Provider\EmployeeProvider;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\TableRegistry;
use Cake\Validation\Validator;

class ProductPersonalsTable extends SalaryHistoryTable
{
    public const WRITE_FIELDS = ProductPersonal::WRITE_FIELDS;
    protected const EFFECTIVE_FIELD = 'work_date';
    protected const DATE_FIELDS = ['work_date'];
    protected const REQUIRED_DATES = self::DATE_FIELDS;
    protected const TEXT_FIELDS = ['code' => 32, 'description' => 100];
    protected const CODE_SCOPE = ['code'];
    protected const READ_ONLY_FIELDS = ['work_history_id', 'operation_id', 'amount1', 'amount2', 'bonus_plan'];
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'], 'product_id' => ['Products', 'product_name'],
        'org_structure_id' => ['OrgStructures', 'org_structure_name'],
    ];
    protected const REQUIRED_REFERENCES = ['employee_id', 'product_id', 'org_structure_id'];
    protected const FILTER_FIELDS = [
        'employee_id' => 'reference', 'product_id' => 'reference', 'date_from' => 'date', 'date_to' => 'date',
    ];
    private EmployeeProvider $access;

    /** Use the existing employee lookup and product catalog. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->belongsTo('Products', ['foreignKey' => 'product_id']);
    }

    /** Keep the current employee scope and historical unit scope together. */
    public function setActorScope(int $userId, bool $all): void
    {
        parent::setActorScope($userId, $all);
        $this->access = new EmployeeProvider(TableRegistry::getTableLocator(), $userId, $all);
    }

    /** Restrict both the recording unit and the historical assignment. */
    public function findVisible(SelectQuery $query): SelectQuery
    {
        parent::findVisible($query);
        if ($this->organizationIds !== null && $this->organizationIds) {
            $query->where([$this->aliasField('org_structure_id') . ' IN' => $this->organizationIds]);
            $histories = $this->getConnection()->selectQuery()->from('work_histories')->select('id')
                ->where(['org_structure_id IN' => $this->organizationIds]);
            $query->where([$this->aliasField('work_history_id') . ' IN' => $histories]);
        }

        return $query;
    }

    /** Use the authorized organization choices in the form, independently of the employee's current unit. */
    public function referenceOptions(): array
    {
        $options = parent::referenceOptions();
        $options['org_structure_id'] = $this->access->options()['org_structure_id'];

        return $options;
    }

    /** Keep the daily quantity exact and allow an explicit zero. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        Rules::integer($validator, 'revision_no', 0, 2147483647, true);
        $validator->requirePresence('quantity', 'create')->notEmptyString('quantity')
            ->add('quantity', 'quantity', [
                'rule' => static fn($v): bool => (is_string($v) || is_int($v))
                    && preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', (string)$v) === 1,
                'message' => 'Sản lượng không âm, tối đa 14 chữ số nguyên và 6 chữ số lẻ.',
            ]);

        return $validator;
    }

    /** Filter on the actual work date. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange($query, $this->aliasField('work_date'), $from, $to);
    }

    /** Only the transaction code is unique. Resolve the single effective assignment on the server. */
    protected function checkHistory(EntityInterface $row): void
    {
        $day = $row->work_date->format('Y-m-d');
        $id = (int)$row->employee_id;
        $this->access->requireUnit((int)$row->org_structure_id);
        $history = $this->access->assignments([$id], $day, $day)[$id] ?? [];
        if (count($history) !== 1) {
            throw new ApiProblemException('Cần một lịch sử công tác duy nhất trong ngày làm việc.', 422);
        }
        $this->access->requireUnit((int)$history[0]['org_structure_id']);
        $person = $this->access->people(['employee_ids' => [$id]], $day, $day)->execute()->fetch('assoc');
        if (!$person || ($person['date_employment'] && substr($person['date_employment'], 0, 10) > $day)
            || ($person['date_quit'] && substr($person['date_quit'], 0, 10) < $day)) {
            throw new ApiProblemException('Nhân viên không có hiệu lực trong ngày làm việc.', 422);
        }
        $row->set('work_history_id', $history[0]['id']);
        $db = $this->getConnection();
        $procedures = $db->selectQuery()->from('procedures')->select('operation_id')
            ->where(['product_id' => $row->product_id, 'is_deleted' => 0, 'date_effective <=' => $day . ' 23:59:59'])
            ->execute()->fetchAll('assoc');
        if ($row->operation_id !== null || ($procedures && !in_array(null, array_column($procedures, 'operation_id'), true))) {
            throw new ApiProblemException('Sản phẩm cần công đoạn. Chưa có danh mục C07_Operation đã xác nhận.', 422);
        }
        foreach (['amount1', 'amount2', 'bonus_plan'] as $field) {
            $row->set($field, null);
        }
    }
}
