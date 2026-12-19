<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class OvertimeType extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'overtime_type_name' => true,
        'overtime_type' => true,
        'overtime_rate' => true,
        'payment_type' => true,
        'cash_rate' => true,
        'compensatory_rate' => true,
        'tax_rate' => true,
        'description' => true,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
