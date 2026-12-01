<?php

declare(strict_types=1);

namespace App\Policy;

use App\Service\PermissionService;
use Authorization\IdentityInterface;

abstract class BasePolicy
{
    private ?PermissionService $permissionService = null;

    protected function check(
        IdentityInterface $identity,
        string $permission
    ): bool {
        $user = $identity->getOriginalData();
        $userId = (int)($user['id'] ?? 0);

        if ($userId <= 0) {
            return false;
        }

        $this->permissionService ??= new PermissionService();

        return $this->permissionService->hasPermission(
            $userId,
            $permission
        );
    }
}
