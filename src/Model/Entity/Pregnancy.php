<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Pregnancy extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'date_start' => true,
        'date_end' => true,
        'pregnancy_type' => true,
        'early_type' => true,
        'children_name' => true,
        'children_birthday' => true,
        'is_pregnant' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
