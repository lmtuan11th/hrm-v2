<?php
declare(strict_types=1);

namespace App\Policy;

class OvertimesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'overtimes';
    }
}
