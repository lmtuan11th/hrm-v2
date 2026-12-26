<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeUnusualAllowance extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'unusual_allowance_id' => true,
        'amount' => true,
        'amount_currency_id' => true,
        'date_start' => true,
        'date_end' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
