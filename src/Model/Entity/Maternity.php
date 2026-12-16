<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Maternity extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'date_start' => true,
        'date_end' => true,
        'date_end_real' => true,
        'is_pregnant' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
