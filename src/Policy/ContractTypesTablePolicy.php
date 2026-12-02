<?php
declare(strict_types=1);

namespace App\Policy;

class ContractTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'contract_types';
    }
}
