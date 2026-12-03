<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class EmployeeCertificate extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'employee_id' => true,
        'speciality' => true,
        'place_issue' => true,
        'date_issue' => true,
        'date_expired' => true,
        'is_practicing' => true,
        'description' => true,
    ];
}
