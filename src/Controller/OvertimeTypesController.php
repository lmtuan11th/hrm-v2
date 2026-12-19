<?php
declare(strict_types=1);

namespace App\Controller;

use App\Enum\OvertimePaymentType;
use App\Enum\OvertimeType as OvertimeTypeEnum;
use App\Exception\ApiProblemException;
use App\Model\Entity\OvertimeType;
use App\Model\Table\OvertimeTypesTable;
use App\Service\AttendanceConfigurationRules as Rules;

class OvertimeTypesController extends AppController
{
    /** Expose the actions authorized for this identity. */
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OvertimeTypes');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Loại tăng ca',
            'overtimeTypes' => array_column(OvertimeTypeEnum::options(), 'name', 'id'),
            'paymentTypes' => array_column(OvertimePaymentType::options(), 'name', 'id'),
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    /** Return one bounded page of active types. */
    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OvertimeTypes');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'overtime_type', 'payment_type', 'page']);
        if ($filters['page'] !== '' && !$this->isValidIntegerId($filters['page'])) {
            throw new ApiProblemException('Trang không hợp lệ.', 422);
        }
        $query = $table->find('filtered', filters: $filters);
        $total = $query->count();
        $size = 50;
        $page = min(max(1, (int)$filters['page']), max(1, (int)ceil($total / $size)));
        $rows = $query->select(['id', ...array_keys(OvertimeType::WRITE_FIELDS)])
            ->orderByDesc('OvertimeTypes.id')
            ->limit($size)->offset(($page - 1) * $size)
            ->disableHydration()->all()
            ->map(static function (array $row): array {
                $row['overtime_type_label'] = OvertimeTypeEnum::labelOf($row['overtime_type']);
                $row['payment_type_label'] = OvertimePaymentType::labelOf($row['payment_type']);

                return $row;
            })->toList();
        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'page_size' => $size,
        ]);
    }

    /** Expose only the editable catalog fields. */
    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OvertimeTypes');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $this->getRecord($table, $id)->extract(['id', ...array_keys(OvertimeType::WRITE_FIELDS)]);
        $row['stored_labels'] = [
            'overtime_type' => OvertimeTypeEnum::labelOf($row['overtime_type']),
            'payment_type' => OvertimePaymentType::labelOf($row['payment_type']),
        ];
        $this->setJsonResponse(['success' => true, 'data' => $row]);
    }

    /** Create a type under the catalog write lock. */
    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('OvertimeTypes');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    /** Accept partial updates of an existing type. */
    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('OvertimeTypes');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    /** Keep catalog labels available to all active references. */
    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('OvertimeTypes');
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

    /** Serialize the code check with catalog changes and registration writes. */
    private function saveRecord(OvertimeTypesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, OvertimeType::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): OvertimeType|false {
            $row = $id === null ? $table->newEmptyEntity() : $this->getRecord($table, $id, lock: true);
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            $this->applyAuditFields($row, maxActorId: Rules::MAX_UNSIGNED_ID);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                if (isset($row->getError('code')['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false,
                        'message' => 'Mã loại tăng ca đã tồn tại.',
                        'error_code' => 'DUPLICATE_CODE',
                        'errors' => $row->getErrors(),
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');
                }

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu dữ liệu.', 'data' => ['id' => $saved->id]]);
        }
    }

    /** Load a visible row, locking it for changes when requested. */
    private function getRecord(OvertimeTypesTable $table, int $id, bool $lock = false): OvertimeType
    {
        $query = $table->find('visible')->where(['OvertimeTypes.id' => $id]);
        if ($lock) {
            Rules::locked($query, $table->getConnection());
        }

        return $query->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
    }

    /** Validate signed catalog identifiers. */
    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: 2147483647)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$id;
    }
}
