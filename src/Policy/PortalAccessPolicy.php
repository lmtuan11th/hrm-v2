<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\PortalAccess;
use App\Service\PermissionService;
use Authorization\IdentityInterface;

final class PortalAccessPolicy extends BasePolicy
{
    public function canAccess(IdentityInterface $identity, PortalAccess $access): bool
    {
        $userId = (int)($identity->getOriginalData()['id'] ?? 0);

        return $userId > 0 && $access->userId === $userId && $access->employeeId > 0 && $access->employee !== null
            && (new PermissionService())->hasPortalAccess($userId);
    }
}
