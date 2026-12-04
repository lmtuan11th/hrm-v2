<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class EmployeeDutiesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'employee_duties';
    }

    public function canSubmit(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'employee_duties.submit');
    }

    public function canApprove(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'employee_duties.approve');
    }

    public function canReject(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'employee_duties.reject');
    }

    public function canCancel(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'employee_duties.cancel');
    }
}
