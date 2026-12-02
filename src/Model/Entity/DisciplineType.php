<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DisciplineType extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'discipline_type_name' => true,
        'description' => true,
    ];
}
