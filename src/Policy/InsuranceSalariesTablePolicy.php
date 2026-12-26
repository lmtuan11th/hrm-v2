<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class InsuranceSalariesTablePolicy extends CrudTablePolicy
{
    /** Use the permission namespace of this screen. */
    protected function getPermissionPrefix(): string
    {
        return 'insurance_salaries';
    }

    /** Export requires both access to the list and an explicit export grant. */
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'insurance_salaries.export');
    }

    /** Access outside the actor's organization tree requires a separate grant. */
    public function canScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'insurance_salaries.scope_all');
    }
}
