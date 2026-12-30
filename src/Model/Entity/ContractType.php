<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ContractType extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'contract_type_name' => true,
        'contract_type' => true,
        'duration_month' => true,
        'is_social_ins' => true,
        'is_health_ins' => true,
        'is_un_employ_ins' => true,
        'next_contract_id' => true,
        'day_expire_warning' => true,
        'description' => true,
        'print_template_key' => true,
    ];
}
