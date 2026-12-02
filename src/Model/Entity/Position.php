<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Position extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'position_name' => true,
        'position_name_en' => true,
        'position_name_ins' => true,
        'annual_leave_days' => true,
        'is_sign_nda' => true,
        'att_grade_type_id' => true,
        'payroll_group_id' => true,
        'salary_rank_id' => true,
        'salary_rank_detail_id' => true,
        'description' => true,
    ];
}
