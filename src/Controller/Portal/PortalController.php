<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Controller\AppController;
use App\Model\Entity\PortalAccess;
use App\Model\Entity\PortalAttendance;
use App\Model\Entity\PortalProfile;
use App\Service\PermissionService;
use App\Service\Portal\PortalIdentity;
use Cake\Http\Exception\BadRequestException;
use DateTimeImmutable;

abstract class PortalController extends AppController
{
    protected function portalAccess(
        string $action = 'access',
        ?string $contractId = null,
        array $allowedQuery = [],
    ): PortalAccess {
        $this->request->allowMethod(['get']);
        $access = (new PortalIdentity())->resolve($this->currentUserId());
        if ($action === 'access') {
            $this->Authorization->authorize($access, 'access');
        } else {
            $this->Authorization->authorize(new PortalProfile($access), $action);
        }
        if (array_diff(array_keys($this->request->getQueryParams()), $allowedQuery) || $this->request->getData()
            || $this->request->getBody()->getSize() > 0
            || $this->request->getParam('pass') !== ($contractId === null ? [] : [$contractId])
            || $this->request->hasHeader('X-Employee-Id') || $this->request->hasHeader('employee_id')
        ) {
            throw new BadRequestException('Trang cá nhân không nhận tham số nhân viên.');
        }
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $access;
    }

    protected function attendancePage(string $permission, array $filters): PortalAccess
    {
        $access = $this->portalAccess(allowedQuery: $filters);
        $this->Authorization->authorize(new PortalAttendance($access, $permission), 'view');
        $this->portalPage($access);

        return $access;
    }

    protected function month(): DateTimeImmutable
    {
        $month = $this->request->getQuery('month', date('Y-m'));
        if (!is_string($month) || !preg_match('/^[1-9]\d{3}-(?:0[1-9]|1[0-2])$/D', $month)) {
            throw new BadRequestException('Tháng không hợp lệ.');
        }
        $this->set('month', $month);

        return new DateTimeImmutable($month . '-01');
    }

    protected function portalPage(PortalAccess $access): void
    {
        $profile = new PortalProfile($access);
        $menu = array_filter(require CONFIG . 'portal_menu.php', function (array $item) use ($profile, $access): bool {
            if (isset($item['page'])) {
                return $this->Authorization->can(new PortalAttendance($access, $item['permission']), 'view');
            }

            return !isset($item['action']) || $this->Authorization->can($profile, $item['action']);
        });
        $this->viewBuilder()->setLayout('portal');
        $this->set([
            'employee' => $access->employee + ['today' => date('Y-m-d')],
            'canAdmin' => (new PermissionService())->hasAdministrationAccess($access->userId),
            'menu' => $menu,
        ]);
    }
}
