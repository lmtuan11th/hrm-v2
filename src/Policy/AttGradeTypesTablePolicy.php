<?php
declare(strict_types=1);

namespace App\Policy;

class AttGradeTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'att_grade_types';
    }
}
