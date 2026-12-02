<?php
declare(strict_types=1);

namespace App\Policy;

class GraduationsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'graduations';
    }
}
