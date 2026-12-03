<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employees';
    }
}
