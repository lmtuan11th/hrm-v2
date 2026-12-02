<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeLevel extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_level_name' => true,
        'description' => true,
        'salary_range_from' => true,
        'salary_range_to' => true,
        'bonus_rate' => true,
    ];
}
