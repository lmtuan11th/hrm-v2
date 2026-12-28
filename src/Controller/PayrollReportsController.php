<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollCatalogTable;
use App\Service\Excel\ExcelResponseService;
use App\Service\Payroll\PayrollContextService;
use App\Service\Payroll\PayslipService;
use App\Service\Payroll\Provider\EmployeeProvider;
use App\Service\Report\PayrollExcelExporter;
use App\Service\Report\PayrollReportService;
use Cake\Http\Response;

class PayrollReportsController extends AppController
{
    private const REPORTS = [
        'summary' => 'Báo cáo tổng hợp lương',
        'detail' => 'Báo cáo chi tiết lương',
        'insurance' => 'Báo cáo bảo hiểm',
        'tax' => 'Báo cáo thuế TNCN',
        'performance' => 'Báo cáo lương thưởng theo kết quả',
        'payslips' => 'Phiếu lương nhân viên',
    ];

    private const FILES = [
        'summary' => 'BaoCaoTongHopLuong', 'detail' => 'BaoCaoChiTietLuong',
        'insurance' => 'BaoCaoBaoHiem', 'tax' => 'BaoCaoThueTNCN',
        'performance' => 'BaoCaoLuongThuongTheoKetQua',
    ];

    public function summary(): void
    {
        $this->screen('summary');
    }

    public function detail(): void
    {
        $this->screen('detail');
    }

    public function insurance(): void
    {
        $this->screen('insurance');
    }

    public function tax(): void
    {
        $this->screen('tax');
    }

    public function performance(): void
    {
        $this->screen('performance');
    }

    public function payslips(): void
    {
        $this->screen('payslips');
    }

    /** Each report has its own view grant. Export and access to non-final periods are independent. */
    private function authorizeReport(string $report): bool
    {
        $this->request->allowMethod(['get']);
        if (!isset(self::REPORTS[$report])) {
            throw new ApiProblemException('Báo cáo không hợp lệ.', 404);
        }
        $table = $this->fetchTable('Payrolls');
        $this->Authorization->authorize($table, $report . 'View');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return $this->Authorization->can($table, 'scopeAll');
    }

    private function screen(string $report): void
    {
        $this->authorizeReport($report);
        $table = $this->fetchTable('Payrolls');
        $this->viewBuilder()->setTemplate('index');
        $this->set([
            'report' => $report, 'pageTitle' => self::REPORTS[$report], 'month' => date('Y-m-01'),
            'canExport' => $report !== 'payslips' && $this->Authorization->can($table, 'reportExport'),
            'canPrint' => $report === 'payslips' && $this->Authorization->can($table, 'printSlip'),
            'canDetail' => $this->Authorization->can($table, 'detailView'),
            'states' => $this->Authorization->can($table, $report === 'payslips' ? 'previewSlip' : 'unlockedView')
                ? PayrollReportService::STATUSES : ['Locked' => 'Đã khóa'],
        ]);
    }

    public function options(string $report): void
    {
        $all = $this->authorizeReport($report);
        $provider = new EmployeeProvider($this->getTableLocator(), $this->currentUserId(), $all);
        $options = $provider->options();
        $options['currency_id'] = $this->fetchTable('Payrolls')->getConnection()->selectQuery()->from('currencies')
            ->select(['id', 'name' => 'code'])->where(['is_deleted' => 0])->orderByAsc('code')->execute()->fetchAll('assoc');
        $this->setJsonResponse(['success' => true, 'data' => $options]);
    }

    public function employees(string $report): void
    {
        $all = $this->authorizeReport($report);
        if ($report === 'summary') {
            $this->Authorization->authorize($this->fetchTable('Payrolls'), 'detailView');
        }
        $query = $this->getStringQueryFilters(['from', 'keyword'], 100);
        [$from, $to] = PayrollContextService::period($query['from']);
        $provider = new EmployeeProvider($this->getTableLocator(), $this->currentUserId(), $all);
        $rows = $provider->people(['keyword' => $query['keyword']], $from, $to)
            ->select(['id' => 'e.id', 'code' => 'e.code', 'name' => 'e.employee_name'], true)
            ->limit(50)->execute()->fetchAll('assoc');
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    public function data(string $report): void
    {
        $all = $this->authorizeReport($report);
        $filters = $this->filters($report);
        $data = $report === 'payslips'
            ? (new PayslipService($this->getTableLocator(), $this->currentUserId(), $all))->listing($filters)
            : (new PayrollReportService($this->getTableLocator(), $this->currentUserId(), $all))->report($report, $filters);
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function export(string $report): Response
    {
        $all = $this->authorizeReport($report);
        if (!isset(self::FILES[$report])) {
            throw new ApiProblemException('Không hỗ trợ xuất báo cáo này.', 404);
        }
        $this->Authorization->authorize($this->fetchTable('Payrolls'), 'reportExport');
        $filters = $this->filters($report);
        $service = new PayrollReportService($this->getTableLocator(), $this->currentUserId(), $all);
        $data = $service->report($report, $filters, true);
        $book = (new PayrollExcelExporter())->create(self::REPORTS[$report], $filters, $data);
        $from = str_replace('-', '_', substr($filters['from'], 0, 7));
        $to = str_replace('-', '_', substr($filters['to'], 0, 7));
        $filename = self::FILES[$report] . '_' . $from . ($from === $to ? '' : '_' . $to) . '.xlsx';

        return (new ExcelResponseService())->download($this->getResponse(), $book, $filename);
    }

    public function slip(?string $id = null): void
    {
        $all = $this->authorizeReport('payslips');
        $filters = $this->filters('payslips');
        $service = new PayslipService($this->getTableLocator(), $this->currentUserId(), $all);
        $this->setJsonResponse(['success' => true, 'data' => $service->slip(
            $this->payrollId($id), $filters['from'], $filters['status'],
        )]);
    }

    /** A new request rechecks the scope, template and locked state for both print and download. */
    public function printSlip(?string $id = null): void
    {
        $all = $this->authorizeReport('payslips');
        $this->Authorization->authorize($this->fetchTable('Payrolls'), 'printSlip');
        $month = $this->getStringQueryFilters(['from'], 10)['from'];
        $service = new PayslipService($this->getTableLocator(), $this->currentUserId(), $all);
        $slip = $service->slip($this->payrollId($id), $month, 'Locked');
        $download = $this->request->getQuery('download') === '1';
        if ($download) {
            $this->setResponse($this->getResponse()->withDownload('PhieuLuong_' . $slip['month'] . '.html'));
        }
        $this->viewBuilder()->disableAutoLayout();
        $this->set(compact('slip', 'download'));
    }

    private function payrollId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: PayrollCatalogTable::MAX_ID)) {
            throw new ApiProblemException('Mã bảng lương không hợp lệ.', 422);
        }

        return (int)$id;
    }

    /** Validate the same filters for the report and its export. */
    private function filters(string $report): array
    {
        $filters = $this->getStringQueryFilters(['from', 'to', 'status', 'group', 'sort', 'direction'], 64);
        $filters['status'] = $filters['status'] ?: 'Locked';
        if (!isset(PayrollReportService::STATUSES[$filters['status']])) {
            throw new ApiProblemException('Trạng thái bảng lương không hợp lệ.', 422);
        }
        if ($filters['status'] !== 'Locked') {
            $this->Authorization->authorize(
                $this->fetchTable('Payrolls'),
                $report === 'payslips' ? 'previewSlip' : 'unlockedView',
            );
        }
        if ($report === 'payslips') {
            $filters['to'] = $filters['from'];
        }
        if ($report === 'performance') {
            $filters['mode'] = $this->getStringQueryFilters(['mode'], 16)['mode'];
            if (!in_array($filters['mode'], ['', 'Separate', 'Monthly', 'Transfer'], true)) {
                throw new ApiProblemException('Hình thức thưởng không hợp lệ.', 422);
            }
        }
        $filters['group'] = $filters['group'] ?: 'unit';
        if (!in_array($filters['group'], ['unit', 'group', 'employee'], true)
            || !in_array($filters['direction'], ['', 'ASC', 'DESC'], true)) {
            throw new ApiProblemException('Cách tổng hợp hoặc sắp xếp không hợp lệ.', 422);
        }
        foreach (['employee_id', 'org_structure_id', 'payroll_group_id', 'currency_id', 'page', 'exact_unit'] as $field) {
            $value = $this->request->getQuery($field);
            if ($value !== null && $value !== '') {
                if (!$this->isValidIntegerId($value, max: PayrollCatalogTable::MAX_ID)) {
                    throw new ApiProblemException('Mã lọc không hợp lệ.', 422);
                }
                $filters[$field] = (int)$value;
            }
        }

        if ($report === 'summary' && ($filters['group'] === 'employee' || isset($filters['employee_id']))) {
            $this->Authorization->authorize($this->fetchTable('Payrolls'), 'detailView');
        }

        return $filters;
    }
}
