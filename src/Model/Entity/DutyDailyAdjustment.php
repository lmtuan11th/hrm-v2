<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DutyDailyAdjustment extends Entity
{
    public const WRITE_FIELDS = [

    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
