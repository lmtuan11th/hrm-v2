<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\Portal\PortalIdentity;
use Cake\Http\Response;

class DashboardController extends AppController
{
    /** Render the landing page for the authenticated account. */
    public function index(): ?Response
    {
        $this->request->allowMethod(['get']);
        $portal = new PortalIdentity();
        if ($portal->portalOnly($this->currentUserId())) {
            $this->Authorization->authorize($portal->resolve($this->currentUserId()), 'access');

            return $this->redirect(['_name' => 'portal_home']);
        }
        $this->set('pageTitle', 'Tổng quan');

        return null;
    }
}
