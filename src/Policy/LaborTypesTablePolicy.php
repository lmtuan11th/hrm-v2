<?php
declare(strict_types=1);

namespace App\Policy;

class LaborTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'labor_types';
    }
}
