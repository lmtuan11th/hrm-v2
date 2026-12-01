<?php

declare(strict_types=1);

namespace App\Policy;

use App\Service\PermissionService;
use Authorization\IdentityInterface;
use Cake\ORM\Table;

class PermissionsTablePolicy
{
    public function canIndex(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canGetRoles(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canGetRolePermissions(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canAssignRolePermissions(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.assign');
    }

    public function canGetUsers(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canGetUserPermissions(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.view');
    }

    public function canAssignUserPermissions(IdentityInterface $identity, Table $permissions): bool
    {
        return $this->allowed($identity, 'permissions.assign');
    }

    private function allowed(IdentityInterface $identity, string $permission): bool
    {
        return (new PermissionService())->hasPermission((int)$identity->getIdentifier(), $permission);
    }
}
