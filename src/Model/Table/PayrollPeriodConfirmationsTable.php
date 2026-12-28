<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollPeriodConfirmation;
use App\Service\Payroll\PayrollPolicyRules;
use Cake\Datasource\EntityInterface;
use InvalidArgumentException;

class PayrollPeriodConfirmationsTable extends PayrollEmployeeRecordTable
{
    public const WRITE_FIELDS = PayrollPeriodConfirmation::WRITE_FIELDS;
    protected const DATE_FIELDS = ['payroll_month', 'payment_date'];
    protected const REQUIRED_DATES = ['payroll_month', 'payment_date'];
    protected const EFFECTIVE_FIELD = 'payroll_month';
    protected const TEXT_FIELDS = ['conditions_json' => 32000, 'deduction_refs_json' => 32000];
    protected const REQUIRED_TEXT = ['conditions_json', 'deduction_refs_json'];

    /** The database key also covers soft-deleted rows, so keep one editable record per employee and month. */
    protected function checkHistory(EntityInterface $row): void
    {
        $query = $this->find()->where(['employee_id' => $row->employee_id,
            'payroll_month' => $row->payroll_month->format('Y-m-d')])->useWriteRole();
        if (!$row->isNew()) {
            $query->where(['id !=' => $row->id]);
        }
        if ($query->first()) {
            throw new InvalidArgumentException('Đã có xác nhận cho nhân viên và kỳ lương này.');
        }
    }

    /** Verify the exact original allowance references rather than accepting amounts from the client. */
    protected function validateRecord(EntityInterface $row): void
    {
        $month = $row->payroll_month->format('Y-m-d');
        $end = $row->payroll_month->format('Y-m-t');
        if (substr($month, -2) !== '01' || $row->payment_date < $row->payroll_month) {
            throw new InvalidArgumentException('Chọn ngày đầu tháng lương và ngày chi trả hợp lệ.');
        }
        $conditions = PayrollPolicyRules::conditions($row->conditions_json);
        $days = $conditions['basis_date'];
        foreach (is_array($days) ? $days : [$days] as $day) {
            if ($day !== null && ($day < $month || $day > $end)) {
                throw new InvalidArgumentException('Ngày chọn lương bảo hiểm ngoài kỳ.');
            }
        }
        $ids = PayrollPolicyRules::references($row->deduction_refs_json);
        if ($ids) {
            $query = $this->getConnection()->selectQuery()->from('employee_unusual_allowances')
                ->select('id')->where(['employee_id' => $row->employee_id, 'id IN' => $ids, 'is_deleted' => 0,
                    'date_start >=' => $month, 'date_end <=' => $end . ' 23:59:59'])->useWriteRole();
            if (count($query->execute()->fetchAll('assoc')) !== count($ids)) {
                throw new InvalidArgumentException('Khoản phát sinh không thuộc nhân viên hoặc kỳ lương.');
            }
        }
    }
}
