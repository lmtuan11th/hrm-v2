<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttendanceItem extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'attendance_id' => true,
        'attendance_date' => true,
        'workday_type' => true,
        'first_time_in' => true,
        'last_time_out' => true,
        'break_time_start' => true,
        'break_time_end' => true,
        'shift_id' => true,
        'late_min' => true,
        'early_min' => true,
        'late_min_round' => true,
        'early_min_round' => true,
        'work_hours' => true,
        'un_paid_leave_hours' => true,
        'paid_leave_hours' => true,
        'work_paid_hours' => true,
        'night_shift_hours' => true,
        'weekend_hours' => true,
        'weekend_night_hours' => true,
        'holiday_hours' => true,
        'holiday_night_hours' => true,
        'is_holiday' => true,
        'late_early_count' => true,
        'leave_type_id1' => true,
        'leave_type_id2' => true,
        'leave_type_id3' => true,
        'leave_hours1' => true,
        'leave_hours2' => true,
        'leave_hours3' => true,
        'overtime_type_id1' => true,
        'overtime_type_id2' => true,
        'overtime_type_id3' => true,
        'overtime_type_id4' => true,
        'overtime_hours1' => true,
        'overtime_hours2' => true,
        'overtime_hours3' => true,
        'overtime_hours4' => true,
        'pregnancy_hours' => true,
        'description' => true,
        'created_by' => true,
        'modified_by' => true,
        'created' => true,
        'modified' => true,
        'is_deleted' => true,
    ];
}
