<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Service\Portal\PortalProfileService;

final class MyProfileController extends PortalController
{
    public function index(): void
    {
        $access = $this->portalAccess('view');
        $this->portalPage($access);
        $this->set('profile', (new PortalProfileService())->profile($access));
    }

    public function summary(): void
    {
        $data = (new PortalProfileService())->profile($this->portalAccess('view'));
        $this->setJsonResponse(['success' => true, 'data' => $data]);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
    }
}
