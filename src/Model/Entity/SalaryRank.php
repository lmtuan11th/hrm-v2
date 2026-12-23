<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class SalaryRank extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'salary_rank_name' => true,
        'increase_year' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
