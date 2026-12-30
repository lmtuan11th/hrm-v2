<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class ContractsTablePolicy extends CrudTablePolicy
{
    public function canPrint(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table) && $this->check($identity, 'contracts.print');
    }

    protected function getPermissionPrefix(): string
    {
        return 'contracts';
    }
}
