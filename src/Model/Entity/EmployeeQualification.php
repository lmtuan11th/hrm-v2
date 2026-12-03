<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeQualification extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_id' => true,
        'graduation_id' => true,
        'subject' => true,
        'academy' => true,
        'grade' => true,
        'year' => true,
        'description' => true,
    ];
}
