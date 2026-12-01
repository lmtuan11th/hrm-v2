<?php

declare(strict_types=1);

namespace App\Policy;

use App\Service\PermissionService;
use Authorization\IdentityInterface;
use Cake\ORM\Table;

class RolesTablePolicy
{
    public function canIndex(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.view');
    }

    public function canGetRoles(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.view');
    }

    public function canView(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.view');
    }

    public function canAdd(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.create');
    }

    public function canEdit(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.update');
    }

    public function canDelete(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'roles.delete');
    }

    public function canGetPermissions(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canAssignPermissions(IdentityInterface $identity, Table $roles): bool
    {
        return $this->allowed($identity, 'permissions.assign');
    }

    private function allowed(IdentityInterface $identity, string $permission): bool
    {
        return (new PermissionService())->hasPermission(
            (int)$identity->getIdentifier(),
            $permission
        );
    }
}
