<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PayrollPolicy extends Entity
{
    public const WRITE_FIELDS = [
        'payroll_group_id' => true,
        'policy_kind' => true,
        'scope_code' => true,
        'date_effective' => true,
        'date_expiry' => true,
        'legal_reference' => true,
        'rules_json' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
