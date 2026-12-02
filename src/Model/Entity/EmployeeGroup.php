<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeGroup extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_group_name' => true,
        'description' => true,
    ];
}
