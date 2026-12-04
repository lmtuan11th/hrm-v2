<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class WorkdaysTablePolicy extends BasePolicy
{
    public function canIndex(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table);
    }

    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'attendances.calculate');
    }

    public function canAnalyse(IdentityInterface $identity, Table $table): bool
    {
        return $this->canView($identity, $table);
    }
}
