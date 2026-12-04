<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Workday extends Entity
{
    protected array $_accessible = [
        'employee_id' => true,
        'work_date' => true,
        'shift_id' => true,
        'status' => true,
        'workday_type' => true,
        'data_type' => true,
        'in_time' => true,
        'out_time' => true,
        'in_time_root' => true,
        'out_time_root' => true,
        'late_min' => true,
        'early_min' => true,
        'late_min_round' => true,
        'early_min_round' => true,
        'pregnancy_hours' => true,
        'weekend_hours' => true,
        'weekend_night_hours' => true,
        'holiday_hours' => true,
        'holiday_night_hours' => true,
        'leave_type_id' => true,
        'work_hours' => true,
        'is_deleted' => true,
        'created_by' => true,
        'modified_by' => true,
    ];
}
