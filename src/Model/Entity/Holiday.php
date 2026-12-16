<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Holiday extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'holiday_name' => true,
        'holiday_type' => true,
        'country_id' => true,
        'holiday_date' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
