<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class BasicSalary extends Entity
{
    public const WRITE_FIELDS = [
        'employee_id' => true,
        'date_effective' => true,
        'salary_currency_id' => true,
        'basic_salary' => true,
        'personal_rate' => true,
        'description' => true,
        'allowance_value1' => true,
        'allowance_currency_id1' => true,
        'allowance_value2' => true,
        'allowance_currency_id2' => true,
        'allowance_value3' => true,
        'allowance_currency_id3' => true,
        'allowance_value4' => true,
        'allowance_currency_id4' => true,
        'allowance_value5' => true,
        'allowance_currency_id5' => true,
        'allowance_value6' => true,
        'allowance_currency_id6' => true,
        'allowance_value7' => true,
        'allowance_currency_id7' => true,
        'allowance_value8' => true,
        'allowance_currency_id8' => true,
        'allowance_value9' => true,
        'allowance_currency_id9' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
