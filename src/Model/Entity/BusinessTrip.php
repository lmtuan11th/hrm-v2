<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class BusinessTrip extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'business_trip_name' => true,
        'business_type' => true,
        'proposed_by' => true,
        'country_id' => true,
        'province_id' => true,
        'district_id' => true,
        'ward_id' => true,
        'address' => true,
        'inviter' => true,
        'date_from_plan' => true,
        'date_end_plan' => true,
        'date_start_actual' => true,
        'date_end_actual' => true,
        'total_business_cost' => true,
        'currency_id' => true,
        'is_required_visa' => true,
        'date_issued' => true,
        'date_expiry' => true,
        'is_send_mail' => true,
        'next_approve_by' => true,
        'feedback_comment' => true,
        'reject_comment' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
