<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\Payroll\ProductGroupService;

class ProductGroupsController extends AppController
{
    use PayrollSetupActionsTrait;
    use ProductCalculationTrait {
        PayrollSetupActionsTrait::index insteadof ProductCalculationTrait;
    }

    private const MODEL = 'ProductGroups';
    private const TITLE = 'Lương sản phẩm nhóm';
    private const LABEL = 'nhóm';

    /** Display all members of the requested authorized group. */
    public function detail(?string $id = null): void
    {
        $service = $this->groupService('view', 'get');
        $this->setJsonResponse(['success' => true, 'data' => $service->detail($this->productId($id))]);
    }

    /** Never use the grid selection as the denominator. */
    public function preview(): void
    {
        $service = $this->groupService('preview');
        $this->setJsonResponse(['success' => true, 'data' => $service->preview($this->groupId())]);
    }

    /** Persist the complete group against a preview version. */
    public function calculate(): void
    {
        $service = $this->groupService('calculate');
        $this->setJsonResponse(['success' => true, 'data' => $service->save($this->groupId(), $this->token())]);
    }

    /** Add or update the input fields for one member. */
    public function member(): void
    {
        $service = $this->groupService('edit');
        $id = $this->productId($this->request->getData('employee_id'));
        $result = $service->members($this->groupId(), $id, $this->request->getData());
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    /** Remove a calculated member without deleting the group. */
    public function removeMember(): void
    {
        $service = $this->groupService('edit');
        $id = $this->productId($this->request->getData('employee_id'));
        $result = $service->members($this->groupId(), $id, [], true);
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    /** Add only missing members of the effective unit. */
    public function populate(): void
    {
        $service = $this->groupService('edit');
        $this->setJsonResponse(['success' => true, 'data' => $service->members($this->groupId(), null, [])]);
    }

    /** Authorize both the action and the group before using the submitted ID. */
    private function groupService(string $action, string $method = 'post'): ProductGroupService
    {
        $all = $this->authorizeProduct($action, $method);
        $this->Authorization->authorize($this->fetchTable(self::MODEL), 'view');

        return new ProductGroupService($this->getTableLocator(), $this->currentUserId(), $all);
    }

    /** Use the group key from the request body only. */
    private function groupId(): int
    {
        return $this->productId($this->request->getData('product_group_id'));
    }

    /** Return only allowed units and active catalog options. */
    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->authorizedSetup('view');
        $this->setJsonResponse(['success' => true, 'data' => $table->referenceOptions()]);
    }
}
