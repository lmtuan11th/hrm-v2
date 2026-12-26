<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Service\AttendanceConfigurationRules as Rules;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;

/** Employee allowance intervals share the salary access scope, audit and transaction lock. */
abstract class EmployeeAllowanceTable extends SalaryHistoryTable
{
    protected const EFFECTIVE_FIELD = 'date_start';
    protected const DATE_FIELDS = ['date_start', 'date_end'];
    protected const REQUIRED_DATES = ['date_start'];
    protected const AMOUNT_FIELD = 'amount';
    protected const DECIMAL_FIELDS = ['amount'];
    protected const CODE_SCOPE = [];

    /** Register the common currency reference for both allowance types. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setPrimaryKey('id');
        $this->setDisplayField('date_start');
        $this->belongsTo('Currencies', ['foreignKey' => 'amount_currency_id']);
    }

    /** Include every interval intersecting the requested days, including open-ended rows. */
    protected function applyDateFilters(SelectQuery $query, string $from, string $to): void
    {
        Rules::filterDateRange(
            $query,
            $this->aliasField('date_start'),
            $from,
            $to,
            $this->aliasField('date_end'),
        );
    }

    /** Validate the merged dates on partial edits and lock candidates for this employee and type. */
    protected function candidates(EntityInterface $row, string $typeField): SelectQuery
    {
        $start = $row->get('date_start');
        $end = $row->get('date_end');
        if ($end !== null && $end < $start) {
            throw new ApiProblemException('Ngày kết thúc phải từ ngày bắt đầu trở đi.', 422);
        }
        $query = $this->find()->select(['id'])->where([
            'employee_id' => $row->get('employee_id'),
            $typeField => $row->get($typeField),
            'is_deleted' => 0,
        ]);
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->get('id')]);
        }

        return Rules::locked($query, $this->getConnection());
    }
}
