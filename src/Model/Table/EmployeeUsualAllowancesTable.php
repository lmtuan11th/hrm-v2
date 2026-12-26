<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeUsualAllowance;
use Cake\Datasource\EntityInterface;
use Cake\ORM\Query\SelectQuery;
use DateTimeImmutable;

class EmployeeUsualAllowancesTable extends EmployeeAllowanceTable
{
    public const WRITE_FIELDS = EmployeeUsualAllowance::WRITE_FIELDS;
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'],
        'usual_allowance_id' => ['UsualAllowances', 'usual_allowance_name'],
        'amount_currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const REQUIRED_REFERENCES = ['employee_id', 'usual_allowance_id', 'amount_currency_id'];
    protected const FILTER_FIELDS = [
        'employee_id' => 'reference',
        'usual_allowance_id' => 'reference',
        'date_from' => 'date',
        'date_to' => 'date',
    ];
    public const STATUSES = [
        'future' => 'Chưa hiệu lực',
        'active' => 'Đang hiệu lực',
        'expired' => 'Hết hiệu lực',
    ];

    /** Link the existing allowance catalog. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_usual_allowances');
        $this->belongsTo('UsualAllowances', ['foreignKey' => 'usual_allowance_id']);
    }

    /** Inclusive intervals cannot overlap for the same employee and allowance type. */
    protected function checkHistory(EntityInterface $row): void
    {
        $query = $this->candidates($row, 'usual_allowance_id')->where(['OR' => [
            'EmployeeUsualAllowances.date_end IS' => null,
            'EmployeeUsualAllowances.date_end >=' => $row->get('date_start')->format('Y-m-d 00:00:00'),
        ]]);
        if ($row->get('date_end') !== null) {
            $query->where(['EmployeeUsualAllowances.date_start <=' => $row->get('date_end')->format('Y-m-d 23:59:59')]);
        }
        if ($query->first() !== null) {
            throw new ApiProblemException('Khoảng hiệu lực trùng với phụ cấp cùng loại của nhân viên.', 409);
        }
    }

    /** The effective status is computed for the application day and is never persisted. */
    public function queryFields(): array
    {
        return [...parent::queryFields(), 'status'];
    }

    /** Filter by the same day boundaries used to display the status. */
    public function findFiltered(SelectQuery $query, array $filters): SelectQuery
    {
        parent::findFiltered($query, $filters);
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $status = $filters['status'];
        if ($status !== '') {
            $query->where(match ($status) {
                'future' => ['EmployeeUsualAllowances.date_start >' => $today . ' 23:59:59'],
                'expired' => ['EmployeeUsualAllowances.date_end <' => $today . ' 00:00:00'],
                'active' => [
                    'EmployeeUsualAllowances.date_start <=' => $today . ' 23:59:59',
                    'OR' => [
                        'EmployeeUsualAllowances.date_end IS' => null,
                        'EmployeeUsualAllowances.date_end >=' => $today . ' 00:00:00',
                    ],
                ],
                default => throw new ApiProblemException('Trạng thái hiệu lực không hợp lệ.', 422),
            });
        }

        return $query;
    }

    /** Allow jqxGrid to sort by the calculated state. */
    protected function extraSorts(): array
    {
        return parent::extraSorts() + ['status' => 'status'];
    }

    /** Project the computed state for the grid, detail and Excel. */
    protected function projection(SelectQuery $query, bool $list = false): SelectQuery
    {
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $status = $query->expr()->case()
            ->when(['EmployeeUsualAllowances.date_start >' => $today . ' 23:59:59'])->then('future')
            ->when(['EmployeeUsualAllowances.date_end <' => $today . ' 00:00:00'])->then('expired')
            ->else('active');

        return parent::projection($query, $list)->select(['status' => $status]);
    }

    /** Supply the localized status to the grid and export. */
    protected function formatRow(array $row): array
    {
        $row['status'] = self::STATUSES[$row['status']];

        return parent::formatRow($row);
    }
}
