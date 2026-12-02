<?php
declare(strict_types=1);

namespace App\Policy;

class RegionsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'regions';
    }
}
