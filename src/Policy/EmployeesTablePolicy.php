<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class EmployeesTablePolicy extends CrudTablePolicy
{
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'employees.export');
    }

    protected function getPermissionPrefix(): string
    {
        return 'employees';
    }
}
