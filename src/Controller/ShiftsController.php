<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Shift;
use App\Model\Table\ShiftsTable;
use App\Service\AttendanceConfigurationRules as Rules;

class ShiftsController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Ca làm việc',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'is_night_shift']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        $query = $table->find('visible');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['Shifts.code LIKE' => $pattern, 'Shifts.shift_name LIKE' => $pattern]]);
        }
        if ($filters['is_night_shift'] !== '') {
            if (!in_array($filters['is_night_shift'], ['0', '1'], true)) {
                throw new ApiProblemException('Điều kiện lọc ca đêm không hợp lệ.', 400);
            }
            $query->where(['Shifts.is_night_shift' => (int)$filters['is_night_shift']]);
        }
        $rows = $query->select([
            'Shifts.id', 
            'Shifts.code', 'Shifts.shift_name', 'Shifts.statistic_code', 'Shifts.time_start', 'Shifts.time_end', 'Shifts.work_hours', 'Shifts.paid_hours', 'Shifts.is_night_shift',
        ])->orderBy(['Shifts.id' => 'DESC'])->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => array_map(static fn(array $row): array => Rules::dates($row, ShiftsTable::TIME_FIELDS), $rows)]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $this->getRecord($table, $id)->extract(['id', ...array_keys(Shift::WRITE_FIELDS)]);
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, ShiftsTable::TIME_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Shifts');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa bản ghi đang được sử dụng.', 409);
            }
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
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

    private function saveRecord(ShiftsTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, Shift::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): Shift|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
            $input = $table->expandTimeInputs($input, $row);
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setSaveError($row);

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu dữ liệu.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function setSaveError(Shift $row): void
    {
        if (isset($row->getError('code')['uniqueActiveCode'])) {
            $this->setJsonResponse([
                'success' => false,
                'message' => 'Mã đã tồn tại trong danh mục.',
                'error_code' => 'DUPLICATE_CODE',
                'errors' => $row->getErrors(),
            ], 409);

            return;
        }
        $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');
    }

    private function getRecord(ShiftsTable $table, int $id, bool $lock = false): Shift
    {
        $query = $table->find('visible')->where(['Shifts.id' => $id]);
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
