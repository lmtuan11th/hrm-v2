<?php
declare(strict_types=1);

namespace App\Policy;

class OvertimeTypesTablePolicy extends CrudTablePolicy
{
    /** Permission namespace for the catalog. */
    protected function getPermissionPrefix(): string
    {
        return 'overtime_types';
    }
}
