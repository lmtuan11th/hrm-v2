<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttGrade extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'att_grade_type_id' => true,
        'date_effective' => true,
        'code' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
