<?php
declare(strict_types=1);

namespace App\Policy;

class DutyCreditRulesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'duty_credit_rules';
    }
}
