<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\PayrollFormula;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\Payroll\PayrollFormulaEngine;
use App\Service\Payroll\PayrollFormulaRegistry;
use App\Service\Payroll\PayrollFormulaService;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\Validation\Validator;
use InvalidArgumentException;

class PayrollFormulasTable extends PayrollCatalogTable
{
    public const WRITE_FIELDS = PayrollFormula::WRITE_FIELDS;
    protected const CODE_SCOPE = [];
    protected const DEFAULT_SORT = 'order_no';
    protected const DEFAULT_DIRECTION = 'ASC';
    protected const NAME_FIELD = 'formula_name';
    protected const TEXT_FIELDS = [
        'code' => 32,
        'formula_name' => 500,
        'formula_type' => 32,
        'formula' => 1000,
        'statistic_type' => 32,
        'description' => 1000,
    ];
    protected const BOOLEAN_FIELDS = [
        'is_all_payroll_group', 'payslip_is_visible', 'payslip_is_bold', 'is_get_back', 'is_save_payroll', 'is_bonus',
    ];
    protected const FILTER_FIELDS = [
        'payroll_group_id' => 'reference',
        'code' => 'text',
        'formula_name' => 'text',
        'formula_type' => 'text',
        'is_all_payroll_group' => 'boolean',
        'is_save_payroll' => 'boolean',
        'is_bonus' => 'boolean',
    ];
    protected const REFERENCES = ['payroll_group_id' => ['PayrollGroups', 'payroll_group_name']];
    protected const USED_BY = ['payslip_visibilities' => 'formula_id'];

    /** Reuse the payroll catalog transaction, reference checks and audit fields. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('payroll_formulas');
        $this->setPrimaryKey('id');
        $this->setDisplayField('formula_name');
        $this->belongsTo('PayrollGroups', ['foreignKey' => 'payroll_group_id']);
    }

    /** Check schema limits and required fields before inspecting the merged configuration. */
    public function validationDefault(Validator $validator): Validator
    {
        parent::validationDefault($validator);
        foreach (['formula_type', 'formula'] as $field) {
            $validator->requirePresence($field, 'create')->notEmptyString($field, 'Vui lòng nhập thông tin công thức.');
        }
        $validator->inList('formula_type', PayrollFormulaEngine::TYPES, 'Kiểu kết quả không hợp lệ.');
        Rules::integer($validator, 'order_no', 0, 2147483647, true);
        Rules::integer($validator, 'month_get_back', 1, 2147483647);
        Rules::integer($validator, 'payslip_order_no', 0, 2147483647);
        Rules::integer($validator, 'payslip_tab_index', 0, 2147483647);
        $validator->requirePresence('is_all_payroll_group', 'create')->notEmptyString('is_all_payroll_group');

        return $validator;
    }

    /** Keep historical group labels while displaying common formulas explicitly. */
    protected function formatRow(array $row): array
    {
        $row = parent::formatRow($row);
        if ($row['is_all_payroll_group']) {
            $row['payroll_group_id_label'] = 'Tất cả nhóm';
        }

        return $row;
    }

    /** Use the configured order when no grid sorting has been requested. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        if ($filters['formula_type'] !== '' && !in_array($filters['formula_type'], PayrollFormulaEngine::TYPES, true)) {
            throw new ApiProblemException('Kiểu kết quả không hợp lệ.', 422);
        }

        return parent::findFiltered($query, $filters);
    }

    /** Only expose configuration data, never employee or stored payroll values. */
    public function configuration(): array
    {
        return $this->find('visible')->select(['id', ...array_keys(self::WRITE_FIELDS)])
            ->useWriteRole()->disableHydration()->all()->toList();
    }

    /** Validate a proposed row against all formulas inside the payroll write lock. */
    protected function guardUpdate(EntityInterface $row): void
    {
        $this->proposed($row);
    }

    /** Reject removal if it breaks an expression or an earlier-period reference. */
    protected function guardDelete(EntityInterface $row): void
    {
        $this->proposed($row, true);
    }

    /** Use the same merged, validated snapshot for a draft and for saving. */
    public function proposed(EntityInterface $row, bool $delete = false): array
    {
        $rows = [];
        foreach ($this->configuration() as $saved) {
            if ($saved['id'] !== $row->get('id')) {
                $rows[] = $saved;
            }
        }
        if (!$delete) {
            $candidate = $row->extract(array_keys(self::WRITE_FIELDS));
            $group = $candidate['payroll_group_id'];
            if (
                $group !== null && !$this->getAssociation('PayrollGroups')->getTarget()->find('visible')
                ->where(['id' => $group])->useWriteRole()->count()
            ) {
                throw new ApiProblemException('Nhóm lương không tồn tại hoặc đã bị xóa.', 422);
            }
            $rows[] = $candidate;
        }
        try {
            (new PayrollFormulaService(new PayrollFormulaRegistry($this->getConnection())))->checkAll($rows);
        } catch (InvalidArgumentException $e) {
            throw new ApiProblemException($e->getMessage(), $delete || !$row->isNew() ? 409 : 422);
        }

        return $rows;
    }
}
