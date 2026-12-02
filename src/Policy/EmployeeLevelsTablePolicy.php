<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeeLevelsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_levels';
    }
}
