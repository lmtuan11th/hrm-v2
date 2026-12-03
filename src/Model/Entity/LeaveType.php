<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LeaveType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'name' => true,
        'leave_type' => true,
        'ins_doc_type' => true,
        'description' => true,
        'max_per_time' => true,
        'max_per_year' => true,
        'company_rate' => true,
        'insurance_rate' => true,
        'remove_holiday' => true,
        'is_not_show_portal' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
