<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Product extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'product_name' => true,
        'product_type' => true,
        'product_style' => true,
        'design_style' => true,
        'ranges' => true,
        'unit_price' => true,
        'currency_id' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
