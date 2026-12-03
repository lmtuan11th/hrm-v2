<?php
declare(strict_types=1);

namespace App\Policy;

class OrgStructuresTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'org_structures';
    }
}
