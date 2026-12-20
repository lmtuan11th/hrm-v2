<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DutyPolicy extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'policy_name' => true,
        'org_structure_id' => true,
        'att_grade_type_id' => true,
        'date_effective' => true,
        'is_active' => true,
        'morning_start' => true,
        'morning_end' => true,
        'afternoon_start' => true,
        'afternoon_end' => true,
        'night_start' => true,
        'night_end' => true,
        'night_end_next_day' => true,
        'requires_attendance_log' => true,
        'auto_suggest_rest' => true,
        'default_rest_type' => true,
        'overtime_handling' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
