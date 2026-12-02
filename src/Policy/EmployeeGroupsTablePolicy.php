<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeeGroupsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_groups';
    }
}
