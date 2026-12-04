<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Roster extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'date_start' => true,
        'date_end' => true,
        'roster_type' => true,
        'mon_shift_id' => true,
        'tue_shift_id' => true,
        'wed_shift_id' => true,
        'thu_shift_id' => true,
        'fri_shift_id' => true,
        'sat_shift_id' => true,
        'sun_shift_id' => true,
        'status' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
