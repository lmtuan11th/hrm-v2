<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

abstract class PayrollProductPolicy extends CrudTablePolicy
{
    /** Scope expansion is independent of the permission for the requested action. */
    public function canScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, $this->getPermissionPrefix() . '.scope_all');
    }

    /** Only the authorized grid and detail endpoints expose product records. */
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return false;
    }
}
