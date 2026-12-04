<?php
declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

class DutyRestsTablePolicy extends CrudTablePolicy
{
    protected function getPermissionPrefix(): string
    {
        return 'duty_rests';
    }

    public function canSubmit(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'duty_rests.submit');
    }

    public function canApprove(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'duty_rests.approve');
    }

    public function canReject(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'duty_rests.reject');
    }

    public function canCancel(IdentityInterface $identity, Table $table): bool
    {
        return $this->check($identity, 'duty_rests.cancel');
    }
}
