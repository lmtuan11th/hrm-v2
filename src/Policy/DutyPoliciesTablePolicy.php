<?php
declare(strict_types=1);

namespace App\Policy;

class DutyPoliciesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'duty_policies';
    }
}
