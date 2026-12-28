<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Service\Payroll\ProductAnalysisService;

class ProductAnalysesController extends AppController
{
    use ProductCalculationTrait;

    private const MODEL = 'ProductAnalyses';
    private const TITLE = 'Phân tích sản lượng';

    /** Read stored rows within the authorized unit and period. */
    public function getList(): void
    {
        $service = $this->service('view');
        $data = $this->request->getQueryParams();
        $this->setJsonResponse(['success' => true] + $service->page(
            $this->month($data),
            $this->productId($data['org_structure_id'] ?? null),
            $this->employee($data),
            $data['analysis_type'] ?? '',
            $this->productId($data['page'] ?? 1),
        ));
    }

    /** Read the source for a selected employee without disclosing other employees. */
    public function detail(?string $id = null): void
    {
        $service = $this->service('view');
        $data = $this->request->getQueryParams();
        $detail = $service->detail($this->month($data), $this->productId($id));

        $this->setJsonResponse(['success' => true, 'data' => $detail]);
    }

    /** Preview the complete unit even if the display is filtered by employee. */
    public function preview(): void
    {
        $service = $this->service('preview', 'post');
        $data = $this->request->getData();
        $result = $service->preview(
            $this->month($data),
            $this->productId($data['org_structure_id'] ?? null),
            $this->employee($data),
        );
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    /** Recompute and persist only the authorized unit-month. */
    public function calculate(): void
    {
        $service = $this->service('calculate', 'post');
        $data = $this->request->getData();
        $result = $service->save($this->month($data), $this->productId($data['org_structure_id'] ?? null), $this->token());
        $this->setJsonResponse(['success' => true, 'data' => $result]);
    }

    /** Resolve scope afresh on every request. */
    private function service(string $action, string $method = 'get'): ProductAnalysisService
    {
        $all = $this->authorizeProduct($action, $method);

        return new ProductAnalysisService($this->getTableLocator(), $this->currentUserId(), $all);
    }

    /** Validate the requested calendar month. */
    private function month(array $data): string
    {
        if (!is_string($data['payroll_month'] ?? null)) {
            throw new ApiProblemException('Cần chọn tháng.', 422);
        }

        return $data['payroll_month'];
    }

    /** A missing filter means the whole unit. */
    private function employee(array $data): ?int
    {
        $value = $data['employee_id'] ?? '';

        return $value === '' ? null : $this->productId($value);
    }
}
