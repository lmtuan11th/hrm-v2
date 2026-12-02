<?php
declare(strict_types=1);

namespace App\Policy;

class PositionsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'positions';
    }
}
