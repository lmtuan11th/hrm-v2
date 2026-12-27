<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollCatalogTable;
use App\Service\Excel\ExcelResponseService;
use App\Service\Payroll\PayrollContextService;
use Cake\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** Read-only payroll input review, authorized separately from formula configuration. */
class PayrollContextsController extends AppController
{
    private const COLUMNS = [
        'employee_code' => 'Mã nhân viên', 'employee_name' => 'Họ tên',
        'org_structure_name' => 'Bộ phận theo kỳ', 'payroll_group_name' => 'Nhóm lương',
        'payroll_table_name' => 'Mẫu bảng lương', 'BasicSalaryNew' => 'Lương cơ bản',
        'StdWorkDay' => 'Công chuẩn', 'RealWorkDay' => 'Công thực tế', 'PaidWorkDay' => 'Công hưởng lương',
        'SalaryInsurance' => 'Lương bảo hiểm', 'status_label' => 'Trạng thái',
    ];

    /** Only the permitted users receive detail and export actions. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('PayrollFormulas');
        $this->Authorization->authorize($table, 'viewContext');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => 'Kiểm tra dữ liệu lương',
            'canDetail' => $this->Authorization->can($table, 'detailContext'),
            'canExport' => $this->Authorization->can($table, 'exportContext'),
            'states' => PayrollContextService::STATUSES,
            'month' => date('Y-m-01'),
        ]);
    }

    /** Return the allowed organization tree and active group and template options. */
    public function getOptions(): void
    {
        $service = $this->report('viewContext');
        $this->setJsonResponse(['success' => true, 'data' => $service->options()]);
    }

    /** Search by employee code or name using the same period and scope as the report. */
    public function employeeLookup(): void
    {
        $service = $this->report('viewContext');
        $filters = $this->getStringQueryFilters(['payroll_month', 'keyword'], 100);
        $this->setJsonResponse([
            'success' => true,
            'data' => $service->lookup($filters['payroll_month'], $filters['keyword']),
        ]);
    }

    /** Return only the monthly summary fields. */
    public function getList(): void
    {
        $service = $this->report('viewContext');
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page)) {
            throw new ApiProblemException('Trang không hợp lệ.', 422);
        }
        $this->setJsonResponse(['success' => true] + $service->page($this->filters(), (int)$page));
    }

    /** A direct ID cannot bypass the period or employee access predicate. */
    public function detail(?string $id = null): void
    {
        $service = $this->report('detailContext');
        if (!$this->isValidIntegerId($id, max: PayrollCatalogTable::MAX_ID)) {
            throw new ApiProblemException('Mã nhân viên không hợp lệ.', 422);
        }
        $month = $this->getStringQueryFilters(['payroll_month'])['payroll_month'];
        $this->setJsonResponse(['success' => true, 'data' => $service->detail($month, (int)$id)]);
    }

    /** Stream filtered summaries into a workbook with exact text cells, including monetary amounts. */
    public function export(): Response
    {
        $service = $this->report('exportContext');
        $filters = $this->filters();
        [$month] = PayrollContextService::period($filters['payroll_month']);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Dữ liệu lương ' . substr($month, 0, 7));
        $sheet->fromArray(array_values(self::COLUMNS), null, 'A1');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (range(1, count(self::COLUMNS)) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setWidth(23);
        }
        $line = 1;
        foreach ($service->summaries($filters) as $row) {
            if (++$line > 5001) {
                $book->disconnectWorksheets();
                throw new ApiProblemException('Thu hẹp bộ lọc để xuất tối đa 5.000 nhân viên.', 422);
            }
            $column = 1;
            foreach (self::COLUMNS as $key => $caption) {
                $value = (string)($row[$key] ?? 'Thiếu');
                $sheet->setCellValueExplicit([$column++, $line], $value, DataType::TYPE_STRING);
            }
        }

        return (new ExcelResponseService())->download($this->getResponse(), $book, "payroll-inputs-$month.xlsx");
    }

    /** Authorize before loading even the input dictionary. */
    private function report(string $permission): PayrollContextService
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('PayrollFormulas');
        $this->Authorization->authorize($table, $permission);

        return new PayrollContextService(
            $this->getTableLocator(),
            $this->currentUserId(),
            $this->Authorization->can($table, 'contextScopeAll'),
        );
    }

    /** Reject invalid IDs and never accept a client-supplied access scope. */
    private function filters(): array
    {
        $filters = $this->getStringQueryFilters([
            'payroll_month', 'keyword', 'org_structure_id', 'payroll_group_id', 'payroll_table_id', 'status',
        ], 100);
        foreach (['org_structure_id', 'payroll_group_id', 'payroll_table_id'] as $key) {
            if ($filters[$key] !== '' && !$this->isValidIntegerId($filters[$key], max: PayrollCatalogTable::MAX_ID)) {
                throw new ApiProblemException('Thông tin lọc không hợp lệ.', 422);
            }
            $filters[$key] = (int)$filters[$key];
        }
        if ($filters['status'] !== '' && !isset(PayrollContextService::STATUSES[$filters['status']])) {
            throw new ApiProblemException('Trạng thái dữ liệu không hợp lệ.', 422);
        }
        $ids = $this->request->getQuery('employee_ids', $this->request->getQuery('employee_id', ''));
        if ($ids === '') {
            return $filters;
        }
        if (!is_array($ids)) {
            $ids = [$ids];
        }
        if (!$ids || count($ids) > 500) {
            throw new ApiProblemException('Danh sách nhân viên không hợp lệ.', 422);
        }
        foreach ($ids as $id) {
            if (!$this->isValidIntegerId($id, max: PayrollCatalogTable::MAX_ID)) {
                throw new ApiProblemException('Mã nhân viên không hợp lệ.', 422);
            }
        }
        $filters['employee_ids'] = array_map('intval', $ids);

        return $filters;
    }
}
