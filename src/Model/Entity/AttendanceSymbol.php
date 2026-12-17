<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttendanceSymbol extends Entity
{
    protected array $_accessible = [
        'rule_key' => true,
        'code' => true,
        'label' => true,
        'category' => true,
        'work_days' => true,
        'leave_days' => true,
        'holiday_days' => true,
        'holiday_work_days' => true,
        'sort_order' => true,
        'date_effective' => true,
        'date_expiry' => true,
        'description' => true,
        '*' => false,
    ];
}
