<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeDuty;
use App\Model\Table\EmployeeDutiesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\DutyWorkflowService;
use App\Service\OptionService;
use DateTimeImmutable;

class EmployeeDutiesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        foreach (array_keys(DutyFields::TRANSITIONS) as $action) {
            $permissions[$action] = $this->Authorization->can($table, $action);
        }
        $this->set([
            'pageTitle' => 'Phân công trực nhân viên',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'employee_id', 'status', 'date_from', 'date_to']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . $filters['keyword'] . '%';
            $query->where(['OR' => [
                'EmployeeDuties.code LIKE' => $pattern,
                'EmployeeDuties.description LIKE' => $pattern,
            ]]);
        }
        if ($filters['employee_id'] !== '') {
            if (!$this->isValidIntegerId($filters['employee_id'], max: 2147483647)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where(['EmployeeDuties.employee_id' => (int)$filters['employee_id']]);
        }
        if ($filters['status'] !== '') {
            $query->where(['EmployeeDuties.status' => $filters['status']]);
        }
        DutyFields::applyDateFilter($query, 'EmployeeDuties.duty_date', $filters['date_from'], $filters['date_to']);
        $rows = $query->select(array_map($table->aliasField(...), ['id', 'code', 'duty_date', 'status', 'employee_id', 'duty_type_id', 'duty_policy_id']))
            ->orderBy(['EmployeeDuties.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, EmployeeDutiesTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'view');
        $connection = $table->getConnection();
        $this->setJsonResponse(['success' => true, 'data' => [
            'duty_types' => OptionService::getReferenceList($connection, 'duty_types', enabledOnly: true),
            'duty_policies' => OptionService::getReferenceList($connection, 'duty_policies', enabledOnly: true),
            'shifts' => OptionService::getReferenceList($connection, 'shifts'),
        ]]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'view');
        $row = $table->find('visible')->find('withNames')->where(['EmployeeDuties.id' => $this->requireId($id)])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys(EmployeeDuty::WRITE_FIELDS), 'employee_id', 'status', 'approved_by', 'approved_at']))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['stored_labels'] = [
            'duty_type_id' => $row['duty_type_name'],
            'duty_policy_id' => $row['policy_name'],
            'night_shift_id' => $row['shift_name'],
        ];
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, EmployeeDutiesTable::FORMATS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $previous = $this->record($table, $id);
            DutyFields::lockEmployee($table->getConnection(), (int)$previous->get('employee_id'));
            $row = $this->record($table, $id, lock: true);
            $this->assertSameEmployee($previous, $row);
            $this->assertEditable($table, $row);
            if ($table->hasRest((int)$row->id)) {
                throw new ApiProblemException('Bản ghi đang được tham chiếu.', 422);
            }
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                throw new ApiProblemException('Không thể xóa bản ghi.', 422);
            }
        });
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm.']);
    }

    public function submit(?string $id = null): void
    {
        $this->transition($id, 'submit');
    }

    public function approve(?string $id = null): void
    {
        $this->transition($id, 'approve');
    }

    public function reject(?string $id = null): void
    {
        $this->transition($id, 'reject');
    }

    public function cancel(?string $id = null): void
    {
        $this->transition($id, 'cancel');
    }

    public function calendar(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('EmployeeDuties'), 'view');
        $this->set(['pageTitle' => 'Lịch trực theo tháng', 'month' => date('Y-m')]);
    }

    public function getCalendar(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['month', 'employee_id']);
        $month = $filters['month'] !== '' ? $filters['month'] : date('Y-m');
        if (!DutyFields::validDate($month . '-01')) {
            throw new ApiProblemException('Tháng không hợp lệ.', 422);
        }
        $date = new DateTimeImmutable($month . '-01');
        $query = $table->find('visible')->find('withNames')->where([
            'EmployeeDuties.duty_date >=' => $date->format('Y-m-d'),
            'EmployeeDuties.duty_date <' => $date->modify('+1 month')->format('Y-m-d'),
        ]);
        if ($filters['employee_id'] !== '') {
            if (!$this->isValidIntegerId($filters['employee_id'])) {
                throw new ApiProblemException('Nhân viên không hợp lệ.', 422);
            }
            $query->where(['EmployeeDuties.employee_id' => (int)$filters['employee_id']]);
        }
        $rows = $query->select(['EmployeeDuties.id', 'EmployeeDuties.employee_id', 'EmployeeDuties.duty_date', 'EmployeeDuties.status'])
            ->orderBy(['EmployeeDuties.employee_id' => 'ASC', 'EmployeeDuties.duty_date' => 'ASC', 'EmployeeDuties.id' => 'ASC'])
            ->limit(5000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, EmployeeDutiesTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'month' => $month, 'days' => (int)$date->format('t')]);
    }

    private function transition(?string $id, string $action): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('EmployeeDuties');
        $this->Authorization->authorize($table, $action);
        (new DutyWorkflowService())->transition($table, $this->requireId($id), $action, $this->currentUserId());
        $this->setJsonResponse(['success' => true, 'message' => 'Đã cập nhật trạng thái.']);
    }

    private function saveRecord(EmployeeDutiesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, EmployeeDuty::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $id, $input): EmployeeDuty|false {
            $previous = $id === null ? null : $this->record($table, $id);
            $nextEmployeeId = $input['employee_id'] ?? $previous?->get('employee_id');
            $employees = array_unique(array_filter([(int)($previous?->get('employee_id') ?? 0),
                $this->isValidIntegerId($nextEmployeeId) ? (int)$nextEmployeeId : 0]));
            sort($employees);
            foreach ($employees as $employeeId) {
                DutyFields::lockEmployee($table->getConnection(), $employeeId);
            }
            $row = $id === null ? $table->newEmptyEntity() : $this->record($table, $id, lock: true);
            if ($previous !== null) {
                $this->assertSameEmployee($previous, $row);
            }
            if (!$row->isNew()) {
                $this->assertEditable($table, $row);
            }
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            if ($row->isNew()) {
                $row->set('status', 'Draft');
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                if (isset($row->getError('code')['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false, 'error_code' => 'DUPLICATE_CODE',
                        'message' => 'Mã đã tồn tại.', 'errors' => $row->getErrors(),
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');
                }

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => 'Đã lưu dữ liệu.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function assertEditable(EmployeeDutiesTable $table, EmployeeDuty $row): void
    {
        if (!in_array((string)$row->get('status'), DutyFields::EDITABLE_STATUSES, true)) {
            throw new ApiProblemException('Chỉ được sửa hoặc xóa bản ghi Nháp hoặc Từ chối.', 422);
        }
    }

    private function assertSameEmployee(EmployeeDuty $previous, EmployeeDuty $current): void
    {
        if ($previous->get('employee_id') !== $current->get('employee_id')) {
            throw new ApiProblemException('Bản ghi đã thay đổi. Vui lòng tải lại.', 409);
        }
    }

    private function record(EmployeeDutiesTable $table, int $id, bool $lock = false): EmployeeDuty
    {
        $query = $table->find('visible')->useWriteRole()->where([$table->aliasField('id') => $id]);
        if ($lock) {
            Rules::locked($query, $table->getConnection());
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }
    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: Rules::MAX_UNSIGNED_ID)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
