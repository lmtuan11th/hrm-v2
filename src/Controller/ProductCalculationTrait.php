<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollCatalogTable;
use App\Service\Payroll\Provider\EmployeeProvider;

/** Shared authorization and request validation for product calculation screens. */
trait ProductCalculationTrait
{
    /** Use the actual resource and its independent operation grants. */
    private function authorizeProduct(string $action, string $method = 'get'): bool
    {
        $this->request->allowMethod([$method]);
        $table = $this->fetchTable(self::MODEL);
        $this->Authorization->authorize($table, $action);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $this->Authorization->can($table, 'scopeAll');
    }

    /** Supply only the permitted unit tree and lookup labels. */
    public function getOptions(): void
    {
        $all = $this->authorizeProduct('view');
        $people = new EmployeeProvider($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true, 'data' => $people->options()]);
    }

    /** Limit product lookup results to authorized employees in the requested month. */
    public function employeeLookup(): void
    {
        $all = $this->authorizeProduct('view');
        $filters = $this->getStringQueryFilters(['payroll_month', 'keyword'], 100);
        $service = new \App\Service\Payroll\PayrollContextService(
            $this->getTableLocator(),
            $this->currentUserId(),
            $all,
        );
        $rows = $service->lookup($filters['payroll_month'], $filters['keyword']);
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    /** Never accept client-provided values as calculation results. */
    private function productId(mixed $id): int
    {
        if (!$this->isValidIntegerId($id, max: PayrollCatalogTable::MAX_ID)) {
            throw new ApiProblemException('Mã định danh không hợp lệ.', 422);
        }

        return (int)$id;
    }

    /** Validate the preview version submitted for saving. */
    private function token(): string
    {
        $token = $this->request->getData('token');
        if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new ApiProblemException('Cần xem trước trước khi lưu.', 422);
        }

        return $token;
    }

    /** Render the calculation screen with only the actions granted to the user. */
    public function index(): void
    {
        $this->authorizeProduct('view');
        $table = $this->fetchTable(self::MODEL);
        $this->set([
            'pageTitle' => self::TITLE, 'month' => date('Y-m-01'),
            'canPreview' => $this->Authorization->can($table, 'preview'),
            'canCalculate' => $this->Authorization->can($table, 'calculate'),
        ]);
    }
}
