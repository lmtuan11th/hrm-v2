<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Service\ContractInputService;
use Cake\ORM\Entity;

class Contract extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'employee_id' => true,
        'work_history_id' => true,
        'contract_no' => true,
        'contract_type_id' => true,
        'date_signed' => true,
        'date_start' => true,
        'date_end' => true,
        'employee_signed_id' => true,
        'status' => true,
        'description' => true,
        'file_attached' => true,
        ...ContractInputService::SALARY_FIELDS,
        ...ContractInputService::CURRENCY_FIELDS,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
