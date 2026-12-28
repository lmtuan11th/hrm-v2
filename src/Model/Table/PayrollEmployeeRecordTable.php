<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;

/** Shared employee scope and confirmation rules for effective records and period confirmations. */
abstract class PayrollEmployeeRecordTable extends SalaryHistoryTable
{
    use PayrollConfirmationTrait;

    protected const CONFIRM_FIELD = 'confirmed_by';
    protected const CONFIRM_DATE = 'confirmed_at';
    protected const CONFIRM_STATUS = null;
    protected const READ_ONLY_FIELDS = ['confirmed_by', 'confirmed_at'];
    protected const REFERENCES = ['employee_id' => ['Employees', 'employee_name']];
    protected const DATE_FIELDS = ['date_effective', 'date_expiry'];
    protected const TEXT_FIELDS = [];
    protected const CODE_SCOPE = [];

    /** Search employee labels only. Sensitive identifiers and supporting documents stay out of search. */
    protected function applyKeyword(SelectQuery $query, string $pattern): void
    {
        $query->where(['OR' => [
            'SalaryEmployee.code LIKE' => $pattern, 'SalaryEmployee.employee_name LIKE' => $pattern,
        ]]);
    }

    /** Do not expose the registration key or period documents in the grid. */
    protected function listFields(): array
    {
        $private = ['dependent_key', 'conditions_json', 'deduction_refs_json'];

        return array_values(array_diff(parent::listFields(), $private));
    }

    /** Keep the actor's scope guard and enforce the effective interval of each employee record. */
    protected function checkHistory(EntityInterface $row): void
    {
        $this->checkInterval($row, ['employee_id' => $row->employee_id]);
    }
}
