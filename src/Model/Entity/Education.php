<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Education extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'order_no' => true,
        'education_name' => true,
        'graduation_id' => true,
        'description' => true,
    ];
}
