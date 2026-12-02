<?php
declare(strict_types=1);

namespace App\Policy;

class RewardTypesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'reward_types';
    }
}
