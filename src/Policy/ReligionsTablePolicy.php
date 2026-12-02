<?php
declare(strict_types=1);

namespace App\Policy;

class ReligionsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'religions';
    }
}
