<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class SalGrade extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'date_effective' => true,
        'sal_grade_type_id' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
