<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollCatalogTable;
use App\Model\Table\PayrollsTable;
use App\Service\Payroll\PayrollCalculationService;
use App\Service\Payroll\PayrollContextService;
use App\Service\Payroll\PayrollResultService;
use App\Service\Payroll\PayrollWorkflowService;
use App\Service\Payroll\Provider\EmployeeProvider;

/** Monthly payroll results and explicit preview, create and recalculate operations. */
class PayrollsController extends AppController
{
    /** Show only actions granted to the current user. */
    public function index(): void
    {
        $all = $this->authorizePayroll('view');
        $table = $this->fetchTable('Payrolls');
        $results = new PayrollResultService($this->getTableLocator(), $this->currentUserId(), $all);
        $workflow = [];
        if ($results->history->enabled && $results->snapshot) {
            foreach (array_keys(PayrollWorkflowService::ACTIONS) as $action) {
                $workflow[$action] = $this->Authorization->can($table, $action);
            }
        }
        $this->set([
            'pageTitle' => 'Bảng lương nhân viên',
            'month' => date('Y-m-01'),
            'states' => [
                'new' => 'Chưa tính', PayrollsTable::DRAFT => 'Đã tính',
                PayrollsTable::APPROVED => 'Đã duyệt', PayrollsTable::LOCKED => 'Đã khóa',
                'stale' => 'Cần tính lại',
            ],
            'workflow' => $workflow,
            'canAudit' => $results->history->enabled && $this->Authorization->can($table, 'audit'),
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

    /** Read only the history of the requested payroll within the current user's scope. */
    public function audit(?string $id = null): void
    {
        $all = $this->authorizePayroll('audit');
        $month = $this->getStringQueryFilters(['payroll_month'])['payroll_month'];
        $service = new PayrollResultService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true, 'data' => $service->audit($month, $this->id($id))]);
    }

    /** Preview requires the same permission as the corresponding transition. */
    public function workflowPreview(): void
    {
        $this->request->allowMethod(['post']);
        $data = $this->request->getData();
        $action = $data['action'] ?? null;
        if (!is_string($action) || !isset(PayrollWorkflowService::ACTIONS[$action])) {
            throw new ApiProblemException('Thao tác không hợp lệ.', 422);
        }
        $all = $this->authorizePayroll($action, 'post');
        $ids = $data['payroll_ids'] ?? [];
        if (!is_array($ids) || !array_is_list($ids) || array_diff_key($data, array_flip([
            'action', 'filters', 'payroll_ids', '_csrfToken',
        ]))) {
            throw new ApiProblemException('Danh sách bảng lương không hợp lệ.', 422);
        }
        $ids = array_map($this->id(...), $ids);
        if (count($ids) !== count(array_unique($ids))) {
            throw new ApiProblemException('Danh sách bảng lương trùng mã.', 422);
        }
        $service = new PayrollWorkflowService($this->getTableLocator(), $this->currentUserId(), $all);
        $result = $service->preview($action, $this->workflowFilters($data), $ids);
        $this->setJsonResponse(['success' => true] + $result);
    }

    public function approve(): void
    {
        $this->transition('approve');
    }

    public function revokeApproval(): void
    {
        $this->transition('revokeApproval');
    }

    public function lock(): void
    {
        $this->transition('lock');
    }

    public function unlock(): void
    {
        $this->transition('unlock');
    }

    /** Accept a preview token per selected payroll, never an arbitrary target status or actor. */
    private function transition(string $action): void
    {
        $all = $this->authorizePayroll($action, 'post');
        $data = $this->request->getData();
        $tokens = $data['tokens'] ?? null;
        $reason = $data['reason'] ?? '';
        if (!is_array($tokens) || !$tokens || !is_string($reason)
            || array_diff_key($data, array_flip(['filters', 'tokens', 'reason', '_csrfToken']))) {
            throw new ApiProblemException('Dữ liệu thao tác bảng lương không hợp lệ.', 422);
        }
        foreach ($tokens as $id => $token) {
            $this->id($id);
            if ($token !== null && (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token))) {
                throw new ApiProblemException('Mã xem trước không hợp lệ.', 422);
            }
        }
        $service = new PayrollWorkflowService($this->getTableLocator(), $this->currentUserId(), $all);
        $result = $service->apply($action, $this->workflowFilters($data), $tokens, $reason);
        $this->setJsonResponse(['success' => true] + $result);
    }

    /** A page number is never a restriction on the selected filter scope. */
    private function workflowFilters(array $data): array
    {
        $filters = $data['filters'] ?? null;
        if (!is_array($filters) || array_diff_key($filters, array_flip([
            'payroll_month', 'keyword', 'payroll_status', 'org_structure_id', 'payroll_group_id',
            'employee_id', 'employee_ids',
        ]))) {
            throw new ApiProblemException('Phạm vi xử lý không hợp lệ.', 422);
        }
        $filters = $this->filters($filters);
        unset($filters['page']);

        return $filters;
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
