<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeDuty extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'duty_date' => true,
        'duty_type_id' => true,
        'duty_policy_id' => true,
        'night_shift_id' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
