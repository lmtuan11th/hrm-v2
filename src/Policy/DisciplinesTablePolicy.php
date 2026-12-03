<?php
declare(strict_types=1);

namespace App\Policy;

class DisciplinesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'disciplines';
    }
}
