<?php
declare(strict_types=1);

namespace App\Policy;

class LeaveDaysTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'leave_days';
    }
}
