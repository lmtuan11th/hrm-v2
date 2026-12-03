<?php
declare(strict_types=1);

namespace App\Policy;

class AttGradesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'att_grades';
    }
}
