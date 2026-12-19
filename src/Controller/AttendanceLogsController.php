<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttendanceLog;
use App\Model\Table\AttendanceLogsTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceLogSyncService;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;

class AttendanceLogsController extends AppController
{
    private const PAGE_SIZE = 100;

    /** Apply the action policy before reading either database. */
    private function logs(string $action, string $method = 'get'): AttendanceLogsTable
    {
        $this->request->allowMethod([$method]);
        $table = $this->fetchTable('AttendanceLogs');
        $this->Authorization->authorize($table, $action);

        return $table;
    }

    /** Expose only actions available to the current identity. */
    public function index(): void
    {
        $table = $this->logs('index');
        $this->set([
            'pageTitle' => 'Dữ liệu máy chấm công',
            'breadcrumbs' => [['title' => 'Chấm công'], ['title' => 'Dữ liệu chấm công']],
            'permissions' => $this->getCrudPermissions($table) + [
                'sync' => $this->Authorization->can($table, 'syncAttendanceLog'),
            ],
            'dateFrom' => date('Y-m-01'),
            'dateTo' => date('Y-m-t'),
        ]);
    }

    /** Load organizational and device options without opening the SQL Server connection. */
    public function getOptions(): void
    {
        $table = $this->logs('view');
        $locations = OptionService::getReferenceList($table->getConnection(), 'locations');
        $service = new AttendanceLogSyncService($table, $this->getTableLocator());
        $this->setJsonResponse(['success' => true, 'data' => [
            'org_structures' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))
                ->getTreeOptions(),
            'locations' => $locations,
            'devices' => array_values($service->devices($locations)),
        ]]);
    }

    /** Bound the employee picker to the log viewer permission. */
    public function lookup(): void
    {
        $this->logs('view');
        $keyword = $this->getStringQueryFilters(['keyword'], 100)['keyword'];
        $this->setJsonResponse([
            'success' => true,
            'data' => OptionService::searchEmployees($this->fetchTable('Employees'), $keyword),
        ]);
    }

    /** Page the matching logs on the server with a stable ID tie-breaker. */
    public function getList(): void
    {
        $table = $this->logs('view');
        $filters = $this->getStringQueryFilters([
            'date_from', 'date_to', 'employee_id', 'location_id', 'machine_no', 'log_type',
            'keyword', 'origin', 'page', 'sort_by', 'sort_dir',
        ], 100);
        foreach (['employee_id', 'location_id', 'page'] as $field) {
            if ($filters[$field] !== '') {
                $this->requireId($filters[$field]);
            }
        }
        $service = new AttendanceLogSyncService($table, $this->getTableLocator());
        $filters['org_structure_ids'] = $service->organizationIds($this->request->getQuery('org_structure_ids', []));
        $sort = match ($filters['sort_by']) {
            'employee_code' => 'Employees.code',
            'employee_name' => 'Employees.employee_name',
            'org_name' => 'Units.org_structure_name',
            'card_code', 'machine_no', 'log_type', 'modified_by' => 'AttendanceLogs.' . $filters['sort_by'],
            default => 'AttendanceLogs.time_log',
        };
        $dir = strtolower($filters['sort_dir']) === 'asc' ? 'ASC' : 'DESC';
        $query = $table->find('filtered', filters: $filters);
        $total = $query->count();
        $page = min(max(1, (int)$filters['page']), max(1, (int)ceil($total / self::PAGE_SIZE)));
        $rows = $query->orderBy([$sort => $dir, 'AttendanceLogs.id' => 'DESC'])
            ->limit(self::PAGE_SIZE)->offset(($page - 1) * self::PAGE_SIZE)
            ->all()->map($this->formatRow(...))->toList();
        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'page' => $page,
            'total' => $total,
            'page_size' => self::PAGE_SIZE,
        ]);
    }

    /** Validate unsigned log IDs and numeric query filters. */
    private function requireId(mixed $value): int
    {
        if (!$this->isValidIntegerId($value, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID hoặc số trang không hợp lệ.', 422);
        }

        return (int)$value;
    }

    /** Keep wall-clock timestamps and derive the source from the stored code. */
    private function formatRow(array $row): array
    {
        $row['origin'] = AttendanceLog::origin($row['code']);

        return Rules::dates($row, ['time_log', 'created', 'modified']);
    }

    /** Read one visible event with employee and audit details. */
    public function view(?string $id = null): void
    {
        $row = $this->logs('view')->find('forDisplay')->where(['AttendanceLogs.id' => $this->requireId($id)])
            ->first() ?? throw new ApiProblemException('Không tìm thấy nhật ký.', 404);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatRow($row)]);
    }

    /** Create a manual entry with server-owned provenance. */
    public function add(): void
    {
        $this->saveManual($this->logs('add', 'post'), null);
    }

    /** Apply a partial update to an existing manual entry. */
    public function edit(?string $id = null): void
    {
        $this->saveManual($this->logs('edit', 'put'), $this->requireId($id));
    }

    /** Lock the original event and check its calculated dates before any change. */
    private function forChange(AttendanceLogsTable $table, int $id, bool $delete = false): AttendanceLog
    {
        $query = $table->find('visible')->where(['AttendanceLogs.id' => $id]);
        $log = Rules::locked($query, $table->getConnection())->first()
            ?? throw new ApiProblemException('Không tìm thấy nhật ký.', 404);
        $origin = AttendanceLog::origin($log->code);
        if (!$log->time_log || !$log->employee_id || $origin === 'legacy' || (!$delete && $origin !== 'manual')) {
            throw new ApiProblemException('Không thể điều chỉnh trực tiếp nhật ký này.', 409);
        }
        $table->assertMutable($log);

        return $log;
    }

    /** Keep the original badge snapshot unless the employee changes. */
    private function saveManual(AttendanceLogsTable $table, ?int $id): void
    {
        $fields = AttendanceLog::MANUAL_FIELDS;
        $data = array_intersect_key($this->request->getData(), array_flip($fields));
        if (!$data || (array_key_exists('employee_id', $data) && !$this->isValidIntegerId($data['employee_id']))) {
            throw new ApiProblemException('Vui lòng chọn nhân viên và nhập dữ liệu hợp lệ.', 422);
        }
        Rules::write($table->getConnection(), function () use ($table, $id, $fields, $data): void {
            $log = $id ? $this->forChange($table, $id) : $table->newEmptyEntity();
            $table->patchEntity($log, Rules::normalize($data), [
                'fields' => $fields,
                'accessibleFields' => array_fill_keys($fields, true),
                'associated' => [],
            ]);
            if ($log->hasErrors()) {
                $this->setEntityErrorResponse($log, 'Nhật ký không hợp lệ.');

                return;
            }
            if (!$id || $log->isDirty('employee_id')) {
                $employee = $this->fetchTable('Employees')->find()->select(['card_code'])
                    ->where(Rules::active('Employees'))->where(['Employees.id' => $log->employee_id])->first()
                    ?? throw new ApiProblemException('Nhân viên không tồn tại hoặc đã lưu trữ.', 422);
                $log->set('card_code', $employee->card_code);
            }
            if (!$id) {
                $log->set('code', 'MAN:' . bin2hex(random_bytes(14)));
                $log->set('status_type', 'Valid');
            }
            $table->assertMutable($log);
            $this->applyAuditFields($log);
            $table->saveOrFail($log, ['associated' => []]);
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu nhật ký.', 'data' => ['id' => $log->id]]);
        });
    }

    /** Retain the event key so a later import cannot restore the row. */
    public function delete(?string $id = null): void
    {
        $table = $this->logs('delete', 'delete');
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $log = $this->forChange($table, $this->requireId($id), true);
            $log->set('is_deleted', true);
            $this->applyAuditFields($log);
            $table->saveOrFail($log, ['associated' => []]);
        });
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa nhật ký.']);
    }

    /** Report committed counts even when a later batch fails. */
    public function syncAttendanceLog(): void
    {
        $service = new AttendanceLogSyncService($this->logs('syncAttendanceLog', 'post'), $this->getTableLocator());
        $input = $this->request->getData();
        unset($input['_csrfToken']);
        $result = $service->sync($input, $this->currentUserId());
        $response = [
            'success' => !isset($result['error_stage']),
            'message' => match ($result['error_stage'] ?? '') {
                'source' => 'Không đọc được nguồn máy chấm công. Kiểm tra kết nối và cấu hình.',
                'batch' => 'Đã dừng tải do lỗi xử lý lô. Các lô đã lưu được giữ nguyên.',
                default => $result['status'] === 'partial' ? 'Đã tải, có log cần đối soát.' : 'Đã hoàn tất tải log.',
            },
            'data' => $result,
        ];
        if (!$response['success']) {
            $response['error_code'] = 'ATTENDANCE_LOG_SYNC_FAILED';
        }
        // Return the job outcome and committed counts. ApiErrorMiddleware redacts every 5xx body.
        $this->setJsonResponse($response, $response['success'] ? 200 : 409);
    }
}
