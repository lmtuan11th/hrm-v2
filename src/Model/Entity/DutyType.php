<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DutyType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'duty_type_name' => true,
        'legacy_value' => true,
        'is_active' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
