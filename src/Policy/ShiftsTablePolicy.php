<?php
declare(strict_types=1);

namespace App\Policy;

class ShiftsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'shifts';
    }
}
