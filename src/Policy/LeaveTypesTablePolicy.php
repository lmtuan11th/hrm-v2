<?php
declare(strict_types=1);

namespace App\Policy;

class LeaveTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'leave_types';
    }
}
