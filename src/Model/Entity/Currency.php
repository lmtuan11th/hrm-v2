<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Currency extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'currency_name' => true,
        'is_default' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
