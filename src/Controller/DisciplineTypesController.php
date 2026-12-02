<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DisciplineType;
use App\Model\Table\DisciplineTypesTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class DisciplineTypesController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'discipline_type_name',
        'description',
    ];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('DisciplineTypes');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý loại kỷ luật',
            'pageDescription' => 'Tra cứu và quản lý danh mục loại kỷ luật.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Loại kỷ luật', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getDisciplineTypes(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('DisciplineTypes');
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

        $table = $this->fetchTable('DisciplineTypes');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleDisciplineType($table, $this->requireDisciplineTypeId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract(self::READ_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('DisciplineTypes');
        $this->Authorization->authorize($table, 'add');

        $this->saveDisciplineType($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('DisciplineTypes');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireDisciplineTypeId($id);

        $this->saveDisciplineType($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('DisciplineTypes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireDisciplineTypeId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleDisciplineType($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa loại kỷ luật đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa loại kỷ luật.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa loại kỷ luật thành công.']);
        }
    }

    private function requireDisciplineTypeId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: DisciplineTypesTable::MAX_ID)) {
            throw new ApiProblemException('ID loại kỷ luật không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleDisciplineType(DisciplineTypesTable $table, int $id, bool $lock = false): DisciplineType
    {
        $query = $table->find('visible')->where(['DisciplineTypes.id' => $id]);
        if ($lock) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy loại kỷ luật.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu loại kỷ luật không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveDisciplineType(DisciplineTypesTable $table, array $fields, ?int $id = null): void
    {
        $code = null;
        try {
            $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id, &$code): DisciplineType|false {
                $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleDisciplineType($table, $id, lock: true);
                $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Dữ liệu loại kỷ luật không hợp lệ.');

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
                        $this->setEntityErrorResponse($item, 'Không thể lưu loại kỷ luật.');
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
                    'message' => 'Dữ liệu loại kỷ luật bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return;
        }

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm loại kỷ luật thành công.' : 'Cập nhật loại kỷ luật thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã loại kỷ luật đã tồn tại, kể cả bản ghi đã xóa.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }
}
