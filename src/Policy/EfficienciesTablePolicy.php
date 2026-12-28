<?php
declare(strict_types=1);

namespace App\Policy;

class EfficienciesTablePolicy extends PayrollProductPolicy
{
    /** Use the permission namespace of this screen. */
    protected function getPermissionPrefix(): string
    {
        return 'efficiencies';
    }
}
