<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class RewardType extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'reward_type_name' => true,
        'description' => true,
    ];
}
