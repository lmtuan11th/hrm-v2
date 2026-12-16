<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class WorkHistory extends Entity
{
    public const FIELDS = [
        'code' => true,
        'employee_id' => true,
        'employee_type_id' => true,
        'employee_level_id' => true,
        'employee_group_id' => true,
        'org_structure_id' => true,
        'location_id' => true,
        'job_title_id' => true,
        'position_id' => true,
        'direct_supervisor_id' => true,
        'senior_manager_id' => true,
        'payroll_table_id' => true,
        'payroll_group_id' => true,
        'att_grade_type_id' => true,
        'cost_center_id' => true,
        'labor_form_id' => true,
        'labor_type_id' => true,
        'job_rotation_type' => true,
        'date_effective' => true,
        'date_expiry' => true,
        'date_quit' => true,
        'reason_resign_id' => true,
        'other_reason_resign' => true,
        'description' => true,
    ];

    protected array $_accessible = self::FIELDS;
}
