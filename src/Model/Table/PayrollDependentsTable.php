<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\PayrollDependent;
use Cake\Datasource\EntityInterface;
use InvalidArgumentException;

class PayrollDependentsTable extends PayrollEmployeeRecordTable
{
    public const WRITE_FIELDS = PayrollDependent::WRITE_FIELDS;
    protected const TEXT_FIELDS = ['dependent_key' => 64];
    protected const REQUIRED_TEXT = ['dependent_key'];
    protected const CONFIRM_STATUS = 'Confirmed';
    protected const READ_ONLY_FIELDS = ['status', 'confirmed_at', 'confirmed_by'];

    /** A single registration can belong to only one employee in any overlapping period. */
    protected function checkHistory(EntityInterface $row): void
    {
        $this->checkInterval($row, ['dependent_key' => $row->dependent_key]);
    }

    /** Accept only an opaque identifier supplied by the approved registration source. */
    protected function validateRecord(EntityInterface $row): void
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $row->dependent_key)) {
            throw new InvalidArgumentException('Cần mã đối tượng 64 ký tự hex, không nhập mã số thuế hoặc họ tên.');
        }
    }
}
