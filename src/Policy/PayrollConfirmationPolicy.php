<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

abstract class PayrollConfirmationPolicy extends CrudTablePolicy
{
    /** Confirmation requires viewing and editing rights as well as explicit approval authority. */
    public function canConfirm(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->canEdit($identity, $table)
            && $this->check($identity, $this->getPermissionPrefix() . '.confirm');
    }

    /** Employee records use the same organization boundary as the existing salary histories. */
    public function canScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, $this->getPermissionPrefix() . '.scope_all');
    }

    /** These screens have no export endpoint. */
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return false;
    }
}
