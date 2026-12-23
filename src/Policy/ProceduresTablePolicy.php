<?php
declare(strict_types=1);

namespace App\Policy;

class ProceduresTablePolicy extends CrudTablePolicy
{
    /** Permission namespace for this independent catalog. */
    protected function getPermissionPrefix(): string
    {
        return 'procedures';
    }
}
