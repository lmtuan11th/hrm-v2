<?php

declare(strict_types=1);

namespace App\Policy;

use App\Service\PermissionService;
use Authorization\IdentityInterface;
use App\Model\Table\UsersTable;

class UsersTablePolicy
{
    public function canIndex(IdentityInterface $identity, UsersTable $users): bool
    {
        $userId = (int)$identity->getIdentifier();

        return (new PermissionService())->hasPermission($userId, 'users.view');
    }

    public function canGetUsers(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->canIndex($identity, $users);
    }

    /** The account detail endpoint uses the same grant as the list. */
    public function canView(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->canIndex($identity, $users);
    }

    public function canAdd(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->hasPermission($identity, 'users.create');
    }

    public function canEdit(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->hasPermission($identity, 'users.edit');
    }

    public function canDelete(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->hasPermission($identity, 'users.delete');
    }

    private function hasPermission(IdentityInterface $identity, string $permission): bool
    {
        $userId = (int)$identity->getIdentifier();

        return (new PermissionService())->hasPermission($userId, $permission);
    }

    public function canChangeStatus(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->hasPermission($identity, 'users.change_status');
    }

    public function canResetPassword(IdentityInterface $identity, UsersTable $users): bool
    {
        return $this->hasPermission($identity, 'users.reset_password');
    }
}
