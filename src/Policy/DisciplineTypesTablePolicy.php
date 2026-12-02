<?php
declare(strict_types=1);

namespace App\Policy;

class DisciplineTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'discipline_types';
    }
}
