<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Overtime extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'duration_type' => true,
        'status' => true,
        'reason_ot' => true,
        'feedback_comment' => true,
        'reject_comment' => true,
        'description' => true,
        'employee_id' => true,
        'current_approve_by' => true,
        'next_approve_by' => true,
        'shift_id' => true,
        'overtime_type_id1' => true,
        'overtime_type_id2' => true,
        'overtime_type_id3' => true,
        'overtime_type_id4' => true,
        'work_date' => true,
        'in_time' => true,
        'out_time' => true,
        'is_feedback' => true,
        'is_send_mail' => true,
        'register_hours1' => true,
        'register_hours2' => true,
        'register_hours3' => true,
        'register_hours4' => true,
        'approved_hours' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
