<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Service\ContractInputService;
use Cake\ORM\Entity;

class AppendixContract extends Entity
{
    public const WRITE_FIELDS = [
        'code' => true,
        'work_history_id' => true,
        'appendix_contract_type_id' => true,
        'date_effect' => true,
        'date_end' => true,
        'date_signed' => true,
        'employee_signed_id' => true,
        'description' => true,
        'file_attached' => true,
        ...ContractInputService::SALARY_FIELDS,
        ...ContractInputService::CURRENCY_FIELDS,
    ];

    protected array $_accessible = self::WRITE_FIELDS;
}
