<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Controller\AppController;
use App\Model\Entity\PortalAccess;
use App\Model\Entity\PortalProfile;
use App\Service\PermissionService;
use App\Service\Portal\PortalIdentity;
use Cake\Http\Exception\BadRequestException;

abstract class PortalController extends AppController
{
    protected function portalAccess(string $action = 'access', ?string $contractId = null): PortalAccess
    {
        $this->request->allowMethod(['get']);
        $access = (new PortalIdentity())->resolve($this->currentUserId());
        if ($action === 'access') {
            $this->Authorization->authorize($access, 'access');
        } else {
            $this->Authorization->authorize(new PortalProfile($access), $action);
        }
        if ($this->request->getQueryParams() || $this->request->getData()
            || $this->request->getBody()->getSize() > 0
            || $this->request->getParam('pass') !== ($contractId === null ? [] : [$contractId])
            || $this->request->hasHeader('X-Employee-Id') || $this->request->hasHeader('employee_id')
        ) {
            throw new BadRequestException('Trang cá nhân không nhận tham số nhân viên.');
        }
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $access;
    }

    protected function portalPage(PortalAccess $access): void
    {
        $profile = new PortalProfile($access);
        $menu = array_filter(require CONFIG . 'portal_menu.php', fn(array $item): bool =>
            !isset($item['action']) || $this->Authorization->can($profile, $item['action'])
        );
        $this->viewBuilder()->setLayout('portal');
        $this->set([
            'employee' => $access->employee + ['today' => date('Y-m-d')],
            'canAdmin' => (new PermissionService())->hasAdministrationAccess($access->userId),
            'menu' => $menu,
        ]);
    }
}
