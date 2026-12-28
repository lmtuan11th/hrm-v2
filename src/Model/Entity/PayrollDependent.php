<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PayrollDependent extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'dependent_key' => true,
        'date_effective' => true,
        'date_expiry' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
