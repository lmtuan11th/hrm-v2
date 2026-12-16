<?php
declare(strict_types=1);

namespace App\Policy;

class WorkHistoriesTablePolicy extends CrudTablePolicy
{
    /** History permissions are independent of employee profile permissions. */
    protected function getPermissionPrefix(): string
    {
        return 'work_histories';
    }
}
