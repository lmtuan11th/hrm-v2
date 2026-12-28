<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ProductBonusRate extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'org_structure_id' => true,
        'product_id' => true,
        'revision_no' => true,
        'quantity' => true,
        'total_unit_price' => true,
        'bonus_plan' => true,
        'date_effective' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
