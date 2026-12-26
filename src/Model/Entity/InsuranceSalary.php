<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class InsuranceSalary extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'date_effective' => true,
        'ins_sal_currency_id' => true,
        'insurance_salary' => true,
        'insurance_rate' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
