<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeUsualAllowance extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'usual_allowance_id' => true,
        'amount' => true,
        'amount_currency_id' => true,
        'date_start' => true,
        'date_end' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
