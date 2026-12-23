<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class SalaryRankDetail extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'salary_rank_id' => true,
        'salary_rank_detail_name' => true,
        'amount' => true,
        'amount2' => true,
        'amount_ins' => true,
        'rate_amount' => true,
        'rate_amount_ins' => true,
        'rank_type' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
