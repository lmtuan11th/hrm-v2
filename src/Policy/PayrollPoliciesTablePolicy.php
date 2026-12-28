<?php
declare(strict_types=1);

namespace App\Policy;

class PayrollPoliciesTablePolicy extends PayrollConfirmationPolicy
{
    /** Keep permissions independent of other payroll resources. */
    protected function getPermissionPrefix(): string
    {
        return 'payroll_policies';
    }
}
