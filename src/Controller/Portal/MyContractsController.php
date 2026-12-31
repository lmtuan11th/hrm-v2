<?php
declare(strict_types=1);

namespace App\Controller\Portal;

use App\Service\Portal\PortalProfileService;
use Cake\Http\Exception\NotFoundException;

final class MyContractsController extends PortalController
{
    public function index(): void
    {
        $access = $this->portalAccess('contracts');
        $this->portalPage($access);
        $this->set('contracts', (new PortalProfileService())->contracts($access));
    }

    public function details(string $id): void
    {
        $this->set('contract', $this->contract($id, true));
    }

    public function getList(): void
    {
        $data = (new PortalProfileService())->contracts($this->portalAccess('contracts'));
        $this->setJsonResponse(['success' => true, 'data' => $data]);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
    }

    public function view(string $id): void
    {
        $this->setJsonResponse(['success' => true, 'data' => $this->contract($id, false)]);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
    }

    private function contract(string $id, bool $page): array
    {
        $access = $this->portalAccess('contracts', $id);
        if (!$this->isValidIntegerId($id, max: 4294967295)) {
            throw new NotFoundException('Không tìm thấy hợp đồng.');
        }
        $contract = (new PortalProfileService())->contracts($access, (int)$id)[0] ?? null;
        if ($contract === null) {
            throw new NotFoundException('Không tìm thấy hợp đồng.');
        }
        if ($page) {
            $this->portalPage($access);
        }

        return $contract;
    }
}
