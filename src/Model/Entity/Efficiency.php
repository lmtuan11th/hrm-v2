<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Efficiency extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'efficiency_year' => true,
        'date_from' => true,
        'date_to' => true,
        'seniority_month' => true,
        'month1' => true,
        'month2' => true,
        'month3' => true,
        'month4' => true,
        'month5' => true,
        'month6' => true,
        'month7' => true,
        'month8' => true,
        'month9' => true,
        'month10' => true,
        'month11' => true,
        'month12' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
