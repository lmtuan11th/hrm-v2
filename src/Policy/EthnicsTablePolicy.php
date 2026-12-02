<?php
declare(strict_types=1);

namespace App\Policy;

class EthnicsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'ethnics';
    }
}
