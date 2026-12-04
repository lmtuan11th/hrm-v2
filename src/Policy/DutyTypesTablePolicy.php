<?php
declare(strict_types=1);

namespace App\Policy;

class DutyTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'duty_types';
    }
}
