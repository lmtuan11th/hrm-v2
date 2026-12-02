<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Education;
use App\Model\Table\EducationsTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class EducationsController extends AppController
{
    private const WRITE_FIELDS = ['code', 'order_no', 'education_name', 'graduation_id', 'description'];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý trình độ học vấn',
            'pageDescription' => 'Tra cứu và quản lý danh mục trình độ học vấn.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Trình độ học vấn', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getEducations(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword', 'graduation_id']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        $parentId = $filters['graduation_id'];
        if ($parentId !== '' && !$this->isValidIntegerId($parentId, max: EducationsTable::MAX_ID)) {
            throw new ApiProblemException('Danh mục liên kết không hợp lệ.', 400);
        }

        $data = $table->find('search', keyword: $filters['keyword'], parentId: $parentId === '' ? null : (int)$parentId)
            ->select(self::READ_FIELDS)
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => $table->graduationOptions()]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleEducation($table, $this->requireEducationId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract(self::READ_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'add');

        $this->saveEducation($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireEducationId($id);

        $this->saveEducation($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('Educations');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireEducationId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleEducation($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa trình độ học vấn đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa trình độ học vấn.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa trình độ học vấn thành công.']);
        }
    }

    private function requireEducationId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: EducationsTable::MAX_ID)) {
            throw new ApiProblemException('ID trình độ học vấn không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleEducation(EducationsTable $table, int $id, bool $lock = false): Education
    {
        $query = $table->find('visible')->where(['Educations.id' => $id]);
        if ($lock) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy trình độ học vấn.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu trình độ học vấn không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveEducation(EducationsTable $table, array $fields, ?int $id = null): void
    {
        $code = null;
        try {
            $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id, &$code): Education|false {
                $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleEducation($table, $id, lock: true);
                $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Dữ liệu trình độ học vấn không hợp lệ.');

                    return false;
                }

                $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);
                if ($item->isDirty('code')) {
                    $code = $item->code;
                }
                if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                    if (isset($item->getErrors()['code']['uniqueCode'])) {
                        $this->setDuplicateCodeResponse();
                    } else {
                        $this->setEntityErrorResponse($item, 'Không thể lưu trình độ học vấn.');
                    }

                    return false;
                }

                return $item;
            });
        } catch (QueryException | PDOException $exception) {
            if ($this->findMysqlDuplicateKey($exception) === null) {
                throw $exception;
            }

            // Kiểm tra sau rollback để thấy dữ liệu vừa được giao dịch khác ghi và không phụ thuộc tên index.
            if ($code !== null && $table->hasCodeCollision($code, $id)) {
                $this->setDuplicateCodeResponse();
            } else {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Dữ liệu trình độ học vấn bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return;
        }

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm trình độ học vấn thành công.' : 'Cập nhật trình độ học vấn thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã trình độ học vấn đã tồn tại trong danh mục đang hoạt động.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }
}
