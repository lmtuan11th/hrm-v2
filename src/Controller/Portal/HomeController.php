<?php
declare(strict_types=1);

namespace App\Controller\Portal;

final class HomeController extends PortalController
{
    public function index(): void
    {
        $this->portalPage($this->portalAccess());
    }

    public function summary(): void
    {
        $access = $this->portalAccess();
        $this->setJsonResponse(['success' => true, 'data' => $access->employee + ['today' => date('Y-m-d')]]);
    }
}
