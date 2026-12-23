<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ProductGroupType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'product_group_type_name' => true,
        'product_group_type' => true,
        'formula_work_day' => true,
        'formula_amount' => true,
        'formula_amount2' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
