<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class PayrollsTablePolicy extends BasePolicy
{
    /** Grant only the monthly payroll report and its filtered lookup. */
    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payrolls.view');
    }

    /** Stored details have a separate grant. */
    public function canDetail(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.detail');
    }

    /** Preview exposes inputs, formulas and calculated amounts. */
    public function canPreview(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'payrolls.preview');
    }

    /** Initial creation requires the user to have access to preview. */
    public function canCalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPreview($identity, $table) && $this->check($identity, 'payrolls.calculate');
    }

    /** A draft replacement requires an explicit grant independent of creation. */
    public function canRecalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPreview($identity, $table) && $this->check($identity, 'payrolls.recalculate');
    }

    /** Access outside the actor's department tree is opt-in. */
    public function canScopeAll(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'payrolls.scope_all');
    }
}
