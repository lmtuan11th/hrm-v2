<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ProductGroup extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'org_structure_id' => true,
        'month_year' => true,
        'date_from' => true,
        'date_to' => true,
        'salary_budget' => true,
        'salary_budget2' => true,
        'salary_productivity' => true,
        'salary_productivity_other' => true,
        'currency_id' => true,
        'product_group_type_id' => true,
        'month_transfer' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
