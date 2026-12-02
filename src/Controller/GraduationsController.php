<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Graduation;
use App\Model\Table\GraduationsTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class GraduationsController extends AppController
{
    private const WRITE_FIELDS = ['code', 'order_number', 'graduation_name', 'description'];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý trình độ tốt nghiệp',
            'pageDescription' => 'Tra cứu và quản lý danh mục trình độ tốt nghiệp.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Trình độ tốt nghiệp', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getGraduations(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        $data = $table->find('search', keyword: $filters['keyword'])
            ->select(self::READ_FIELDS)
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleGraduation($table, $this->requireGraduationId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract(self::READ_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'add');

        $this->saveGraduation($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireGraduationId($id);

        $this->saveGraduation($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('Graduations');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireGraduationId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleGraduation($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa trình độ tốt nghiệp đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa trình độ tốt nghiệp.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa trình độ tốt nghiệp thành công.']);
        }
    }

    private function requireGraduationId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: GraduationsTable::MAX_ID)) {
            throw new ApiProblemException('ID trình độ tốt nghiệp không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleGraduation(GraduationsTable $table, int $id, bool $lock = false): Graduation
    {
        $query = $table->find('visible')->where(['Graduations.id' => $id]);
        if ($lock) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy trình độ tốt nghiệp.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu trình độ tốt nghiệp không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveGraduation(GraduationsTable $table, array $fields, ?int $id = null): void
    {
        $code = null;
        try {
            $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id, &$code): Graduation|false {
                $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleGraduation($table, $id, lock: true);
                $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Dữ liệu trình độ tốt nghiệp không hợp lệ.');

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
                        $this->setEntityErrorResponse($item, 'Không thể lưu trình độ tốt nghiệp.');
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
                    'message' => 'Dữ liệu trình độ tốt nghiệp bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return;
        }

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm trình độ tốt nghiệp thành công.' : 'Cập nhật trình độ tốt nghiệp thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã trình độ tốt nghiệp đã tồn tại trong danh mục đang hoạt động.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }
}
