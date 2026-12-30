<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class AppendixContractsTablePolicy extends CrudTablePolicy
{
    public function canPrint(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table)
            && $this->check($identity, 'contracts.view')
            && $this->check($identity, 'appendix_contracts.print');
    }

    public function canPrintSalary(IdentityInterface $identity, Table $table): bool
    {
        return $this->canPrint($identity, $table) && $this->check($identity, 'basic_salaries.view');
    }

    protected function getPermissionPrefix(): string
    {
        return 'appendix_contracts';
    }
}
