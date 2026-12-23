<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class SalGradeType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'sal_grade_type_name' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
