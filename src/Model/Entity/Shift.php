<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Shift extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'shift_name' => true,
        'statistic_code' => true,
        'work_hours' => true,
        'paid_hours' => true,
        'description' => true,
        'time_start' => true,
        'time_end' => true,
        'before_hours' => true,
        'after_hours' => true,
        'break_time_start' => true,
        'break_time_end' => true,
        'night_shift_start' => true,
        'night_shift_end' => true,
        'is_night_shift' => true,
        'first_half_as_full' => true,
        'pregnancy_type' => true,
        'pregnancy_priority' => true,
        'color_shift' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
