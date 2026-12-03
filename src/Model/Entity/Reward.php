<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Reward extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'reward_no' => true,
        'employee_id' => true,
        'reward_type_id' => true,
        'department_submit' => true,
        'date_issued' => true,
        'date_effective' => true,
        'date_expiry' => true,
        'reward_reason' => true,
        'reward_material' => true,
        'reward_value' => true,
        'description' => true,
    ];
    protected array $_hidden = ['file_attached'];
}
