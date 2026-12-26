<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\EmployeeUnusualAllowance;
use Cake\Datasource\EntityInterface;

class EmployeeUnusualAllowancesTable extends EmployeeAllowanceTable
{
    public const WRITE_FIELDS = EmployeeUnusualAllowance::WRITE_FIELDS;
    protected const REFERENCES = [
        'employee_id' => ['Employees', 'employee_name'],
        'unusual_allowance_id' => ['UnusualAllowances', 'unusual_allowance_name'],
        'amount_currency_id' => ['Currencies', 'currency_name'],
    ];
    protected const REQUIRED_REFERENCES = ['employee_id', 'unusual_allowance_id', 'amount_currency_id'];
    protected const FILTER_FIELDS = [
        'employee_id' => 'reference',
        'unusual_allowance_id' => 'reference',
        'date_from' => 'date',
        'date_to' => 'date',
    ];
    protected const REQUIRED_DATES = ['date_start', 'date_end'];

    private bool $duplicateConfirmed = false;

    /** Link the existing allowance catalog. */
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('employee_unusual_allowances');
        $this->belongsTo('UnusualAllowances', ['foreignKey' => 'unusual_allowance_id']);
    }

    /** An explicit confirmation applies only to the current write. */
    public function confirmDuplicate(bool $confirmed): void
    {
        $this->duplicateConfirmed = $confirmed;
    }

    /** Allow overlapping events, but require confirmation of an exact repeat. */
    protected function checkHistory(EntityInterface $row): void
    {
        $query = $this->candidates($row, 'unusual_allowance_id');
        if ($this->duplicateConfirmed) {
            return;
        }
        $query->where([
            'date_start' => $row->get('date_start'),
            'date_end' => $row->get('date_end'),
            'amount' => $row->get('amount'),
            'amount_currency_id' => $row->get('amount_currency_id'),
            'description IS' => $row->get('description'),
        ]);
        if ($query->first() !== null) {
            $row->setError('amount', [
                'duplicateAllowance' => 'Đã có khoản phụ cấp giống hệt. Bạn có muốn lưu thêm một khoản độc lập?',
            ]);
        }
    }
}
