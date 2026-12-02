<?php
declare(strict_types=1);

namespace App\Policy;

class EducationsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'educations';
    }
}
