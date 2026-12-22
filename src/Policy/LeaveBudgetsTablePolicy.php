<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class LeaveBudgetsTablePolicy extends CrudTablePolicy
{
    /** All grants are for the dedicated annual leave module. */
    protected function getPermissionPrefix(): string
    {
        return 'leave_budgets';
    }

    /** The analysis grant includes preview and controlled persistence. */
    public function canAnalyse(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'leave_budgets.analyse');
    }

    /** Both new and existing manual carry rows use the edit grant. */
    public function canEdit(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && parent::canEdit($identity, $table);
    }

    /** Export requires access to employee balances. */
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'leave_budgets.export');
    }
}
