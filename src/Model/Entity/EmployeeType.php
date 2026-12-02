<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeType extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_type_name' => true,
        'bonus_rate' => true,
        'description' => true,
    ];
}
