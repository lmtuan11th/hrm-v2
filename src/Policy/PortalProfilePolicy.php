<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\PortalProfile;
use App\Service\PermissionService;
use Authorization\IdentityInterface;

final class PortalProfilePolicy extends BasePolicy
{
    public function canView(IdentityInterface $identity, PortalProfile $profile): bool
    {
        return $this->allowed($identity, $profile, 'portal.profile.view');
    }

    public function canContracts(IdentityInterface $identity, PortalProfile $profile): bool
    {
        return $this->allowed($identity, $profile, 'portal.contracts.view');
    }

    private function allowed(IdentityInterface $identity, PortalProfile $profile, string $code): bool
    {
        return (new PortalAccessPolicy())->canAccess($identity, $profile->access)
            && (new PermissionService())->hasPortalPermission($profile->access->userId, $code);
    }
}
