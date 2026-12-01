<?php

declare(strict_types=1);

namespace App\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Table;

abstract class CrudTablePolicy extends BasePolicy
{
    abstract protected function getPermissionPrefix(): string;

    public function canIndex(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.view'
        );
    }

    public function canView(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.view'
        );
    }

    public function canAdd(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.create'
        );
    }

    public function canEdit(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.edit'
        );
    }

    public function canUpdate(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.update'
        );
    }

    public function canDelete(IdentityInterface $identity, Table $table): bool
    {
        return $this->check(
            $identity,
            $this->getPermissionPrefix() . '.delete'
        );
    }
}
