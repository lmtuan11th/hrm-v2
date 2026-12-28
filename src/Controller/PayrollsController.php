<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollCatalogTable;
use App\Model\Table\PayrollsTable;
use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollContextService;
use App\Service\Payroll\PayrollResultService;
use App\Service\Payroll\Provider\EmployeeProvider;

/** Monthly payroll results and explicit preview, create and recalculate operations. */
class PayrollsController extends AppController
{
    /** Show only actions granted to the current user. */
    public function index(): void
    {
        $all = $this->authorizePayroll('view');
        $table = $this->fetchTable('Payrolls');
        $this->set([
            'pageTitle' => 'Bảng lương nhân viên',
            'month' => date('Y-m-01'),
            'states' => [PayrollsTable::DRAFT => 'Nháp', 'new' => 'Chưa tính'],
            'canDetail' => $this->Authorization->can($table, 'detail'),
            'canPreview' => $this->Authorization->can($table, 'preview'),
            'canCalculate' => $this->Authorization->can($table, 'calculate'),
            'canRecalculate' => $this->Authorization->can($table, 'recalculate'),
            'all' => $all,
        ]);
    }

    /** Offer scoped organizations and current payroll groups. */
    public function getOptions(): void
    {
        $all = $this->authorizePayroll('view');
        $provider = new EmployeeProvider($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true, 'data' => $provider->options()]);
    }

    /** Search employees within the requested period and scope. */
    public function employeeLookup(): void
    {
        $all = $this->authorizePayroll('view');
        $filters = $this->getStringQueryFilters(['payroll_month', 'keyword'], 100);
        $service = new PayrollContextService($this->getTableLocator(), $this->currentUserId(), $all);
        $rows = $service->lookup($filters['payroll_month'], $filters['keyword']);
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    /** Read saved summaries with their dynamic column metadata. */
    public function getList(): void
    {
        $all = $this->authorizePayroll('view');
        $filters = $this->filters($this->request->getQueryParams());
        $service = new PayrollResultService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true] + $service->page($filters, $filters['page']));
    }

    /** Require detail access and the requested month for direct ID lookups. */
    public function detail(?string $id = null): void
    {
        $all = $this->authorizePayroll('detail');
        $month = $this->getStringQueryFilters(['payroll_month'])['payroll_month'];
        $service = new PayrollResultService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true, 'data' => $service->detail($month, $this->id($id))]);
    }

    /** Evaluate a bounded set without writing results. */
    public function preview(): void
    {
        $all = $this->authorizePayroll('preview', 'post');
        $filters = $this->filters($this->request->getData());
        $service = new PayrollCalculationService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true] + $service->preview($filters, $filters['page']));
    }

    /** Create only new monthly drafts. */
    public function calculate(): void
    {
        $this->save(false);
    }

    /** Replace only eligible drafts. */
    public function recalculate(): void
    {
        $this->save(true);
    }

    /** Accept only the month and the per-employee preview versions. */
    private function save(bool $recalculate): void
    {
        $all = $this->authorizePayroll($recalculate ? 'recalculate' : 'calculate', 'post');
        $data = $this->request->getData();
        $tokens = $data['tokens'] ?? null;
        if (
            !is_string($data['payroll_month'] ?? null) || !is_array($tokens)
            || array_diff_key($data, array_flip(['payroll_month', 'tokens', '_csrfToken']))
        ) {
            throw new ApiProblemException('Dữ liệu lưu bảng lương không hợp lệ.', 422);
        }
        foreach ($tokens as $id => $value) {
            $this->id($id);
            if (!is_string($value) || !preg_match('/\A[a-f0-9]{64}\z/', $value)) {
                throw new ApiProblemException('Mã xem trước không hợp lệ.', 422);
            }
        }
        $service = new PayrollCalculationService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true] + $service->save($data['payroll_month'], $tokens, $recalculate));
    }

    /** Check the action and resolve the separate company-wide grant. */
    private function authorizePayroll(string $action, string $method = 'get'): bool
    {
        $this->request->allowMethod([$method]);
        $table = $this->fetchTable('Payrolls');
        $this->Authorization->authorize($table, $action);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $this->Authorization->can($table, 'scopeAll');
    }

    /** Accept only valid database identifiers. */
    private function id(mixed $value): int
    {
        if (!$this->isValidIntegerId($value, max: PayrollCatalogTable::MAX_ID)) {
            throw new ApiProblemException('Mã định danh không hợp lệ.', 422);
        }

        return (int)$value;
    }

    /** Apply the same filters and validation to list and preview. */
    private function filters(array $data): array
    {
        $filters = ['page' => $this->id($data['page'] ?? 1)];
        foreach (['payroll_month', 'keyword', 'payroll_status'] as $field) {
            $value = $data[$field] ?? '';
            if (!is_string($value) || mb_strlen($value) > ($field === 'keyword' ? 100 : 32)) {
                throw new ApiProblemException('Điều kiện lọc không hợp lệ.', 422);
            }
            $filters[$field] = trim($value);
        }
        foreach (['org_structure_id', 'payroll_group_id'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                $filters[$field] = $this->id($data[$field]);
            }
        }
        $ids = $data['employee_ids'] ?? $data['employee_id'] ?? '';
        if ($ids !== '') {
            $ids = is_array($ids) ? $ids : [$ids];
            if (!$ids || count($ids) > 500) {
                throw new ApiProblemException('Danh sách nhân viên không hợp lệ.', 422);
            }
            $filters['employee_ids'] = array_map($this->id(...), $ids);
        }

        return $filters;
    }
}
