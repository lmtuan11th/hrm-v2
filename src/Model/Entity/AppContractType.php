<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class AppContractType extends Entity
{
    protected array $_accessible = [
        'code' => true,
        'app_contract_type_name' => true,
        'description' => true,
    ];
}
