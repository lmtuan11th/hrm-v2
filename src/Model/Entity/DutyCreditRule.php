<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DutyCreditRule extends Entity
{
    public const WRITE_FIELDS = [
        'duty_policy_id' => true,
        'rest_type' => true,
        'worked_mask' => true,
        'target_paid_days' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
