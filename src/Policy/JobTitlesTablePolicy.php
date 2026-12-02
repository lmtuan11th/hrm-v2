<?php
declare(strict_types=1);

namespace App\Policy;

class JobTitlesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'job_titles';
    }
}
