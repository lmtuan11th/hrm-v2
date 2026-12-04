<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DutyRest extends Entity
{
    public const WRITE_FIELDS = [
        'employee_duty_id' => true,
        'rest_type' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
