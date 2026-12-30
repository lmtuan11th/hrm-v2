<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Service\Excel\ExcelResponseService;
use App\Service\Report\HrReportFilters;
use App\Service\Report\HrReportService;
use App\Service\Report\ReportExcelExporter;
use Cake\Http\Response;
use Cake\Utility\Inflector;

final class HrReportsController extends AppController
{
    private const REPORTS = [
        'probation' => 'Báo cáo thử việc',
        'birthdays' => 'Báo cáo sinh nhật',
        'seniority' => 'Báo cáo thâm niên',
        'resignations' => 'Báo cáo nghỉ việc',
        'probation-contract-expiry' => 'Báo cáo hợp đồng hết hạn thử việc',
        'contract-expiry' => 'Báo cáo hợp đồng hết hạn',
        'employee-movements' => 'Báo cáo biến động nhân sự',
        'workforce-structure' => 'Báo cáo cơ cấu nhân sự',
        'work-histories' => 'Báo cáo quá trình công tác',
    ];

    private function service(string $report, bool $export = false): HrReportService
    {
        $this->request->allowMethod(['get']);
        if (!isset(self::REPORTS[$report])) {
            throw new ApiProblemException('Báo cáo không hợp lệ.', 404);
        }
        $action = ($export ? 'export' : 'view') . Inflector::camelize(str_replace('-', '_', $report));
        $this->Authorization->authorize($this->fetchTable('Employees'), $action);
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));

        return new HrReportService($this->getTableLocator(), $this->currentUserId(), $report);
    }

    public function index(string $report): void
    {
        $this->service($report);
        $employees = $this->fetchTable('Employees');
        $this->set([
            'report' => $report,
            'pageTitle' => self::REPORTS[$report],
            'canExport' => $this->Authorization->can($employees, 'export' . Inflector::camelize(str_replace('-', '_', $report))),
            'canProfile' => $this->Authorization->can($employees, 'view'),
            'canContract' => str_ends_with($report, 'expiry') && $this->Authorization->can($this->fetchTable('Contracts'), 'view'),
            'fields' => HrReportFilters::fields($report),
            'defaults' => HrReportFilters::defaults($report),
        ]);
    }

    public function options(string $report): void
    {
        $this->setJsonResponse(['success' => true, 'data' => $this->service($report)->options()]);
    }

    public function employees(string $report): void
    {
        $service = $this->service($report);
        $keyword = $this->getStringQueryFilters(['keyword'], 100)['keyword'];
        $this->setJsonResponse(['success' => true, 'data' => $service->employees($keyword)]);
    }

    public function data(string $report): void
    {
        $service = $this->service($report);
        $data = $service->report(new HrReportFilters($report, $this->request->getQueryParams()));
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function detail(string $report): void
    {
        $service = $this->service($report);
        $data = $service->report(new HrReportFilters($report, $this->request->getQueryParams()), detail: true);
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function export(string $report): Response
    {
        $service = $this->service($report, true);
        $filters = new HrReportFilters($report, $this->request->getQueryParams());
        $data = $service->report($filters, export: true);
        $book = (new ReportExcelExporter())->create('Nhân sự', self::REPORTS[$report], $filters->period(), $data);
        $filename = $report . '_' . date('Ymd') . '.xlsx';

        return (new ExcelResponseService())->download($this->getResponse(), $book, $filename);
    }
}
