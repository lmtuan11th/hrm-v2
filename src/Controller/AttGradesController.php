<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttGrade;
use App\Model\Table\AttGradesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;

class AttGradesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Phân công phương thức tính công',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'employee_id', 'att_grade_type_id']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['AttGrades.code LIKE' => $pattern]);
        }
        foreach (['employee_id', 'att_grade_type_id'] as $field) {
            if ($filters[$field] !== '') {
                $max = $field === 'employee_id' ? 2147483647 : Rules::MAX_UNSIGNED_ID;
                if (!$this->isValidIntegerId($filters[$field], max: $max)) {
                    throw new ApiProblemException('ID bộ lọc không hợp lệ.', 400);
                }
                $query->where(['AttGrades.' . $field => (int)$filters[$field]]);
            }
        }
        $rows = $query->select([
            'AttGrades.id', 'AttGrades.code', 'AttGrades.date_effective', 'AttGrades.description',
        ])->orderBy(['AttGrades.id' => 'DESC'])->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => array_map(static fn(array $row): array => Rules::dates($row, ['date_effective']), $rows)]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $table->find('visible')->find('withNames')->where(['AttGrades.id' => $id])
            ->select(array_map(static fn(string $field): string => 'AttGrades.' . $field, ['id', ...array_keys(AttGrade::WRITE_FIELDS)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, ['date_effective'])]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => [
            'att_grade_types' => OptionService::getReferenceList($table->getConnection(), 'att_grade_types'),
        ]]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('AttGrades');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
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

    private function saveRecord(AttGradesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, AttGrade::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): AttGrade|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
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

    private function setSaveError(AttGrade $row): void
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

    private function getRecord(AttGradesTable $table, int $id, bool $lock = false): AttGrade
    {
        $query = $table->find('visible')->where(['AttGrades.id' => $id]);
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
