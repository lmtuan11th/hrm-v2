<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\PortalAttendance;
use App\Service\PermissionService;
use Authorization\IdentityInterface;

final class PortalAttendancePolicy extends BasePolicy
{
    public function canView(IdentityInterface $identity, PortalAttendance $resource): bool
    {
        return (new PortalAccessPolicy())->canAccess($identity, $resource->access)
            && (new PermissionService())->hasPortalPermission($resource->access->userId, $resource->permission);
    }
}
