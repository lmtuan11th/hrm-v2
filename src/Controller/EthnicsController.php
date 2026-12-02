<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Ethnic;
use App\Model\Table\EthnicsTable;
use Cake\Database\Exception\QueryException;
use PDOException;

class EthnicsController extends AppController
{
    private const WRITE_FIELDS = ['code', 'name', 'description', 'order_no'];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS, 'created', 'modified'];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý dân tộc',
            'pageDescription' => 'Tra cứu và quản lý danh mục dân tộc.',
            'breadcrumbs' => [
                ['title' => 'Danh mục', 'url' => null],
                ['title' => 'Dân tộc', 'url' => null],
            ],
            'ethnicPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getEthnics(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword', 'code', 'name', 'date_from', 'date_to']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        foreach (['date_from', 'date_to'] as $field) {
            if ($filters[$field] !== '') {
                $this->parseDate($filters[$field]);
            }
        }
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            throw new ApiProblemException('Từ ngày không được lớn hơn đến ngày.', 400);
        }

        $data = $table->find('search', filters: $filters)
            ->select(self::READ_FIELDS)
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse(['success' => true, 'data' => array_map($this->formatDates(...), $data)]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleEthnic($table, $this->requireEthnicId($id));

        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($item->extract(self::READ_FIELDS))]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'add');

        $this->saveEthnic($table, $this->getWriteFields(true));
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireEthnicId($id);

        $this->saveEthnic($table, $this->getWriteFields(false), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('Ethnics');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireEthnicId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleEthnic($table, $id, lock: true);
            $item->set('is_deleted', true);
            $this->applyEthnicAuditFields($item);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa dân tộc.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa dân tộc thành công.']);
        }
    }

    private function requireEthnicId(?string $id): int
    {
        if (!$this->isValidIntegerId($id)) {
            throw new ApiProblemException('ID dân tộc không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleEthnic(EthnicsTable $table, int $id, bool $lock = false): Ethnic
    {
        $query = $table->find('visible')->where(['Ethnics.id' => $id]);
        if ($lock) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy dân tộc.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $isAdd): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu dân tộc không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if (!$isAdd && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        if ($isAdd) {
            $fields += ['description' => '', 'order_no' => null];
        }
        if (array_key_exists('description', $fields) && $fields['description'] === null) {
            $fields['description'] = '';
        }

        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveEthnic(EthnicsTable $table, array $fields, ?int $id = null): void
    {
        $code = null;
        try {
            $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id, &$code): Ethnic|false {
                $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleEthnic($table, $id, lock: true);
                $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
                if ($item->hasErrors()) {
                    $this->setEntityErrorResponse($item, 'Dữ liệu dân tộc không hợp lệ.');

                    return false;
                }

                $this->applyEthnicAuditFields($item);
                if ($item->isDirty('code')) {
                    $code = $item->code;
                }
                if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                    if (isset($item->getErrors()['code']['uniqueCode'])) {
                        $this->setDuplicateCodeResponse();
                    } else {
                        $this->setEntityErrorResponse($item, 'Không thể lưu dân tộc.');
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
                    'message' => 'Dữ liệu dân tộc bị trùng.',
                    'error_code' => 'DUPLICATE_DATA',
                ], 409);
            }

            return;
        }

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm dân tộc thành công.' : 'Cập nhật dân tộc thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function setDuplicateCodeResponse(): void
    {
        $message = 'Mã dân tộc đã tồn tại (kể cả bản ghi đã xóa).';
        $this->setJsonResponse([
            'success' => false,
            'message' => $message,
            'error_code' => 'DUPLICATE_CODE',
            'errors' => ['code' => ['uniqueCode' => $message]],
        ], 409);
    }

    private function applyEthnicAuditFields(Ethnic $item): void
    {
        if ($this->currentUserId() > EthnicsTable::MAX_SIGNED_INT) {
            throw new ApiProblemException('ID tài khoản vượt giới hạn lưu người thao tác của danh mục dân tộc.', 422);
        }

        $this->applyAuditFields($item);
    }

    private function formatDates(array $row): array
    {
        $row['created'] = $row['created']?->format('d/m/Y H:i:s') ?? '';
        $row['modified'] = $row['modified']?->format('d/m/Y H:i:s') ?? '';

        return $row;
    }
}
