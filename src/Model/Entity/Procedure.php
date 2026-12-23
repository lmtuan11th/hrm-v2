<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Procedure extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'product_id' => true,
        'unit_price' => true,
        'unit_price_currency_id' => true,
        'bonus_plan' => true,
        'formula_price' => true,
        'formula_amount1' => true,
        'date_effective' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
