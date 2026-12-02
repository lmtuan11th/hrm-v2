<?php
declare(strict_types=1);

namespace App\Policy;

class ReasonResignsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'reason_resigns';
    }
}
