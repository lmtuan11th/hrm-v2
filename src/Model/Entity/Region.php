<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Region extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'region_name' => true,
        'order_number' => true,
        'description' => true,
    ];
}
