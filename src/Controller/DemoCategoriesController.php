<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DemoCategory;
use App\Model\Table\DemoCategoriesTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class DemoCategoriesController extends AppController
{
    private const WRITE_FIELDS = ['code', 'name', 'description', 'order_no', 'is_active'];

    private const LIST_FIELDS = ['id', ...self::WRITE_FIELDS, 'created'];

    /** Chuẩn bị quyền để render màn hình danh mục. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'index');

        $permissions = $this->getCrudPermissions($table);

        $this->set([
            'pageTitle' => 'Danh mục mẫu',
            'pageDescription' => 'Quản lý các mục trong danh mục mẫu.',
            'breadcrumbs' => [
                ['title' => 'Danh mục', 'url' => null],
                ['title' => 'Danh mục mẫu', 'url' => null],
            ],
            'categoryPermissions' => $permissions,
        ]);
    }

    /** Trả danh sách theo bộ lọc của grid. */
    public function getDemoCategories(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword', 'is_active']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Từ khóa tìm kiếm không hợp lệ.', 400);
        }
        if (!in_array($filters['is_active'], ['', '0', '1'], true)) {
            throw new ApiProblemException('Điều kiện trạng thái phải là 0 hoặc 1.', 400);
        }

        $data = $table->find('search', filters: $filters)
            ->select(self::LIST_FIELDS)
            ->enableHydration(false)
            ->toArray();

        foreach ($data as $index => $row) {
            $data[$index]['is_active'] = (int)$row['is_active'];
            $data[$index]['created'] = $row['created']?->format('Y-m-d H:i:s') ?? '';
        }

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    /** Trả các trường được công bố cho modal xem và sửa. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleCategory($table, $this->requireCategoryId($id));

        $data = $item->extract(self::LIST_FIELDS);
        $data['is_active'] = (int)$item->is_active;
        $data['created'] = $item->created?->format('Y-m-d H:i:s') ?? '';
        $data['modified'] = $item->modified?->format('Y-m-d H:i:s') ?? '';

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    /** Tạo mục mới và áp dụng mặc định khi client bỏ qua trường. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'add');

        $this->saveCategory($table, $table->newEmptyEntity(), $this->getWriteFields(true));
    }

    /** Cập nhật một phần bản ghi còn hiển thị. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireCategoryId($id);

        $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleCategory($table, $id, lock: true);

            return $this->saveCategory($table, $item, $this->getWriteFields(false));
        });
    }

    /** Xóa mềm và giữ lại mã cho lịch sử dữ liệu. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('DemoCategories');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireCategoryId($id);

        $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleCategory($table, $id, lock: true);
            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa danh mục mẫu.');

                return false;
            }

            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mục trong danh mục mẫu.']);

            return true;
        });
    }

    /** Trả ID đã được kiểm tra theo miền INT của bảng. */
    private function requireCategoryId(mixed $id): int
    {
        if (!$this->isValidIntegerId($id)) {
            throw new ApiProblemException('ID danh mục mẫu không hợp lệ.', 400);
        }

        return (int)$id;
    }

    /** Tìm mục chưa xóa, có thể khóa bản ghi để thực hiện thao tác ghi. */
    private function getVisibleCategory(DemoCategoriesTable $table, int $id, bool $lock = false): DemoCategory
    {
        $query = $table->find('visible')->where(['DemoCategories.id' => $id]);
        if ($lock) {
            // Edit và delete dùng cùng khóa để kiểm tra lại trạng thái sau khi chờ giao dịch khác.
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy danh mục mẫu.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $isAdd): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu danh mục mẫu không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if (!$isAdd && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        if ($isAdd) {
            $fields += ['description' => null, 'order_no' => 0, 'is_active' => 1];
        }

        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveCategory(DemoCategoriesTable $table, DemoCategory $item, array $fields): bool
    {
        $isAdd = $item->isNew();
        $item = $table->patchEntity($item, $fields, [
            'fields' => array_keys($fields),
            'associated' => [],
        ]);

        if ($item->hasErrors()) {
            $this->setEntityErrorResponse($item, 'Dữ liệu danh mục mẫu không hợp lệ.');

            return false;
        }

        $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

        try {
            $saved = $table->save($item, ['associated' => [], 'atomic' => $isAdd]);
        } catch (QueryException | PDOException $exception) {
            $duplicate = $this->findMysqlDuplicateKey($exception);
            if ($duplicate === null) {
                throw $exception;
            }

            // Thông báo driver có cả giá trị trùng và tên unique key ở cuối.
            $driverMessage = (string)($duplicate->errorInfo[2] ?? '');
            if (preg_match('/([\'"`])(?:[^\'"`]+\.)?uq_demo_categories_code\1\s*\z/i', $driverMessage)) {
                $this->setDuplicateCodeResponse();
            } else {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Dữ liệu danh mục mẫu bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return false;
        }

        if (!$saved) {
            if (isset($item->getErrors()['code']['uniqueCode'])) {
                $this->setDuplicateCodeResponse();
            } else {
                $this->setEntityErrorResponse($item, 'Không thể lưu danh mục mẫu.');
            }

            return false;
        }

        $this->setJsonResponse([
            'success' => true,
            'message' => $isAdd ? 'Thêm danh mục mẫu thành công.' : 'Cập nhật danh mục mẫu thành công.',
            'data' => ['id' => $item->id],
        ]);

        return true;
    }

    /** Dùng cùng một phản hồi cho xung đột từ rule và từ unique index. */
    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã danh mục mẫu đã tồn tại (kể cả bản ghi đã xóa).';

        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }
}
