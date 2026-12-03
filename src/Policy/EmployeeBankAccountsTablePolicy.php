<?php
declare(strict_types=1);

namespace App\Policy;

class EmployeeBankAccountsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_bank_accounts';
    }
}
