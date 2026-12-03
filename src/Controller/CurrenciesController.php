<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Currency;
use App\Model\Table\CurrenciesTable;

class CurrenciesController extends AppController
{
    private const READ_FIELDS = ['id', 'code', 'currency_name', 'is_default', 'description'];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Danh mục tiền tệ',
            'breadcrumbs' => [['title' => 'Danh mục nhân sự', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
            'catalogAvailable' => $table->isInstalled(),
            'canManageDefault' => $table->defaultManagementEnabled(),
        ]);
    }

    public function getCurrencies(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'view');
        $this->requireCatalog($table);
        $keyword = $this->getStringQueryFilters(['keyword'])['keyword'];
        if (!mb_check_encoding($keyword, 'UTF-8') || str_contains($keyword, "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        $data = $table->find('search', keyword: $keyword)->select(self::READ_FIELDS)->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'view');
        $row = $this->getCurrency($table, $this->requireId($id));
        $this->setJsonResponse(['success' => true, 'data' => $row->extract(self::READ_FIELDS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'add');
        $this->saveCurrency($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'edit');
        $this->saveCurrency($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Currencies');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $this->requireCatalog($table);
        $deleted = $table->transactionalWrite(function () use ($table, $id): bool {
            $row = $this->getCurrency($table, $id, lock: true);
            if ($row->is_default) {
                throw new ApiProblemException('Hãy xử lý cờ mặc định trước khi xóa tiền tệ này.', 409);
            }
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa tiền tệ đang được tham chiếu.', 409);
            }
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setEntityErrorResponse($row, 'Không thể xóa tiền tệ.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa tiền tệ.']);
        }
    }

    private function saveCurrency(CurrenciesTable $table, ?int $id = null): void
    {
        $this->requireCatalog($table);
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu tiền tệ không hợp lệ.', 400);
        }
        $data = $this->normalizeTextFields($input, ['code', 'currency_name', 'description']);
        $data += array_intersect_key($input, ['is_default' => true]);
        if ($id !== null && $data === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = $table->transactionalWrite(function () use ($table, $data, $id): Currency|false {
            $row = $id === null
                ? $table->newEmptyEntity()->set('is_default', false)
                : $this->getCurrency($table, $id, lock: true);
            $table->patchEntity($row, $data, ['fields' => array_keys($data), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu tiền tệ không hợp lệ.');

                return false;
            }
            if ($row->isDirty('is_default') && ($id !== null || $row->is_default) && !$table->defaultManagementEnabled()) {
                throw new ApiProblemException('Chính sách thiết lập tiền tệ mặc định đang chờ xác nhận.', 409);
            }
            if ($id !== null && $row->isDirty('code') && $table->isReferenced($id)) {
                throw new ApiProblemException('Không thể đổi mã của tiền tệ đang được tham chiếu.', 409);
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if ($id === null) {
                $row->set('id', $table->nextUnreservedId());
            }
            $replaceDefault = $table->defaultManagementEnabled() && array_key_exists('is_default', $data) && $row->is_default;
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                $this->setSaveError($row);

                return false;
            }
            if ($replaceDefault) {
                $table->updateAll(
                    ['is_default' => false, 'modified_by' => $row->modified_by, 'modified' => $row->modified],
                    ['id !=' => $row->id, 'is_default' => 1, 'OR' => ['is_deleted' => 0, 'is_deleted IS' => null]]
                );
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu tiền tệ.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function setSaveError(Currency $row): void
    {
        if (!isset($row->getError('code')['uniqueCode'])) {
            $this->setEntityErrorResponse($row, 'Không thể lưu tiền tệ.');

            return;
        }
        $message = 'Mã tiền tệ đã tồn tại.';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => [$message]],
        ], 409);
    }

    private function getCurrency(CurrenciesTable $table, int $id, bool $lock = false): Currency
    {
        if (!$lock) {
            $this->requireCatalog($table);
        }
        $query = $table->find('visible')->where(['Currencies.id' => $id]);
        if ($lock) {
            $table->lockSelection($query);
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy tiền tệ.', 404);
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: CurrenciesTable::MAX_ID)) {
            throw new ApiProblemException('ID tiền tệ không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function requireCatalog(CurrenciesTable $table): void
    {
        if (!$table->isInstalled()) {
            throw new ApiProblemException('Danh mục tiền tệ chưa được cài đặt trên cơ sở dữ liệu.', 503);
        }
    }
}
