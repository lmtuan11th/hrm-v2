<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

abstract class ProductCalculationPolicy extends PayrollProductPolicy
{
    /** Preview exposes source data only within the permitted unit. */
    public function canPreview(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, $this->getPermissionPrefix() . '.preview');
    }

    /** Writing requires an additional grant. */
    public function canCalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPreview($identity, $table)
            && $this->check($identity, $this->getPermissionPrefix() . '.calculate');
    }
}
