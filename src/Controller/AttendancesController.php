<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\AttendanceItemsTable;
use App\Model\Table\AttendancesTable;
use App\Service\AttendanceCalculationService;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\DutySnapshot;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use Cake\Datasource\EntityInterface;
use Cake\Database\Connection;
use DateTimeImmutable;
use DateTimeInterface;

class AttendancesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        $writeEnabled = AttendanceCalculationService::writesEnabled();
        foreach (['create', 'edit', 'delete'] as $key) {
            $permissions[$key] = $permissions[$key] && $writeEnabled;
        }
        $permissions['calculate'] = $this->Authorization->can($table, 'calculate');
        $this->set([
            'pageTitle' => 'Bảng công nhân viên',
            'breadcrumbs' => [['title' => 'Chấm công']],
            'attendancePermissions' => $permissions,
            'writeEnabled' => $writeEnabled,
            'currentMonth' => (new DateTimeImmutable())->format('Y-m'),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'view');
        $params = $this->getStringQueryFilters([
            'month', 'code', 'employee_id', 'pagenum', 'pagesize', 'sortdatafield', 'sortorder',
        ]);
        $query = $table->find('forDisplay');
        if ($params['month'] !== '') {
            $query->find('inMonth', month: $this->month($params['month']));
        }
        if ($params['employee_id'] !== '') {
            $query->where(['Attendances.employee_id' => $this->id($params['employee_id'], 'Nhân viên')]);
        }
        if ($params['code'] !== '') {
            $query->where(['Attendances.code LIKE' => '%' . addcslashes($params['code'], '%_\\') . '%']);
        }
        $orgIds = $this->organizationIds($this->request->getQuery('org_structure_ids', []));
        if ($orgIds !== []) {
            $query->where(['WorkHistories.org_structure_id IN' => $orgIds]);
        }

        $total = $query->count();
        $size = max(10, min(100, $this->pageNumber($params['pagesize'], 20)));
        $page = min($this->pageNumber($params['pagenum'], 0), max(0, (int)ceil($total / $size) - 1));
        $sortFields = [
            'id' => 'Attendances.id',
            'code' => 'Attendances.code',
            'attendance_month' => 'Attendances.attendance_month',
            'employee_name' => 'Employees.employee_name',
            'std_work_day' => 'Attendances.std_work_day',
            'real_work_day' => 'Attendances.real_work_day',
            'paid_work_day' => 'Attendances.paid_work_day',
        ];
        $sortField = $sortFields[$params['sortdatafield']] ?? 'Attendances.attendance_month';
        $sortOrder = strtoupper($params['sortorder']) === 'ASC' ? 'ASC' : 'DESC';
        $rows = $query->orderBy([$sortField => $sortOrder] + ['Attendances.id' => 'DESC'])
            ->limit($size)->offset($page * $size)->all()
            ->map(static fn(array $row): array => Rules::dates($row, ['attendance_month']))->toList();
        $snapshots = (new DutySnapshot($table->getConnection()))->load(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $row += DutySnapshot::summary($this->dutyDates($row, $snapshots));
        }
        unset($row);
        $this->setJsonResponse([
            'success' => true, 'total' => $total, 'data' => $rows, 'pagenum' => $page, 'pagesize' => $size,
        ]);
    }

    private function dutyDates(array $header, array $snapshots): array
    {
        return array_filter($snapshots[$header['id']] ?? [], static function (array $rows) use ($header): bool {
            foreach ($rows as $row) {
                if ((int)$row['employee_id'] !== (int)$header['employee_id']) {
                    return false;
                }
            }

            return true;
        });
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('Attendances'), 'view');
        $this->setJsonResponse(['success' => true, 'data' => ['org_structures' => $this->organizations()->getTreeOptions()]]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'view');
        $attendanceId = $this->id($id, 'Bảng công', Rules::MAX_UNSIGNED_ID);
        $header = $table->find('forDisplay', detail: true)->where(['Attendances.id' => $attendanceId])->first()
            ?? throw new ApiProblemException('Không tìm thấy bảng công.', 404);
        $items = $this->fetchTable('AttendanceItems')->find('forDisplay', attendanceId: $attendanceId)->all()
            ->map(static fn(array $row): array => Rules::dates($row, AttendanceItemsTable::DATETIMES))->toList();
        $names = [];
        foreach (['leave' => 'leave_types', 'overtime' => 'overtime_types'] as $kind => $reference) {
            $ids = [];
            for ($slot = 1; $slot <= ($kind === 'leave' ? 6 : 8); $slot++) {
                $ids[] = isset($header["{$kind}_type_id{$slot}"]) ? (int)$header["{$kind}_type_id{$slot}"] : null;
            }
            $names[$kind] = array_column(
                OptionService::getStoredReferenceOptions($table->getConnection(), $reference, $ids),
                'name',
                'id'
            );
        }
        $snapshots = (new DutySnapshot($table->getConnection()))->load([$attendanceId]);
        $dates = $this->dutyDates($header, $snapshots);
        $this->setJsonResponse([
            'success' => true,
            'data' => Rules::dates($header, ['attendance_month']) + DutySnapshot::summary($dates),
            'duty' => array_merge([], ...array_values($dates)),
            'items' => $items,
            'names' => $names,
        ]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'add');
        $this->saveManual($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'edit');
        $this->saveManual($table, $this->id($id, 'Bảng công', Rules::MAX_UNSIGNED_ID));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Attendances');
        $this->Authorization->authorize($table, 'delete');
        $this->requireWrites();
        $attendanceId = $this->id($id, 'Bảng công', Rules::MAX_UNSIGNED_ID);
        $employeeId = $this->headerEmployeeId($this->activeHeader($table, $attendanceId));
        $items = $this->fetchTable('AttendanceItems');
        $connection = $this->manualConnection($table);
        $actor = (string)$this->currentUserId();

        $connection->transactional(function () use ($connection, $table, $items, $attendanceId, $employeeId, $actor): void {
            DutyFields::lockEmployee($connection, $employeeId);
            $header = $this->lockedHeader($table, $attendanceId, $employeeId);
            $header->patch(['is_deleted' => true, 'modified_by' => $actor]);
            $table->saveOrFail($header, ['atomic' => false]);
            $items->updateAll(['is_deleted' => 1, 'modified_by' => $actor], [
                'attendance_id' => $attendanceId,
                'OR' => ['is_deleted' => 0, 'is_deleted IS' => null],
            ]);
        });

        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm bảng công và chi tiết.']);
    }

    public function calculate(): void
    {
        $this->request->allowMethod(['post']);
        $this->Authorization->authorize($this->fetchTable('Attendances'), 'calculate');
        $month = $this->month($this->request->getData('month'));
        $rawPreview = $this->request->getData('preview', true);
        if (!in_array($rawPreview, [true, false, 'true', 'false', 1, 0, '1', '0'], true)) {
            throw new ApiProblemException('Chế độ tính công không hợp lệ.', 422);
        }
        $preview = in_array($rawPreview, [true, 'true', 1, '1'], true);
        if (!$preview) {
            $this->requireWrites();
        }

        $ids = $this->ids($this->request->getData('employee_ids', []), 'Nhân viên');
        $orgIds = $this->organizationIds($this->request->getData('org_structure_ids', []));
        $scope = $this->request->getData('scope', $ids === [] ? null : 'selected');
        $validScope = match ($scope) {
            'selected' => $ids !== [] && $orgIds === [],
            'organization' => $ids === [] && $orgIds !== [],
            'all' => $ids === [] && $orgIds === [],
            default => false,
        };
        if (!$validScope) {
            throw new ApiProblemException('Chọn rõ phạm vi nhân viên, đơn vị hoặc tất cả.', 422);
        }
        if ($scope === 'organization') {
            $ids = array_map('intval', $this->fetchTable('Employees')->find()->select(['id'])
                ->where(Rules::active('Employees'))
                ->where([
                    'Employees.org_structure_id IN' => $orgIds,
                    'OR' => ['Employees.date_quit IS' => null, 'Employees.date_quit >=' => $month->format('Y-m-d 00:00:00')],
                ])->orderByAsc('Employees.id')->limit(AttendanceCalculationService::MAX_EMPLOYEES + 1)
                ->enableHydration(false)->all()->extract('id')->toList());
            if ($ids === []) {
                throw new ApiProblemException('Đơn vị đã chọn không có nhân viên trong phạm vi tính công.', 422);
            }
        }
        if (count($ids) > AttendanceCalculationService::MAX_EMPLOYEES) {
            throw new ApiProblemException('Chọn tối đa 100 nhân viên mỗi lần hoặc chọn rõ phạm vi tất cả.', 422);
        }
        if ($ids !== [] && $this->fetchTable('Employees')->find()->where(Rules::active('Employees'))
            ->where(['Employees.id IN' => $ids])->count() !== count($ids)) {
            throw new ApiProblemException('Danh sách chọn có nhân viên không tồn tại hoặc đã lưu trữ.', 422);
        }

        $result = (new AttendanceCalculationService($this->getTableLocator()))
            ->calculate($month->format('Y-m'), $ids, $this->currentUserId(), $preview);
        $employees = [];
        foreach (array_chunk(array_column($result['details'], 'employee_id'), 100) as $chunk) {
            $employees += $this->fetchTable('Employees')->find()->select(['id', 'code', 'employee_name'])
                ->where(['Employees.id IN' => $chunk])->enableHydration(false)->all()->indexBy('id')->toArray();
        }
        $this->setJsonResponse([
            'success' => true,
            'message' => $preview ? 'Đã xem trước kết quả tính công.' : 'Đã xử lý yêu cầu tính công.',
            'data' => $result,
            'employees' => $employees,
        ]);
    }

    private function saveManual(AttendancesTable $table, ?int $id = null): void
    {
        $this->requireWrites();
        $input = Rules::normalize(array_intersect_key(
            $this->request->getData(),
            array_fill_keys(AttendancesTable::MANUAL_FIELDS, true)
        ));
        if ($input === []) {
            throw new ApiProblemException('Cần ít nhất một trường bảng công hợp lệ.', 422);
        }

        $existing = $id !== null ? $this->activeHeader($table, $id) : null;
        $previousEmployeeId = $existing !== null ? $this->headerEmployeeId($existing) : null;
        $employeeId = $this->id(
            array_key_exists('employee_id', $input) ? $input['employee_id'] : $previousEmployeeId,
            'Nhân viên'
        );
        $monthEdited = array_key_exists('attendance_month', $input);
        $period = $monthEdited ? $this->manualMonth($input['attendance_month']) : $this->entityMonth($existing);
        if ($monthEdited) {
            $input['attendance_month'] = $period->format('Y-m-d 00:00:00');
        }
        if (array_key_exists('employee_id', $input)) {
            $input['employee_id'] = $employeeId;
        }

        $connection = $this->manualConnection($table);
        $entity = $connection->transactional(function () use (
            $connection, $table, $id, $previousEmployeeId, $employeeId, $period, $monthEdited, $input
        ): EntityInterface|false {
            $lockIds = $previousEmployeeId === null ? [$employeeId] : array_unique([$previousEmployeeId, $employeeId]);
            sort($lockIds, SORT_NUMERIC);
            foreach ($lockIds as $lockId) {
                DutyFields::lockEmployee($connection, $lockId);
            }

            $header = $id === null ? $table->newEmptyEntity() : $this->lockedHeader($table, $id, $previousEmployeeId);
            if (!$this->fetchTable('Employees')->find()->useWriteRole()->where(Rules::active('Employees'))
                ->where(['Employees.id' => $employeeId])->count() && $employeeId !== $previousEmployeeId) {
                throw new ApiProblemException('Nhân viên không tồn tại hoặc đã lưu trữ.', 422);
            }
            $currentPeriod = $id === null ? $period : $this->entityMonth($header);
            $targetPeriod = $monthEdited ? $period : $currentPeriod;
            if (
                $id !== null && ($employeeId !== $previousEmployeeId || $currentPeriod != $targetPeriod)
                && $this->fetchTable('AttendanceItems')->find('forAttendance', attendanceId: $id)->useWriteRole()->count() > 0
            ) {
                throw new ApiProblemException('Không thể đổi nhân viên hoặc tháng khi bảng công đã có chi tiết.', 422);
            }

            $duplicate = $table->find('visible')->find('inMonth', month: $targetPeriod)->useWriteRole()
                ->where(['Attendances.employee_id' => $employeeId]);
            if ($id !== null) {
                $duplicate->where(['Attendances.id !=' => $id]);
            }
            if ($duplicate->count() > 0) {
                throw new ApiProblemException('Nhân viên đã có bảng công của tháng này.', 409);
            }

            $table->patchEntity($header, $input, ['fields' => AttendancesTable::MANUAL_FIELDS]);
            if ($header->hasErrors()) {
                $this->setEntityErrorResponse($header, 'Dữ liệu bảng công chưa hợp lệ.');
                return false;
            }
            $actor = (string)$this->currentUserId();
            $header->patch($id === null ? ['created_by' => $actor, 'is_deleted' => 0] : ['modified_by' => $actor]);
            return $table->saveOrFail($header, ['atomic' => false]);
        });

        if ($entity !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Đã thêm bảng công.' : 'Đã cập nhật bảng công.',
                'data' => ['id' => (int)$entity->get('id')],
            ]);
        }
    }

    private function activeHeader(AttendancesTable $table, int $id): EntityInterface
    {
        return $table->find('visible')->useWriteRole()->where(['Attendances.id' => $id])->first()
            ?? throw new ApiProblemException('Không tìm thấy bảng công.', 404);
    }

    private function manualConnection(AttendancesTable $table): Connection
    {
        $connection = $table->getConnection();
        if (
            $this->fetchTable('Employees')->getConnection() !== $connection
            || $this->fetchTable('AttendanceItems')->getConnection() !== $connection
        ) {
            throw new \RuntimeException('Attendance tables must share a connection.');
        }

        return $connection;
    }

    private function lockedHeader(AttendancesTable $table, int $id, int $employeeId): EntityInterface
    {
        $header = $this->activeHeader($table, $id);
        if ($this->headerEmployeeId($header) !== $employeeId) {
            throw new ApiProblemException('Bảng công đã được thay đổi. Tải lại danh sách trước khi tiếp tục.', 409);
        }
        if ($table->hasDutySnapshots($id)) {
            throw new ApiProblemException('Bảng công đã liên kết kết quả công ra trực.', 409);
        }

        return $header;
    }

    private function headerEmployeeId(EntityInterface $header): int
    {
        return $this->id($header->get('employee_id'), 'Nhân viên');
    }

    private function entityMonth(?EntityInterface $entity): DateTimeImmutable
    {
        $value = $entity?->get('attendance_month');
        return $this->month($value instanceof DateTimeInterface ? $value->format('Y-m') : substr((string)$value, 0, 7));
    }

    private function manualMonth(mixed $value): DateTimeImmutable
    {
        if (is_string($value) && preg_match('/\A\d{4}-\d{2}-01 00:00:00\z/', $value)) {
            $value = substr($value, 0, 7);
        }

        return $this->month($value);
    }

    private function month(mixed $value): DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/\A[1-9]\d{3}-(?:0[1-9]|1[0-2])\z/', $value)) {
            throw new ApiProblemException('Tháng công phải có dạng YYYY-MM.', 422);
        }

        return new DateTimeImmutable($value . '-01 00:00:00');
    }

    private function requireWrites(): void
    {
        if (!AttendanceCalculationService::writesEnabled() || $this->currentUserId() <= 0) {
            throw new ApiProblemException('Môi trường này chưa cho phép ghi kết quả bảng công.', 403);
        }
    }

    private function pageNumber(string $value, int $default): int
    {
        if ($value !== '' && !$this->isValidIntegerId($value, min: 0)) {
            throw new ApiProblemException('Thông tin phân trang không hợp lệ.', 422);
        }

        return $value === '' ? $default : (int)$value;
    }

    private function organizations(): OrgStructureHierarchyService
    {
        return new OrgStructureHierarchyService($this->fetchTable('OrgStructures'));
    }

    private function organizationIds(mixed $values): array
    {
        $ids = $this->ids($values, 'Đơn vị', Rules::MAX_UNSIGNED_ID);
        if ($ids === []) {
            return [];
        }
        $expanded = $this->organizations()->getSelfAndDescendantIdsForMany($ids);
        if (array_diff($ids, $expanded) !== []) {
            throw new ApiProblemException('Đơn vị không tồn tại hoặc đã lưu trữ.', 422);
        }

        return $expanded;
    }

    private function ids(mixed $values, string $label, int $max = 2147483647): array
    {
        if (!is_array($values) || !array_is_list($values)) {
            throw new ApiProblemException($label . ' phải là danh sách ID.', 422);
        }

        return array_values(array_unique(array_map(fn(mixed $value): int => $this->id($value, $label, $max), $values)));
    }

    private function id(mixed $value, string $label, int $max = 2147483647): int
    {
        if (!$this->isValidIntegerId($value, max: $max)) {
            throw new ApiProblemException($label . ' không hợp lệ.', 422);
        }

        return (int)$value;
    }
}
