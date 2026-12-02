<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class JobTitle extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'job_title_name' => true,
        'job_title_name_en' => true,
        'job_title_name_ins' => true,
        'position_id' => true,
        'employee_type_id' => true,
        'employee_group_id' => true,
        'employee_level_id' => true,
        'labor_form_id' => true,
        'labor_type_id' => true,
        'payroll_table_id' => true,
        'payroll_group_id' => true,
        'cost_center_id' => true,
        'att_grade_type_id' => true,
        'annual_leave_days' => true,
        'bonus_rate' => true,
        'max_ins_accident' => true,
        'color_type' => true,
        'style' => true,
        'is_assign_uniform' => true,
        'probation_days' => true,
        'headcount' => true,
        'description' => true,
    ];
}
