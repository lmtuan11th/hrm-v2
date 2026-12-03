<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\LeaveType;
use App\Model\Table\LeaveTypesTable;
use App\Service\AttendanceConfigurationRules as Rules;

class LeaveTypesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Loại nghỉ phép',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'leave_type', 'remove_holiday']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        $query = $table->find('visible');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['LeaveTypes.code LIKE' => $pattern, 'LeaveTypes.name LIKE' => $pattern]]);
        }
        if ($filters['leave_type'] !== '') {
            $query->where(['LeaveTypes.leave_type' => $filters['leave_type']]);
        }
        if ($filters['remove_holiday'] !== '') {
            if (!in_array($filters['remove_holiday'], ['0', '1'], true)) {
                throw new ApiProblemException('Điều kiện lọc ngày lễ không hợp lệ.', 400);
            }
            $query->where(['LeaveTypes.remove_holiday' => (int)$filters['remove_holiday']]);
        }
        $rows = $query->select([
            'LeaveTypes.id', 
            'LeaveTypes.code', 'LeaveTypes.name', 'LeaveTypes.leave_type', 'LeaveTypes.company_rate', 'LeaveTypes.insurance_rate', 'LeaveTypes.remove_holiday', 'LeaveTypes.description',
        ])->orderBy(['LeaveTypes.id' => 'DESC'])->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $this->getRecord($table, $id)->extract(['id', ...array_keys(LeaveType::WRITE_FIELDS)]);
        $this->setJsonResponse(['success' => true, 'data' => $row]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('LeaveTypes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa bản ghi đang được sử dụng.', 409);
            }
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: Rules::MAX_UNSIGNED_ID);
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

    private function saveRecord(LeaveTypesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, LeaveType::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): LeaveType|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            $this->applyAuditFields($row, maxActorId: Rules::MAX_UNSIGNED_ID);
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

    private function getRecord(LeaveTypesTable $table, int $id, bool $lock = false): LeaveType
    {
        $query = $table->find('visible')->where(['LeaveTypes.id' => $id]);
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
