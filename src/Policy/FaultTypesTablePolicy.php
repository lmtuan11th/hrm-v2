<?php
declare(strict_types=1);

namespace App\Policy;

class FaultTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'fault_types';
    }
}
