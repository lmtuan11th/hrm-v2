<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class UnusualAllowance extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'unusual_allowance_name' => true,
        'allowance_type' => true,
        'is_add_to_hourly_rate' => true,
        'is_charge_pit' => true,
        'formula_pit' => true,
        'formula' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
