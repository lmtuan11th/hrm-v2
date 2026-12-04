<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class OrgRoster extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'org_structure_id' => true,
        'date_effective' => true,
        'mon_shift_id1' => true,
        'tue_shift_id1' => true,
        'wed_shift_id1' => true,
        'thu_shift_id1' => true,
        'fri_shift_id1' => true,
        'sat_shift_id1' => true,
        'sun_shift_id1' => true,
        'mon_shift_id2' => true,
        'tue_shift_id2' => true,
        'wed_shift_id2' => true,
        'thu_shift_id2' => true,
        'fri_shift_id2' => true,
        'sat_shift_id2' => true,
        'sun_shift_id2' => true,
        'status' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
