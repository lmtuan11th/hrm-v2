<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LeaveDay extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'duration_type' => true,
        'status' => true,
        'feedback_comment' => true,
        'reject_comment' => true,
        'description' => true,
        'employee_id' => true,
        'current_approve_by' => true,
        'next_approve_by' => true,
        'leave_type_id' => true,
        'date_start' => true,
        'date_end' => true,
        'date_inform' => true,
        'is_feedback' => true,
        'is_send_mail' => true,
        'is_document_ins' => true,
        'is_pregnant' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
