<?php
declare(strict_types=1);

namespace App\Controller;

use App\Enum\LeaveDurationType;
use App\Exception\ApiProblemException;
use App\Model\Entity\LeaveDay;
use App\Model\Table\LeaveDaysTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;

class LeaveDaysController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Nghỉ phép',
            'durationTypes' => array_column(LeaveDurationType::options(), 'name', 'id'),
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters([
            'code', 'status', 'date_from', 'date_to', 'employee_id', 'leave_type_id',
        ]);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible')->find('withNames');
        foreach (['code', 'status'] as $field) {
            if ($filters[$field] !== '') {
                $query->where([$table->aliasField($field) . ' LIKE' => '%' . $filters[$field] . '%']);
            }
        }
        foreach (['employee_id', 'leave_type_id'] as $field) {
            if ($filters[$field] === '') {
                continue;
            }
            if (!$this->isValidIntegerId($filters[$field])) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 422);
            }
            $query->where([$table->aliasField($field) => (int)$filters[$field]]);
        }
        Rules::filterDateRange($query, 'LeaveDays.date_start', $filters['date_from'], $filters['date_to']);
        $rows = $query->select(array_map($table->aliasField(...), [
            'id', 'code', 'date_start', 'date_end', 'duration_type',
            'status', 'is_feedback', 'is_send_mail', 'date_inform', 'description',
            'created',
        ]))->orderBy(['LeaveDays.date_start' => 'DESC', 'LeaveDays.id' => 'DESC'])
            ->enableHydration(false)->all()
            ->map(static function (array $row): array {
                $row['duration_type_label'] = LeaveDurationType::labelOf($row['duration_type']);

                return Rules::dates($row, LeaveDaysTable::DATES);
            })->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $table->find('visible')->find('withNames')->where(['LeaveDays.id' => $id])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys(LeaveDay::WRITE_FIELDS)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $row['stored_labels'] = [
            'leave_type_id' => $row['leave_type_name'] ?: $row['leave_type_code'],
            'duration_type' => LeaveDurationType::labelOf($row['duration_type']),
        ];
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, LeaveDaysTable::DATES)]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'view');
        $connection = $table->getConnection();
        $this->setJsonResponse(['success' => true, 'data' => [
            'leave_types' => OptionService::getReferenceList($connection, 'leave_types', nullIsActive: false),
        ]]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('LeaveDays');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: 2147483647);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                $this->setEntityErrorResponse($row, 'Không thể xóa bản ghi.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa bản ghi.']);
        }
    }

    private function saveRecord(LeaveDaysTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, LeaveDay::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        if ($id === null) {
            foreach (['is_feedback', 'is_send_mail', 'is_document_ins', 'is_pregnant'] as $field) {
                $input[$field] ??= false;
            }
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): LeaveDay|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            $this->applyAuditFields($row, maxActorId: 2147483647);
            if ($row->isNew()) {
                $row->unset('modified_by');
            }
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu dữ liệu.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function getRecord(LeaveDaysTable $table, int $id, bool $lock = false): LeaveDay
    {
        $query = $table->find('visible')->where(['LeaveDays.id' => $id]);
        if ($lock) {
            Rules::locked($query, $table->getConnection());
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: 2147483647)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
