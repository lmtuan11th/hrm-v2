<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Religion extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'order_number' => true,
        'religion_name' => true,
        'description' => true,
    ];
}
