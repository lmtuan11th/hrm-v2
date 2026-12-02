<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Position;
use App\Model\Table\PositionsTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class PositionsController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'position_name',
        'position_name_en',
        'position_name_ins',
        'annual_leave_days',
        'is_sign_nda',
        'att_grade_type_id',
        'payroll_group_id',
        'salary_rank_id',
        'salary_rank_detail_id',
        'description',
    ];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý vị trí công việc',
            'pageDescription' => 'Tra cứu và quản lý danh mục vị trí công việc.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Vị trí công việc', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getPositions(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword', 'att_grade_type_id']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        foreach (['att_grade_type_id'] as $field) {
            if ($filters[$field] !== '' && !$this->isValidIntegerId($filters[$field], max: PositionsTable::MAX_ID)) {
                throw new ApiProblemException('Điều kiện lọc danh mục không hợp lệ.', 400);
            }
        }

        $data = $table->find(
            'search',
            keyword: $filters['keyword'],
            attGradeTypeId: $filters['att_grade_type_id'] === '' ? null : (int)$filters['att_grade_type_id'],
        )
            ->select(self::READ_FIELDS)
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'view');

        $this->setJsonResponse(['success' => true, 'data' => $table->formOptions()]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisiblePosition($table, $this->requirePositionId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract(self::READ_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'add');

        $this->savePosition($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requirePositionId($id);

        $this->savePosition($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('Positions');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requirePositionId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisiblePosition($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa vị trí công việc đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa vị trí công việc.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa vị trí công việc thành công.']);
        }
    }

    private function requirePositionId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: PositionsTable::MAX_ID)) {
            throw new ApiProblemException('ID vị trí công việc không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisiblePosition(PositionsTable $table, int $id, bool $lock = false): Position
    {
        $query = $table->find('visible')->where(['Positions.id' => $id]);
        if ($lock) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy vị trí công việc.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu vị trí công việc không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function savePosition(PositionsTable $table, array $fields, ?int $id = null): void
    {
        $code = null;
        try {
            $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id, &$code): Position|false {
                $item = $id === null ? $table->newEmptyEntity() : $this->getVisiblePosition($table, $id, lock: true);
                $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Dữ liệu vị trí công việc không hợp lệ.');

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
                        $this->setEntityErrorResponse($item, 'Không thể lưu vị trí công việc.');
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
                    'message' => 'Dữ liệu vị trí công việc bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return;
        }

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm vị trí công việc thành công.' : 'Cập nhật vị trí công việc thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã vị trí công việc đã tồn tại trong danh mục đang hoạt động.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }
}
