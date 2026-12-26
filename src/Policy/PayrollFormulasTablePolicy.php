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

    /** A trial needs both view and execution permissions. */
    public function canTest(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payroll_formulas.test');
    }
}
