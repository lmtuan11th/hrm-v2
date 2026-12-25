<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AttGradeType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'att_grade_name' => true,
        'description' => true,
        'w_from' => true,
        'w_end' => true,
        'l_from' => true,
        'l_end' => true,
        'ot_from' => true,
        'ot_end' => true,
        'w_closed' => true,
        'w_deposit' => true,
        'method_count_type' => true,
        'tracking_method_type' => true,
        'min_work_day' => true,
        'is_overtime' => true,
        'std_work_day' => true,
        'paid_work_day_formula' => true,
        'annual_leave_on_year' => true,
        'annual_seniority_year' => true,
        'annual_seniority_type' => true,
        'annual_advance_no' => true,
        'is_annual_probation' => true,
        'annual_is_advance' => true,
        'annual_leave_formula' => true,
        'shift_monday_id' => true,
        'shift_tuesday_id' => true,
        'shift_wednesday_id' => true,
        'shift_thursday_id' => true,
        'shift_friday_id' => true,
        'shift_saturday_id' => true,
        'shift_sunday_id' => true,
        'miss_in_out_leave_id' => true,
        'pregnant_leave_id' => true,
        'business_leave_id' => true,
        'holiday_leave_id' => true,
        'late_min_formular' => true,
        'early_min_formular' => true,
        'night_shift_formular' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
