<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class PayrollFormulasTablePolicy extends CrudTablePolicy
{
    /** Use the permission namespace of this screen. */
    protected function getPermissionPrefix(): string
    {
        return 'payroll_formulas';
    }

    /** Export requires both access to the list and an explicit export grant. */
    public function canExport(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payroll_formulas.export');
    }

    /** The context report has independent access to payroll inputs. */
    public function canViewContext(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_contexts.view');
    }

    /** The detail includes sensitive allowance and salary histories. */
    public function canDetailContext(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewContext($identity, $table) && $this->check($identity, 'payroll_contexts.detail');
    }

    /** Exporting requires list access and a separate grant. */
    public function canExportContext(IdentityInterface $identity, Table $table): bool
    {
        return $this->canViewContext($identity, $table) && $this->check($identity, 'payroll_contexts.export');
    }

    /** Only explicitly authorized users can cross the linked department boundary. */
    public function canContextScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payroll_contexts.scope_all');
    }

    /** A trial needs both view and execution permissions. */
    public function canTest(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payroll_formulas.test');
    }
}
