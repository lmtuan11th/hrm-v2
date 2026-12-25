<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\AttGradeType;
use App\Model\Table\AttGradeTypesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\AttendanceFormulaRegistry;
use App\Service\OptionService;
use RuntimeException;

class AttGradeTypesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Loại phương thức tính công',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
            'dailyFormulaAvailable' => $table->dailyFormulaAvailable(),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'tracking_method_type', 'method_count_type']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        $query = $table->find('visible');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['AttGradeTypes.code LIKE' => $pattern, 'AttGradeTypes.att_grade_name LIKE' => $pattern]]);
        }
        foreach (['tracking_method_type' => ['InOut', 'NoInOut'], 'method_count_type' => ['Addition', 'Subtraction']] as $field => $allowed) {
            $value = $filters[$field];
            if ($value !== '') {
                if (!in_array($value, $allowed, true)) {
                    throw new ApiProblemException('Điều kiện lọc không hợp lệ.', 400);
                }
                $query->where(['AttGradeTypes.' . $field => $value]);
            }
        }
        $rows = $query->select([
            'AttGradeTypes.id', 
            'AttGradeTypes.code', 'AttGradeTypes.att_grade_name', 'AttGradeTypes.tracking_method_type', 'AttGradeTypes.method_count_type', 'AttGradeTypes.description',
        ])->orderBy(['AttGradeTypes.id' => 'DESC'])->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => $rows]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $this->getRecord($table, $id)->extract(['id', ...array_keys(AttGradeType::WRITE_FIELDS)]);
        $connection = $table->getConnection();
        $references = array_fill_keys(AttGradeTypesTable::SHIFT_FIELDS, 'shifts')
            + array_fill_keys(AttGradeTypesTable::LEAVE_FIELDS, 'leave_types');
        foreach ($references as $field => $type) {
            $id = (int)($row[$field] ?? 0);
            if ($id > 0) {
                $label = OptionService::findReferenceOption($connection, $type, $id, includeDeleted: true);
                $row['stored_labels'][$field] = $label['name'] ?? $label['code'] ?? null;
            }
        }
        $this->setJsonResponse(['success' => true, 'data' => $row]);
    }

    /** Read formula guidance with the same permission as grade details. */
    public function getFormulaMetadata(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('AttGradeTypes'), 'view');
        $this->setJsonResponse(['success' => true, 'data' => (new AttendanceFormulaRegistry())->metadata()]);
    }

    /** Validate an expression or run an isolated trial without writing attendance. */
    public function testFormula(): void
    {
        $this->request->allowMethod(['post']);
        $this->Authorization->authorize($this->fetchTable('AttGradeTypes'), 'view');
        $field = $this->request->getData('field');
        $expression = $this->request->getData('expression');
        $values = $this->request->getData('values');
        $registry = new AttendanceFormulaRegistry();
        try {
            if (!is_string($field) || !is_string($expression) || ($values !== null && !is_array($values))) {
                throw new RuntimeException('Vui lòng nhập nhóm công thức, biểu thức và giá trị hợp lệ.');
            }
            $result = $values === null
                ? ['variables' => $registry->validate($field, $expression)]
                : $registry->test($field, $expression, $values);
            $this->setJsonResponse([
                'success' => true,
                'message' => 'Công thức hợp lệ.',
                'data' => $result,
            ]);
        } catch (RuntimeException $error) {
            $this->setJsonResponse([
                'success' => false,
                'error_code' => 'VALIDATION_ERROR',
                'message' => $error->getMessage(),
                'errors' => ['expression' => ['formula' => $error->getMessage()]],
            ], 422);
        }
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => [
            'shifts' => OptionService::getReferenceList($table->getConnection(), 'shifts'),
            'leave_types' => OptionService::getReferenceList($table->getConnection(), 'leave_types'),
        ]]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('AttGradeTypes');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('AttGradeTypes');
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

    private function saveRecord(AttGradeTypesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, AttGradeType::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        if (
            array_key_exists('paid_work_day_formula', $input)
            && (!$table->getSchema()->hasColumn('paid_work_day_formula')
                || ($input['paid_work_day_formula'] !== null && !$table->dailyFormulaAvailable()))
        ) {
            $message = 'Cần cập nhật schema cấu hình và chi tiết công trước khi dùng công thức ngày.';
            $this->setJsonResponse([
                'success' => false,
                'message' => $message,
                'error_code' => 'VALIDATION_ERROR',
                'errors' => ['paid_work_day_formula' => ['schema' => $message]],
            ], 422);

            return;
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): AttGradeType|false {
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

    private function setSaveError(AttGradeType $row): void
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

    private function getRecord(AttGradeTypesTable $table, int $id, bool $lock = false): AttGradeType
    {
        $query = $table->find('visible')->where(['AttGradeTypes.id' => $id]);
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
