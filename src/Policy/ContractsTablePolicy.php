<?php
declare(strict_types=1);

namespace App\Policy;

class ContractsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'contracts';
    }
}
