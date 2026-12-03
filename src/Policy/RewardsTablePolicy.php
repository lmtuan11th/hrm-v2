<?php
declare(strict_types=1);

namespace App\Policy;

class RewardsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'rewards';
    }
}
