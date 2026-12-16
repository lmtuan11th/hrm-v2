<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class BusinessTripsTablePolicy extends CrudTablePolicy
{
    /** Scope access independently of Employees and attendance calculation. */
    protected function getPermissionPrefix(): string
    {
        return 'business_trips';
    }

    /** Only an authorized approver may activate a trip for calculation. */
    public function canApprove(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'business_trips.approve');
    }
}
