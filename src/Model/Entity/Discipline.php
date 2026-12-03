<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Discipline extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'discipline_no' => true,
        'employee_id' => true,
        'discipline_type_id' => true,
        'fault_type_id' => true,
        'employee_signed_id' => true,
        'discipline_level' => true,
        'date_violation' => true,
        'date_review' => true,
        'date_issued' => true,
        'date_start' => true,
        'date_end' => true,
        'discipline_reason' => true,
        'description_fault' => true,
        'discipline_value' => true,
        'description' => true,
    ];
    protected array $_hidden = ['file_attached'];
}
