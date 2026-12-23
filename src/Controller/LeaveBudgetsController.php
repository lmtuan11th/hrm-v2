<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\LeaveBudget;
use App\Service\DutyFields;
use App\Service\Excel\ExcelResponseService;
use App\Service\LeaveBudgetAnalysisService;
use App\Service\LeaveBudgetReadService;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use App\Service\Report\AttendanceActivityExcelExporter;
use Cake\Http\Response;
use DateTimeImmutable;

class LeaveBudgetsController extends AppController
{
    /** Annual balances and controlled analysis actions. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveBudgets');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Phân tích phép năm',
            'breadcrumbs' => [['title' => 'Chấm công'], ['title' => 'Quản lý phép']],
            'columns' => LeaveBudgetReadService::COLUMNS,
            'months' => LeaveBudgetReadService::MONTHS,
            'defaults' => ['year' => (int)date('Y'), 'month' => (int)date('n')],
            'canAnalyse' => $this->Authorization->can($table, 'analyse'),
            'canEdit' => $this->Authorization->can($table, 'edit'),
            'canExport' => $this->Authorization->can($table, 'export'),
            'writesEnabled' => LeaveBudgetAnalysisService::writesEnabled(),
        ]);
    }

    /** Tree dropdown options use the report's organization-wide grant. */
    public function getOptions(): void
    {
        $this->authorizeView();
        $tree = new OrgStructureHierarchyService($this->fetchTable('OrgStructures'));
        $this->respond(['orgs' => $tree->getTreeOptions()]);
    }

    /** Reuse the scoped lookup contract of other HR reports. */
    public function employees(): void
    {
        $this->authorizeView();
        $keyword = $this->getStringQueryFilters(['keyword'], 100)['keyword'];
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $keyword));
    }

    /** Read only the selected year's monthly snapshot. */
    public function getList(): void
    {
        $this->authorizeView();
        [$year, $month, $orgIds, $ids] = $this->queryFilters();
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $reader = $this->reader();
        $data = $reader->list($year, $month, $orgIds, $ids, (int)$page);
        if ($this->request->getQuery('format') === 'grid') {
            // Adapt only the grid consumer to the same server-page envelope as Workdays.
            $lastPage = max(1, (int)ceil($data['total'] / $data['page_size']));
            $page = min((int)$page, $lastPage);
            if (!$data['rows'] && $data['total']) {
                $data = $reader->list($year, $month, $orgIds, $ids, $page);
            }
            $this->setJsonResponse([
                'success' => true,
                'data' => array_map(
                    static fn(array $row): array => $row + ['id' => $row['employee_id']],
                    $data['rows'],
                ),
                'total' => $data['total'],
                'page' => $page,
                'page_size' => $data['page_size'],
            ]);

            return;
        }
        $this->respond($data);
    }

    /** Drilldown preserves the selected department and employee. */
    public function view(): void
    {
        $this->authorizeView();
        [$year, $month, $orgIds, $ids] = $this->queryFilters();
        if (count($ids) !== 1) {
            throw new ApiProblemException('Chọn nhân viên để xem chi tiết.', 400);
        }
        $data = $this->reader()->list($year, $month, $orgIds, $ids, null);
        if (!$data['rows']) {
            throw new ApiProblemException('Nhân viên ngoài phạm vi đã chọn.', 404);
        }
        $this->respond(['row' => $data['rows'][0], 'months' => $data['months']]);
    }

    /** Resolve all or organizational scope into explicit IDs for the batch progress UI. */
    public function resolveScope(): void
    {
        $this->request->allowMethod(['post']);
        $this->Authorization->authorize($this->fetchTable('LeaveBudgets'), 'analyse');
        [$year, $month] = $this->period($this->request->getData('year'), $this->request->getData('month'));
        $this->respond($this->selection($year, $month));
    }

    /** Preview and save always use the same scoped selector. */
    public function analyse(): void
    {
        $this->request->allowMethod(['post']);
        $this->Authorization->authorize($this->fetchTable('LeaveBudgets'), 'analyse');
        [$year, $month] = $this->period($this->request->getData('year'), $this->request->getData('month'));
        $preview = $this->request->getData('preview', true);
        if (!in_array($preview, [true, false, 'true', 'false', 1, 0, '1', '0'], true)) {
            throw new ApiProblemException('Chế độ phân tích không hợp lệ.', 422);
        }
        $preview = in_array($preview, [true, 'true', 1, '1'], true);
        if (!$preview && !LeaveBudgetAnalysisService::writesEnabled()) {
            throw new ApiProblemException('Chưa bật ghi quỹ phép năm.', 403);
        }
        $people = $this->selection($year, $month);
        $result = (new LeaveBudgetAnalysisService($this->getTableLocator()))
            ->analyse($year, array_keys($people), $this->currentUserId(), $preview);
        foreach ($result['details'] as &$row) {
            $row += $people[$row['employee_id']];
        }
        unset($row);
        $this->respond($result);
    }

    /** Save the manually maintained carry/expiry/description only. */
    public function edit(): void
    {
        $this->request->allowMethod(['put']);
        $this->Authorization->authorize($this->fetchTable('LeaveBudgets'), 'edit');
        [$year, $month] = $this->period($this->request->getData('year'), $this->request->getData('month'));
        $person = $this->request->getData('employee_id');
        if (!$this->isValidIntegerId($person)) {
            throw new ApiProblemException('Nhân viên không hợp lệ.', 400);
        }
        $ids = iterator_to_array($this->reader()->people($year, $month, [], [(int)$person]));
        if (!$ids) {
            throw new ApiProblemException('Nhân viên ngoài phạm vi quỹ phép.', 404);
        }
        $input = array_intersect_key($this->request->getData(), array_flip(LeaveBudget::CARRY_FIELDS));
        if (!$input) {
            throw new ApiProblemException('Chưa có thông tin phép tồn cần cập nhật.', 400);
        }
        if (array_key_exists('addin_last_year', $input)) {
            $carry = $input['addin_last_year'];
            if (
                (!is_string($carry) && !is_int($carry) && !is_float($carry))
                || !preg_match('/\A\d{1,8}(?:\.\d{1,4})?\z/', (string)$carry)
            ) {
                throw new ApiProblemException('Phép tồn phải là số không âm, tối đa bốn chữ số lẻ.', 422);
            }
        }
        if (array_key_exists('expire_last_year', $input)) {
            $expiry = $input['expire_last_year'];
            if ($expiry === '' || $expiry === null) {
                $input['expire_last_year'] = null;
            } elseif (!is_string($expiry) || !DutyFields::validDate($expiry)) {
                throw new ApiProblemException('Hạn dùng không hợp lệ.', 422);
            }
        }
        if (
            array_key_exists('description', $input)
            && $input['description'] !== null
            && (!is_string($input['description']) || mb_strlen($input['description']) > 100)
        ) {
            throw new ApiProblemException('Ghi chú tối đa 100 ký tự.', 422);
        }
        $version = $this->request->getData('version');
        if (!is_string($version) || !preg_match('/\A[a-f0-9]{64}\z/', $version)) {
            throw new ApiProblemException('Cần tải lại thông tin phép tồn.', 409);
        }
        (new LeaveBudgetAnalysisService($this->getTableLocator()))
            ->saveCarry($year, (int)$person, $this->currentUserId(), $input, $version);
        $this->respond(['message' => 'Đã lưu thông tin phép tồn.']);
    }

    /** Export both saved projections using the shared spreadsheet formatter. */
    public function export(): Response
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('LeaveBudgets'), 'export');
        [$year, $month, $orgIds, $ids] = $this->queryFilters();
        $data = $this->reader()->list($year, $month, $orgIds, $ids, null);
        if (!$data['rows']) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }
        $staff = array_intersect_key(
            LeaveBudgetReadService::COLUMNS,
            array_flip(['employee_code', 'employee_name', 'department']),
        );
        $sheets = [
            [
                'title' => 'Số dư phép năm',
                'columns' => LeaveBudgetReadService::COLUMNS,
                'rows' => $data['rows'],
                'total' => count($data['rows']),
                'totals' => $this->totals($data['rows'], [
                    'budget', 'carry', 'used_last_year', 'remain_last_year', 'expired_last_year',
                    'current_used', 'used', 'remain',
                ]),
            ],
            [
                'title' => 'Chi tiết 12 tháng',
                'columns' => $staff + LeaveBudgetReadService::MONTHS + ['state' => 'Trạng thái'],
                'rows' => $data['months'],
                'total' => count($data['months']),
                'totals' => $this->totals($data['months'], ['used_in_month']),
            ],
        ];
        $start = sprintf('%04d-%02d-01', $year, $month);
        $selection = 'Đơn vị #' . ($orgIds ? implode(', ', $orgIds) : 'Tất cả')
            . ' · Nhân viên #' . ($ids ? implode(', ', $ids) : 'Tất cả');
        $book = (new AttendanceActivityExcelExporter())->create('Quỹ phép năm · Dự kiến cuối tháng', [
            'sheets' => $sheets,
            'from' => $start,
            'to' => (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d'),
            'selection' => $selection,
            'as_of' => date('Y-m-d H:i:s'),
            'warnings' => ['Số liệu lũy kế. Không cộng các số dư tháng với nhau.'],
        ]);

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            $book,
            sprintf('Quy_phep_nam_%04d_%02d.xlsx', $year, $month),
        );
    }

    /** Sum known values across employees for one month, or monthly usage across the year. */
    private function totals(array $rows, array $fields): array
    {
        $totals = [];
        foreach ($fields as $field) {
            foreach ($rows as $row) {
                if (isset($row[$field])) {
                    $totals[$field] = round(($totals[$field] ?? 0) + $row[$field], 4);
                }
            }
        }

        return $totals;
    }

    /** Common read authorization. */
    private function authorizeView(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('LeaveBudgets'), 'view');
    }

    /** The saved master and detail share a read model. */
    private function reader(): LeaveBudgetReadService
    {
        return new LeaveBudgetReadService($this->getTableLocator());
    }

    /** Validate date selectors before resolving employee IDs. */
    private function period(mixed $year, mixed $month): array
    {
        if (!$this->isValidIntegerId($year, min: 1900, max: 9998) || !$this->isValidIntegerId($month, max: 12)) {
            throw new ApiProblemException('Năm hoặc tháng không hợp lệ.', 422);
        }

        return [(int)$year, (int)$month];
    }

    /** Whitelist visible queries. */
    private function queryFilters(): array
    {
        $filters = $this->getStringQueryFilters(['year', 'month', 'employee_id'], 12);
        [$year, $month] = $this->period($filters['year'], $filters['month']);
        $orgIds = $this->ids($this->request->getQuery('org_structure_ids', []));
        $ids = $filters['employee_id'] === '' ? [] : $this->ids([$filters['employee_id']]);

        return [$year, $month, $orgIds, $ids];
    }

    /** Scope is an explicit choice and selected IDs must all exist within the annual population. */
    private function selection(int $year, int $month): array
    {
        $scope = $this->request->getData('scope');
        $ids = $this->ids($this->request->getData('employee_ids', []));
        $orgIds = $this->ids($this->request->getData('org_structure_ids', []));
        $valid = match ($scope) {
            'selected' => $ids && !$orgIds,
            'organization' => !$ids && $orgIds,
            'all' => !$ids && !$orgIds,
            default => false,
        };
        if (!$valid) {
            throw new ApiProblemException('Chọn rõ phạm vi phân tích.', 422);
        }
        $people = iterator_to_array($this->reader()->people($year, $month, $orgIds, $ids));
        if (!$people || ($ids && count($people) !== count($ids))) {
            throw new ApiProblemException('Có nhân viên ngoài phạm vi hoặc không có nhân viên để phân tích.', 422);
        }

        return $people;
    }

    /** Accept only positive integer ID lists. */
    private function ids(mixed $values): array
    {
        if (!is_array($values) || !array_is_list($values)) {
            throw new ApiProblemException('Phạm vi không hợp lệ.', 400);
        }
        $ids = [];
        foreach ($values as $value) {
            if (!$this->isValidIntegerId($value)) {
                throw new ApiProblemException('ID không hợp lệ.', 400);
            }
            $ids[(int)$value] = true;
        }

        return array_keys($ids);
    }

    /** Standard API envelope. */
    private function respond(array $data): void
    {
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }
}
