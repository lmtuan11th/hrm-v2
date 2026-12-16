<?php
declare(strict_types=1);

namespace App\Policy;

class PregnanciesTablePolicy extends CrudTablePolicy
{
    /** Scope access independently of Employees and attendance calculation. */
    protected function getPermissionPrefix(): string
    {
        return 'pregnancies';
    }
}
