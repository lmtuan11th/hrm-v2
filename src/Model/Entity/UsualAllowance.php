<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class UsualAllowance extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'usual_allowance_name' => true,
        'allowance_type' => true,
        'method_payroll_type' => true,
        'formula_pit' => true,
        'formula' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
