<?php
declare(strict_types=1);

namespace App\Policy;

class LaborFormsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'labor_forms';
    }
}
