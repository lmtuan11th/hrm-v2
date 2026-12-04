<?php
declare(strict_types=1);

namespace App\Policy;

class RostersTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'rosters';
    }
}
