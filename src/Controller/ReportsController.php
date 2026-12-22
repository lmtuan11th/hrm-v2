<?php
declare(strict_types=1);

namespace App\Controller;

use App\Enum\AttendanceMissingLogStatus;
use App\Exception\ApiProblemException;
use App\Model\Table\AttendancesTable;
use App\Model\Table\WorkdaysTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\Excel\ExcelResponseService;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use App\Service\Report\AttendanceActivityExcelExporter;
use App\Service\Report\AttendanceActivityReport;
use App\Service\Report\AttendanceDutyReportService;
use App\Service\Report\AttendanceInOutExcelExporter;
use App\Service\Report\AttendanceInOutReportService as InOutReport;
use App\Service\Report\AttendanceInOutSource;
use App\Service\Report\AttendanceLateEarlyExcelExporter;
use App\Service\Report\AttendanceLateEarlyReportService as LateEarly;
use App\Service\Report\AttendanceLateEarlySource;
use App\Service\Report\AttendanceLeaveReportService;
use App\Service\Report\AttendanceMissingLogsExcelExporter;
use App\Service\Report\AttendanceMissingLogsReportService as MissingLogs;
use App\Service\Report\AttendanceMissingLogsSource;
use App\Service\Report\AttendanceOvertimeReportService;
use App\Service\Report\AttendanceTimesheetExcelExporter;
use App\Service\Report\AttendanceTimesheetReportService as Report;
use Cake\Http\Response;
use DateTimeImmutable;

class ReportsController extends AppController
{
    private const ACTIVITIES = [
        'overtime' => [AttendanceOvertimeReportService::class, 'Báo cáo tăng ca', 'tang_ca'],
        'leaves' => [AttendanceLeaveReportService::class, 'Báo cáo nghỉ phép', 'nghi_phep'],
        'duties' => [AttendanceDutyReportService::class, 'Báo cáo trực và ra trực', 'truc_va_ra_truc'],
    ];

    /** Overtime requests and calculated hours. */
    public function attendanceOvertime(): void
    {
        $this->activityPage('overtime');
    }

    /** Leave requests intersecting the selected period. */
    public function attendanceLeaves(): void
    {
        $this->activityPage('leaves');
    }

    /** Duty schedules, rests and saved credits. */
    public function attendanceDuties(): void
    {
        $this->activityPage('duties');
    }

    /** Use only the route selector, never a class or permission provided by the client. */
    private function authorizeActivity(string $report): WorkdaysTable
    {
        $this->request->allowMethod(['get']);
        if (!isset(self::ACTIVITIES[$report])) {
            throw new ApiProblemException('Báo cáo không hợp lệ.', 404);
        }
        $table = $this->fetchTable('Workdays');
        $this->Authorization->authorize($table, 'view' . ucfirst($report));

        return $table;
    }

    /** The same layout is used for each independently authorized page. */
    private function activityPage(string $report): void
    {
        $table = $this->authorizeActivity($report);
        [$class, $title] = self::ACTIVITIES[$report];
        $this->viewBuilder()->setTemplate('attendance_activity');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'report' => $report,
            'pageTitle' => $title,
            'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo chấm công']],
            'canExport' => $this->Authorization->can($table, 'export' . ucfirst($report)),
            'fields' => $class::fields(),
            'description' => $class::DESCRIPTION,
            'maxDays' => $class::MAX_DAYS,
            'defaults' => ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')],
        ]);
    }

    /** Construct the authorized report on the project connection. */
    private function activityService(string $report): AttendanceActivityReport
    {
        $class = self::ACTIVITIES[$report][0];

        return new $class(
            $this->fetchTable('WorkHistories'),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        );
    }

    /** Load only the catalogs for this page. */
    public function activityOptions(string $report = ''): void
    {
        $this->authorizeActivity($report);
        $this->respond($this->activityService($report)->options());
    }

    /** Employee selection is subject to the same organization-wide view permission. */
    public function activityEmployees(string $report = ''): void
    {
        $this->authorizeActivity($report);
        $query = $this->getStringQueryFilters(['keyword'], 100);
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $query['keyword']));
    }

    /** Normalize the same whitelist for all consumers. */
    private function activityFilters(string $report): array
    {
        $class = self::ACTIVITIES[$report][0];
        $fields = ['date_from', 'date_to', 'employee_id', ...array_keys($class::fields())];
        $filters = $this->getStringQueryFilters($fields, 64);
        foreach (['date_from', 'date_to'] as $field) {
            $filters[$field] = $this->parseDate($filters[$field]);
        }
        $id = function (mixed $value): int {
            if (!$this->isValidIntegerId($value, max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('Mã tham chiếu không hợp lệ.', 400);
            }

            return (int)$value;
        };
        foreach ($filters as $field => $value) {
            if (str_ends_with($field, '_id')) {
                $filters[$field] = $value === '' ? null : $id($value);
            }
        }
        $orgs = $this->request->getQuery('org_structure_ids', []);
        if (!is_array($orgs) || !array_is_list($orgs) || count($orgs) > 300) {
            throw new ApiProblemException('Chọn tối đa 300 bộ phận.', 400);
        }
        $filters['org_structure_ids'] = array_values(array_unique(array_map($id, $orgs)));

        return $filters;
    }

    /** Page and totals share the full filtered selection. */
    public function activityData(string $report = ''): void
    {
        $this->authorizeActivity($report);
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $tab = $this->getStringQueryFilters(['tab'], 16)['tab'] ?: 'detail';
        $this->respond($this->activityService($report)->build($this->activityFilters($report), (int)$page, $tab));
    }

    /** Re-run the filtered projection for one person before returning source details. */
    public function activityDetail(string $report = ''): void
    {
        $this->authorizeActivity($report);
        $filters = $this->activityFilters($report);
        $target = $this->getStringQueryFilters(['person', 'tab', 'key'], 80);
        if (!$this->isValidIntegerId($target['person'], max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('Nhân viên không hợp lệ.', 400);
        }
        $person = (int)$target['person'];
        if ($filters['employee_id'] && $filters['employee_id'] !== $person) {
            throw new ApiProblemException('Ngoài phạm vi báo cáo.', 404);
        }
        $filters['employee_id'] = $person;
        $this->respond($this->activityService($report)->build($filters, 1, $target['tab'], $target['key']));
    }

    /** Workbook formatting never changes report values. */
    public function activityExport(string $report = ''): Response
    {
        $table = $this->authorizeActivity($report);
        $this->Authorization->authorize($table, 'export' . ucfirst($report));
        $filters = $this->activityFilters($report);
        $version = $this->getStringQueryFilters(['version'], 64)['version'];
        $data = $this->activityService($report)->build($filters, null);
        if ($version !== '' && !hash_equals($data['version'], $version)) {
            throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại.', 409);
        }
        [, $title, $file] = self::ACTIVITIES[$report];
        $dates = str_replace('-', '', $filters['date_from'] . '_' . $filters['date_to']);

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            (new AttendanceActivityExcelExporter())->create($title, $data),
            "Bao_cao_{$file}_{$dates}.xlsx",
        );
    }

    /** Show only missing punches and anomalies on the initial search. */
    public function attendanceMissingLogs(): void
    {
        $table = $this->authorizeMissingLogs();
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => 'Báo cáo thiếu chấm công',
            'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo chấm công']],
            'canExport' => $this->Authorization->can($table, 'exportMissingLogs'),
            'statuses' => AttendanceMissingLogStatus::cases(),
            'columns' => MissingLogs::COLUMNS,
            'maxDays' => MissingLogs::MAX_DAYS,
            'defaults' => ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')],
        ]);
    }

    /** Reference lists authorized for this report only. */
    public function getAttendanceMissingLogsOptions(): void
    {
        $table = $this->authorizeMissingLogs();
        $this->respond([
            'orgs' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
            'positions' => OptionService::getList($this->fetchTable('Positions'), 'position_name'),
            'job_titles' => OptionService::getList($this->fetchTable('JobTitles'), 'job_title_name'),
            'locations' => OptionService::getReferenceList($table->getConnection(), 'locations'),
            'types' => OptionService::getList($this->fetchTable('EmployeeTypes'), 'employee_type_name'),
            'groups' => OptionService::getList($this->fetchTable('EmployeeGroups'), 'employee_group_name'),
            'shifts' => OptionService::getList($this->fetchTable('Shifts'), 'shift_name'),
        ]);
    }

    /** Bounded lookup independent of the other reports and employee management. */
    public function missingLogsEmployees(): void
    {
        $this->authorizeMissingLogs();
        $search = $this->getStringQueryFilters(['keyword'], 100);
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $search['keyword']));
    }

    /** Page rows and complete filtered totals. */
    public function getAttendanceMissingLogs(): void
    {
        $this->authorizeMissingLogs();
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $this->respond($this->missingLogsService()->build($this->missingLogsFilters(), (int)$page));
    }

    /** Never take an employee, shift or log window on trust from the modal. */
    public function getAttendanceMissingLogDetail(): void
    {
        $this->authorizeMissingLogs();
        $target = $this->getStringQueryFilters(['person', 'day', 'shift'], 12);
        if (
            !$this->isValidIntegerId($target['person'], max: Rules::MAX_UNSIGNED_ID)
            || !$this->isValidIntegerId($target['shift'], min: 0, max: Rules::MAX_UNSIGNED_ID)
        ) {
            throw new ApiProblemException('Nhân viên hoặc ca không hợp lệ.', 400);
        }
        $this->respond($this->missingLogsService()->detail(
            $this->missingLogsFilters(),
            (int)$target['person'],
            $this->parseDate($target['day']),
            (int)$target['shift'],
        ));
    }

    /** Check the submitted version before generating both sheets from the full selection. */
    public function exportAttendanceMissingLogs(): Response
    {
        $table = $this->authorizeMissingLogs();
        $this->Authorization->authorize($table, 'exportMissingLogs');
        $version = $this->getStringQueryFilters(['version'], 64)['version'];
        $report = $this->missingLogsService()->build($this->missingLogsFilters(), null);
        if ($version !== '' && !hash_equals($report['version'], $version)) {
            throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại trước khi xuất.', 409);
        }
        if (!$report['rows']) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }
        $filters = $report['filters'];

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            (new AttendanceMissingLogsExcelExporter())->create($report),
            'Bao_cao_thieu_cham_cong_' . str_replace('-', '', $filters['date_from'] . '_' . $filters['date_to'])
                . '.xlsx',
        );
    }

    /** Check report access before any employee or catalog query. */
    private function authorizeMissingLogs(): WorkdaysTable
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Workdays');
        $this->Authorization->authorize($table, 'viewMissingLogs');

        return $table;
    }

    /** Read-only evidence is loaded via the same connection as historical assignments. */
    private function missingLogsService(): MissingLogs
    {
        return new MissingLogs(new AttendanceMissingLogsSource(
            $this->fetchTable('WorkHistories'),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        ));
    }

    /** Shared request contract for web, detail and both sheets. */
    private function missingLogsFilters(): array
    {
        $ids = [
            'employee_id', 'position_id', 'job_title_id', 'location_id',
            'employee_type_id', 'employee_group_id', 'shift_id',
        ];
        $filters = $this->getStringQueryFilters([
            'date_from', 'date_to', 'status', 'review', 'adjustment', ...MissingLogs::FLAGS, ...$ids,
        ], 32);
        foreach (MissingLogs::FLAGS as $field) {
            if (!in_array($filters[$field], ['', '0', '1'], true)) {
                throw new ApiProblemException('Tùy chọn hiển thị không hợp lệ.', 422);
            }
            $filters[$field] = (int)$filters[$field];
        }
        $filters['date_from'] = $this->parseDate($filters['date_from']);
        $filters['date_to'] = $this->parseDate($filters['date_to']);
        $validateId = function (mixed $value): int {
            if (!$this->isValidIntegerId($value, max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID lọc không hợp lệ.', 400);
            }

            return (int)$value;
        };
        foreach ($ids as $field) {
            $filters[$field] = $filters[$field] === '' ? null : $validateId($filters[$field]);
        }
        $orgs = $this->request->getQuery('org_structure_ids', []);
        if (!is_array($orgs) || !array_is_list($orgs) || count($orgs) > 300) {
            throw new ApiProblemException('Chọn tối đa 300 bộ phận.', 400);
        }
        $filters['org_structure_ids'] = array_values(array_unique(array_map($validateId, $orgs)));

        return $filters;
    }

    /** Defaults highlight violations that might disappear after rounding. */
    public function attendanceLateEarly(): void
    {
        $table = $this->authorizeLateEarly();
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => 'Báo cáo đi trễ, về sớm',
            'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo chấm công']],
            'canExport' => $this->Authorization->can($table, 'exportLateEarly'),
            'violations' => LateEarly::VIOLATIONS,
            'columns' => LateEarly::COLUMNS,
            'bases' => LateEarly::BASIS,
            'bands' => LateEarly::BANDS,
            'sorts' => [...array_keys(AttendanceLateEarlySource::ORDER), ...LateEarly::MINUTES],
            'defaults' => ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')],
        ]);
    }

    /** Reference lists authorized for this report only. */
    public function getAttendanceLateEarlyOptions(): void
    {
        $table = $this->authorizeLateEarly();
        $this->respond([
            'orgs' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
            'positions' => OptionService::getList($this->fetchTable('Positions'), 'position_name'),
            'job_titles' => OptionService::getList($this->fetchTable('JobTitles'), 'job_title_name'),
            'locations' => OptionService::getReferenceList($table->getConnection(), 'locations'),
            'types' => OptionService::getList($this->fetchTable('EmployeeTypes'), 'employee_type_name'),
            'groups' => OptionService::getList($this->fetchTable('EmployeeGroups'), 'employee_group_name'),
            'shifts' => OptionService::getList($this->fetchTable('Shifts'), 'shift_name'),
        ]);
    }

    /** Bounded lookup independent of the other reports and employee management. */
    public function lateEarlyEmployees(): void
    {
        $this->authorizeLateEarly();
        $search = $this->getStringQueryFilters(['keyword'], 100);
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $search['keyword']));
    }

    /** Page rows and complete filtered totals. */
    public function getAttendanceLateEarly(): void
    {
        $this->authorizeLateEarly();
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $this->respond($this->lateEarlyData((int)$page));
    }

    /** Check the submitted version before generating both sheets from the full selection. */
    public function exportAttendanceLateEarly(): Response
    {
        $table = $this->authorizeLateEarly();
        $this->Authorization->authorize($table, 'exportLateEarly');
        $version = $this->getStringQueryFilters(['version'], 64)['version'];
        $report = $this->lateEarlyData(null);
        if ($version !== '' && !hash_equals($report['version'], $version)) {
            throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại trước khi xuất.', 409);
        }
        if (!$report['rows']) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }
        $filters = $report['filters'];

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            (new AttendanceLateEarlyExcelExporter())->create($report),
            "Tre_som_{$filters['date_from']}_{$filters['date_to']}_{$filters['minute_basis']}.xlsx",
        );
    }

    /** Check report access before any employee or catalog query. */
    private function authorizeLateEarly(): WorkdaysTable
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Workdays');
        $this->Authorization->authorize($table, 'viewLateEarly');

        return $table;
    }

    /** Both endpoints accept exactly the same dates, selectors, scope and ordering. */
    private function lateEarlyData(?int $page): array
    {
        $ids = [
            'employee_id', 'position_id', 'job_title_id', 'location_id',
            'employee_type_id', 'employee_group_id', 'shift_id',
        ];
        $defaults = [
            'minute_basis' => 'original',
            'violation_type' => 'any',
            'sort' => 'employee_code',
            'direction' => 'ASC',
        ];
        $filters = $this->getStringQueryFilters([
            'date_from', 'date_to', 'status', 'band', ...array_keys($defaults), ...$ids,
        ], 32);
        foreach ($defaults as $key => $default) {
            if ($filters[$key] === '') {
                $filters[$key] = $default;
            }
        }
        $filters['direction'] = strtoupper($filters['direction']);
        $filters['date_from'] = $this->parseDate($filters['date_from']);
        $filters['date_to'] = $this->parseDate($filters['date_to']);
        $validateId = function (mixed $value): int {
            if (!$this->isValidIntegerId($value, max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID lọc không hợp lệ.', 400);
            }

            return (int)$value;
        };
        foreach ($ids as $field) {
            $filters[$field] = $filters[$field] === '' ? null : $validateId($filters[$field]);
        }
        $orgs = $this->request->getQuery('org_structure_ids', []);
        if (!is_array($orgs) || !array_is_list($orgs) || count($orgs) > 300) {
            throw new ApiProblemException('Chọn tối đa 300 bộ phận.', 400);
        }
        $filters['org_structure_ids'] = array_values(array_unique(array_map($validateId, $orgs)));
        $service = new LateEarly(
            new AttendanceLateEarlySource($this->fetchTable('WorkHistories')),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        );

        return $service->build($filters, $page);
    }

    /** Apply the report policy before exposing filter controls or the export URL. */
    public function attendanceInOut(): void
    {
        $table = $this->authorizeInOut();
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => 'Báo cáo giờ vào/ra',
            'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo chấm công']],
            'canExport' => $this->Authorization->can($table, 'exportInOut'),
            'statuses' => InOutReport::STATUSES,
            'sorts' => AttendanceInOutSource::SORTS,
            'defaults' => ['date_from' => date('Y-m-01'), 'date_to' => date('Y-m-d')],
        ]);
    }

    /** Limit reference lists to the four assignment filters. */
    public function getAttendanceInOutOptions(): void
    {
        $table = $this->authorizeInOut();
        $this->respond([
            'orgs' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
            'positions' => OptionService::getList($this->fetchTable('Positions'), 'position_name'),
            'job_titles' => OptionService::getList($this->fetchTable('JobTitles'), 'job_title_name'),
            'locations' => OptionService::getReferenceList($table->getConnection(), 'locations'),
        ]);
    }

    /** Use the bounded lookup under the report permission. */
    public function inOutEmployees(): void
    {
        $this->authorizeInOut();
        $search = $this->getStringQueryFilters(['keyword'], 100);
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $search['keyword']));
    }

    /** Page numbers are one-based and count Workday rows. */
    public function getAttendanceInOut(): void
    {
        $this->authorizeInOut();
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $this->respond($this->inOutData((int)$page));
    }

    /** Verify the complete selection before opening the download stream. */
    public function exportAttendanceInOut(): Response
    {
        $table = $this->authorizeInOut();
        $this->Authorization->authorize($table, 'exportInOut');
        $options = $this->getStringQueryFilters(['layout', 'version'], 64);
        $layout = $options['layout'] === '' ? 'vertical' : $options['layout'];
        if (!in_array($layout, ['vertical', 'horizontal'], true)) {
            throw new ApiProblemException('Định dạng báo cáo không hợp lệ.', 422);
        }
        $report = $this->inOutData(null);
        if ($options['version'] !== '' && !hash_equals($report['version'], $options['version'])) {
            throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại trước khi xuất.', 409);
        }
        if (!$report['rows']) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }
        $filters = $report['filters'];

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            (new AttendanceInOutExcelExporter())->create($report, $layout),
            "Gio_vao_ra_{$filters['date_from']}_{$filters['date_to']}_$layout.xlsx",
        );
    }

    /** Protect page, lookup, options, rows and export with the same read grant. */
    private function authorizeInOut(): WorkdaysTable
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Workdays');
        $this->Authorization->authorize($table, 'viewInOut');

        return $table;
    }

    /** Normalize request types once for both the web page and the workbook. */
    private function inOutData(?int $page): array
    {
        $filters = $this->getStringQueryFilters([
            'date_from', 'date_to', 'employee_id', 'job_title_id', 'position_id', 'location_id',
            'attendance_status', 'attended_only', 'sort', 'direction',
        ], 32);
        $filters['date_from'] = $this->parseDate($filters['date_from']);
        $filters['date_to'] = $this->parseDate($filters['date_to']);
        $filters['sort'] = $filters['sort'] === '' ? 'employee_code' : $filters['sort'];
        $filters['direction'] = $filters['direction'] === '' ? 'ASC' : strtoupper($filters['direction']);
        if (!in_array($filters['attended_only'], ['', '0', '1'], true)) {
            throw new ApiProblemException('Điều kiện điểm danh không hợp lệ.', 422);
        }
        $filters['attended_only'] = (int)$filters['attended_only'];
        $orgs = $this->request->getQuery('org_structure_ids', []);
        if (!is_array($orgs) || !array_is_list($orgs) || count($orgs) > 300) {
            throw new ApiProblemException('Chọn tối đa 300 bộ phận.', 400);
        }
        $validateId = function (mixed $value): int {
            if (!$this->isValidIntegerId($value, max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID lọc không hợp lệ.', 400);
            }

            return (int)$value;
        };
        $filters['org_structure_ids'] = array_values(array_unique(array_map($validateId, $orgs)));
        foreach (['employee_id', 'job_title_id', 'position_id', 'location_id'] as $field) {
            $filters[$field] = $filters[$field] === '' ? null : $validateId($filters[$field]);
        }
        $service = new InOutReport(
            $this->fetchTable('WorkHistories'),
            new OrgStructureHierarchyService($this->fetchTable('OrgStructures')),
        );

        return $service->build($filters, $page);
    }

    /** Only full-report readers should receive this explicit permission. */
    public function attendanceTimesheet(): void
    {
        $table = $this->authorizeTimesheet();
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->set([
            'pageTitle' => 'Báo cáo bảng chấm công',
            'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo chấm công']],
            'canExport' => $this->Authorization->can($table, 'exportTimesheet'),
            'month' => date('Y-m'),
            'contracts' => Report::CONTRACTS,
            'states' => Report::STATES,
        ]);
    }

    /** Options are scoped to the same consumer as the report. */
    public function getAttendanceTimesheetOptions(): void
    {
        $table = $this->authorizeTimesheet();
        $this->respond([
            'orgs' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
            'locations' => OptionService::getReferenceList($table->getConnection(), 'locations'),
            'types' => OptionService::getList($this->fetchTable('EmployeeTypes'), 'employee_type_name'),
            'grades' => OptionService::getReferenceList($table->getConnection(), 'att_grade_types'),
        ]);
    }

    /** Bounded lookup, without granting Employees access. */
    public function timesheetEmployees(): void
    {
        $this->authorizeTimesheet();
        $search = $this->getStringQueryFilters(['keyword'], 100);
        $this->respond(OptionService::searchEmployees($this->fetchTable('Employees'), $search['keyword']));
    }

    /** Provide the complete canonical legend. */
    public function getAttendanceTimesheetLegend(): void
    {
        $table = $this->authorizeTimesheet();
        $report = new Report($table->getConnection());
        $period = $this->getStringQueryFilters(['period'], 21)['period'];
        if ($period === '') {
            $this->respond($report->legend(date('Y-m-d'), date('Y-m-d')));

            return;
        }
        $parts = explode('_', $period);
        if (count($parts) !== 2) {
            throw new ApiProblemException('Kỳ công không hợp lệ.', 422);
        }
        $from = $this->parseDate($parts[0]);
        $to = $this->parseDate($parts[1]);
        if ((new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days > 62) {
            throw new ApiProblemException('Khoảng tra cứu vượt phạm vi một kỳ công.', 422);
        }
        $this->respond($report->legend($from, $to));
    }

    /** The page size affects employee rows only. */
    public function getAttendanceTimesheet(): void
    {
        $table = $this->authorizeTimesheet();
        $filters = $this->filters($table);
        $page = $this->request->getQuery('page', '1');
        if (!$this->isValidIntegerId($page, max: 100000)) {
            throw new ApiProblemException('Trang không hợp lệ.', 400);
        }
        $this->respond((new Report($table->getConnection()))->build($filters, (int)$page));
    }

    /** Require the same month and period for the requested employee. */
    public function getAttendanceDayDetail(): void
    {
        $table = $this->authorizeTimesheet();
        $filters = $this->filters($table);
        $date = $this->getStringQueryFilters(['date'], 10)['date'];
        if (!$filters['employee_id'] || !$filters['period']) {
            throw new ApiProblemException('Thiếu nhân viên hoặc kỳ công.', 422);
        }
        $this->respond((new Report($table->getConnection()))->detail($filters, $this->parseDate($date)));
    }

    /** Re-read the complete selection. Refuse a stale export when the page supplied its digest. */
    public function exportAttendanceTimesheet(): Response
    {
        $table = $this->authorizeTimesheet();
        $this->Authorization->authorize($table, 'exportTimesheet');
        $filters = $this->filters($table);
        $version = $this->getStringQueryFilters(['version'], 64)['version'];
        $report = (new Report($table->getConnection()))->build($filters);
        if (!empty($report['choose_period'])) {
            throw new ApiProblemException('Hãy chọn một kỳ công trước khi xuất.', 422);
        }
        if ($version !== '' && !hash_equals($report['metadata']['version'], $version)) {
            throw new ApiProblemException('Dữ liệu đã thay đổi. Vui lòng tìm kiếm lại trước khi xuất.', 409);
        }
        if (!$report['metadata']['total']) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            (new AttendanceTimesheetExcelExporter())->create($report),
            'Bang_cham_cong_' . $filters['attendance_month'] . '.xlsx',
        );
    }

    /** Check authorization before opening any report query. */
    private function authorizeTimesheet(): AttendancesTable
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'viewTimesheet');

        return $table;
    }

    /** The same filter contract applies to data, detail and download. */
    private function filters(AttendancesTable $table): array
    {
        $filters = $this->getStringQueryFilters([
            'attendance_month', 'employee_id', 'period', 'keyword', 'state', 'contract_status',
        ], 100);
        if (
            !preg_match('/\A[1-9]\d{3}-(0[1-9]|1[0-2])\z/', $filters['attendance_month'])
            || ($filters['period'] !== '' && !preg_match('/\A\d{4}-\d\d-\d\d_\d{4}-\d\d-\d\d\z/', $filters['period']))
            || ($filters['state'] !== '' && !isset(Report::STATES[$filters['state']]))
            || ($filters['contract_status'] !== '' && !isset(Report::CONTRACTS[$filters['contract_status']]))
            || !mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")
        ) {
            throw new ApiProblemException('Tháng công hoặc điều kiện lọc không hợp lệ.', 422);
        }
        $references = [
            'employee_id' => 'employees',
            'org_structure_ids' => 'org_structures',
            'employee_type_ids' => 'employee_types',
            'location_ids' => 'locations',
            'grade_ids' => 'att_grade_types',
        ];
        foreach ($references as $field => $name) {
            $input = $this->request->getQuery($field, '');
            $ids = is_array($input) ? $input : ($input === '' ? [] : [$input]);
            if (!array_is_list($ids) || count($ids) > 300) {
                throw new ApiProblemException('Danh sách lọc không hợp lệ hoặc vượt 300 lựa chọn.', 400);
            }
            foreach ($ids as $id) {
                if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
                    throw new ApiProblemException('ID lọc không hợp lệ.', 400);
                }
            }
            $ids = array_values(array_unique(array_map('intval', $ids)));
            if ($ids) {
                $query = $table->getConnection()->selectQuery()->from($name)->select('id')
                    ->where(Rules::active($name))->where(['id IN' => $ids]);
                if (count($query->execute()->fetchAll('assoc')) !== count($ids)) {
                    throw new ApiProblemException('Giá trị lọc không còn hiệu lực.', 422);
                }
                if ($field === 'org_structure_ids') {
                    $tree = new OrgStructureHierarchyService($this->fetchTable('OrgStructures'));
                    $ids = array_values(array_unique([...$ids, ...$tree->getSelfAndDescendantIdsForMany($ids)]));
                }
            }
            $filters[$field] = $field === 'employee_id' ? ($ids[0] ?? null) : $ids;
        }

        return $filters;
    }

    /** Use the project's non-cacheable JSON envelope. */
    private function respond(array $data): void
    {
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }
}
