<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PayrollEmployeeProfile extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'contract_id' => true,
        'date_effective' => true,
        'date_expiry' => true,
        'social_insured' => true,
        'health_insured' => true,
        'unemployment_insured' => true,
        'insurance_scope' => true,
        'tax_scope' => true,
        'residency' => true,
        'withholding_method' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
