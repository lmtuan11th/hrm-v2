<?php
declare(strict_types=1);

namespace App\Policy;

class AppContractTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'app_contract_types';
    }
}
