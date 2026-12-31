<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Controller\AppController;
use App\Service\PermissionService;
use App\Service\Portal\PortalIdentity;
use Cake\Http\Exception\BadRequestException;

final class HomeController extends AppController
{
    public function index(): void
    {
        $this->viewBuilder()->setLayout('portal');
        $this->set([
            'employee' => $this->profile(),
            'canAdmin' => (new PermissionService())->hasAdministrationAccess($this->currentUserId()),
            'menu' => require CONFIG . 'portal_menu.php',
        ]);
    }

    public function summary(): void
    {
        $this->setJsonResponse(['success' => true, 'data' => $this->profile()]);
    }

    private function profile(): array
    {
        $this->request->allowMethod(['get']);
        $access = (new PortalIdentity())->resolve($this->currentUserId());
        $this->Authorization->authorize($access, 'access');
        if ($this->request->getQueryParams() || $this->request->getData()
            || $this->request->getBody()->getSize() > 0 || $this->request->getParam('pass')
            || $this->request->hasHeader('X-Employee-Id') || $this->request->hasHeader('employee_id')
        ) {
            throw new BadRequestException('Trang cá nhân không nhận tham số nhân viên.');
        }
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $access->employee + ['today' => date('Y-m-d')];
    }
}
