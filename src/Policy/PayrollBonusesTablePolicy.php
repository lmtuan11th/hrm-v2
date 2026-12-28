<?php
declare(strict_types=1);

namespace App\Policy;

class PayrollBonusesTablePolicy extends ProductCalculationPolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'payroll_bonuses';
    }
}
