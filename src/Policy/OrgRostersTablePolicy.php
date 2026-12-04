<?php
declare(strict_types=1);

namespace App\Policy;

class OrgRostersTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'org_rosters';
    }
}
