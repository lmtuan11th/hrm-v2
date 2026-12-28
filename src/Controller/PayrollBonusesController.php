<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Service\Payroll\PayrollBonusService;
use App\Service\Payroll\Provider\EmployeeProvider;

class PayrollBonusesController extends AppController
{
    use ProductCalculationTrait;

    private const MODEL = 'PayrollBonuses';
    private const TITLE = 'Bảng thưởng nhân viên';

    /** Return scoped units and active currency choices. */
    public function getOptions(): void
    {
        $all = $this->authorizeProduct('view');
        $people = new EmployeeProvider($this->getTableLocator(), $this->currentUserId(), $all);
        $data = $people->options();
        $data['currency_id'] = $this->fetchTable('Employees')->getConnection()->selectQuery()->from('currencies')
            ->select(['id', 'code', 'name' => 'currency_name'])->where(['is_deleted' => 0])
            ->orderByAsc('code')->execute()->fetchAll('assoc');
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function getList(): void
    {
        $service = $this->service('view');
        $data = $this->request->getQueryParams();
        $this->setJsonResponse(['success' => true] + $service->page(
            $this->month($data),
            $this->optionalId($data['org_structure_id'] ?? null),
            $this->optionalId($data['employee_id'] ?? null),
            $this->productId($data['page'] ?? 1),
        ));
    }

    public function detail(?string $id = null): void
    {
        $service = $this->service('view');
        $data = $service->page($this->month($this->request->getQueryParams()), null, null, 1, $this->productId($id));
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function preview(): void
    {
        $service = $this->service('preview', 'post');
        $data = $this->request->getData();
        $result = $service->preview($this->productId($data['employee_id'] ?? null), $this->input($data));
        unset($result['record']);
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    public function calculate(): void
    {
        $service = $this->service('calculate', 'post');
        $data = $this->request->getData();
        $result = $service->save($this->productId($data['employee_id'] ?? null), $this->input($data), $this->token());
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    private function service(string $action, string $method = 'get'): PayrollBonusService
    {
        $all = $this->authorizeProduct($action, $method);

        return new PayrollBonusService($this->getTableLocator(), $this->currentUserId(), $all);
    }

    private function input(array $data): array
    {
        return [
            'payroll_month' => $this->month($data), 'mode' => $data['mode'] ?? null,
            'transfer_month' => $data['transfer_month'] ?? null, 'kpi' => $data['kpi'] ?? null,
            'org_structure_id' => $this->optionalId($data['org_structure_id'] ?? null),
            'currency_id' => $this->productId($data['currency_id'] ?? null),
        ];
    }

    private function optionalId(mixed $value): ?int
    {
        return $value === '' || $value === null ? null : $this->productId($value);
    }

    private function month(array $data): string
    {
        if (!is_string($data['payroll_month'] ?? null)) {
            throw new ApiProblemException('Cần chọn tháng thưởng.', 422);
        }

        return $data['payroll_month'];
    }
}
