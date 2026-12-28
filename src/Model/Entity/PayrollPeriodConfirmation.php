<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PayrollPeriodConfirmation extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'payroll_month' => true,
        'payment_date' => true,
        'conditions_json' => true,
        'deduction_refs_json' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
