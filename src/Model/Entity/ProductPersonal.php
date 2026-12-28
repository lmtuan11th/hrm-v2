<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ProductPersonal extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'work_date' => true,
        'org_structure_id' => true,
        'product_id' => true,
        'revision_no' => true,
        'quantity' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
