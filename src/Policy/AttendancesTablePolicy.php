<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class AttendancesTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'attendances';
    }

    public function canCalculate(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'attendances.calculate');
    }
}
