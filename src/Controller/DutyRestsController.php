<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DutyRest;
use App\Model\Table\DutyRestsTable;
use App\Model\Table\EmployeeDutiesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\DutyWorkflowService;

class DutyRestsController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        foreach (array_keys(DutyFields::TRANSITIONS) as $action) {
            $permissions[$action] = $this->Authorization->can($table, $action);
        }
        $this->set([
            'pageTitle' => 'Đăng ký ra trực',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyRests');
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
                'DutyRests.description LIKE' => $pattern,
                'DutyRests.employee_duty_id LIKE' => $pattern,
            ]]);
        }
        if ($filters['employee_id'] !== '') {
            if (!$this->isValidIntegerId($filters['employee_id'], max: 2147483647)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where(['DutyRests.employee_id' => (int)$filters['employee_id']]);
        }
        if ($filters['status'] !== '') {
            $query->where(['DutyRests.status' => $filters['status']]);
        }
        DutyFields::applyDateFilter($query, 'DutyRests.rest_date', $filters['date_from'], $filters['date_to']);
        $rows = $query->select(array_map($table->aliasField(...), ['id', 'rest_date', 'rest_type', 'status', 'is_suggested', 'employee_id', 'employee_duty_id']))
            ->orderBy(['DutyRests.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, DutyRestsTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'view');
        /** @var EmployeeDutiesTable $duties */
        $duties = $this->fetchTable('EmployeeDuties');
        $rows = $duties->find('approvedNight')
            ->select(['EmployeeDuties.id', 'EmployeeDuties.code', 'EmployeeDuties.duty_date'])
            ->orderBy(['EmployeeDuties.duty_date' => 'DESC', 'EmployeeDuties.id' => 'DESC'])
            ->limit(1500)->enableHydration(false)->all();
        $this->setJsonResponse(['success' => true, 'data' => [
            'approved_night_duties' => $rows->map(static fn(array $row): array => [
                'id' => (int)$row['id'],
                'name' => implode(' · ', array_filter([
                    $row['employee_name'], $row['code'], DutyFields::day($row['duty_date']),
                ])),
            ])->toList(),
        ]]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'view');
        $row = $table->find('visible')->find('withNames')->where(['DutyRests.id' => $this->requireId($id)])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys(DutyRest::WRITE_FIELDS), 'employee_id', 'status', 'approved_by', 'approved_at', 'rest_date', 'is_suggested']))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['stored_labels']['employee_duty_id'] = implode(' · ', array_filter([
            $row['employee_name'], $row['source_code'], DutyFields::day($row['source_duty_date']),
        ]));
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, DutyRestsTable::FORMATS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $previous = $this->record($table, $id);
            DutyFields::lockEmployee($table->getConnection(), (int)$previous->get('employee_id'));
            $row = $this->record($table, $id, lock: true);
            $this->assertSameEmployee($previous, $row);
            $this->assertEditable($table, $row);
            if ($table->hasSnapshot((int)$row->id)) {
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

    private function transition(?string $id, string $action): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('DutyRests');
        $this->Authorization->authorize($table, $action);
        (new DutyWorkflowService())->transition($table, $this->requireId($id), $action, $this->currentUserId());
        $this->setJsonResponse(['success' => true, 'message' => 'Đã cập nhật trạng thái.']);
    }

    private function saveRecord(DutyRestsTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, DutyRest::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $id, $input): DutyRest|false {
            $previous = $id === null ? null : $this->record($table, $id);
            $sourceId = $input['employee_duty_id'] ?? $previous?->get('employee_duty_id');
            $source = $this->isValidIntegerId($sourceId, max: Rules::MAX_UNSIGNED_ID)
                ? $table->approvedNightDuty((int)$sourceId) : null;
            $nextEmployeeId = $source?->get('employee_id');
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
            $source = $table->approvedNightDuty((int)$row->get('employee_duty_id'));
            if ($source === null) {
                $row->setError('employee_duty_id', ['eligibility' => 'Chọn lịch trực đêm đã được duyệt.']);
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            if ((int)$source->get('employee_id') !== (int)$nextEmployeeId) {
                throw new ApiProblemException('Lịch trực nguồn đã thay đổi. Vui lòng tải lại.', 409);
            }
            $row->set('employee_id', (int)$source->get('employee_id'));
            $row->set('rest_date', DutyFields::nextDay($source->get('duty_date')));
            if ($row->isNew()) {
                $row->set('status', 'Draft');
                $row->set('is_suggested', false);
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');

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

    private function assertEditable(DutyRestsTable $table, DutyRest $row): void
    {
        if (!in_array((string)$row->get('status'), DutyFields::EDITABLE_STATUSES, true)) {
            throw new ApiProblemException('Chỉ được sửa hoặc xóa bản ghi Nháp hoặc Từ chối.', 422);
        }
    }

    private function assertSameEmployee(DutyRest $previous, DutyRest $current): void
    {
        if ($previous->get('employee_id') !== $current->get('employee_id')) {
            throw new ApiProblemException('Bản ghi đã thay đổi. Vui lòng tải lại.', 409);
        }
    }

    private function record(DutyRestsTable $table, int $id, bool $lock = false): DutyRest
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
