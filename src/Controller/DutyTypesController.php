<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\DutyType;
use App\Model\Table\DutyTypesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;

class DutyTypesController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'index');
        $permissions = $this->getCrudPermissions($table);
        $this->set([
            'pageTitle' => 'Loại trực',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $permissions,
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }

        $query = $table->find('visible');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . $filters['keyword'] . '%';
            $query->where(['OR' => [
                'DutyTypes.code LIKE' => $pattern,
                'DutyTypes.duty_type_name LIKE' => $pattern,
                'DutyTypes.description LIKE' => $pattern,
            ]]);
        }
        $rows = $query->select(array_map($table->aliasField(...), ['id', 'code', 'duty_type_name', 'legacy_value', 'period_mask', 'is_active']))
            ->orderBy(['DutyTypes.id' => 'DESC'])->limit(3000)->enableHydration(false)->all()
            ->map(static fn(array $row): array => DutyFields::format($row, DutyTypesTable::FORMATS))->toList();
        $this->setJsonResponse(['success' => true, 'data' => $rows, 'limit' => 3000]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => []]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'view');
        $row = $table->find('visible')->where(['DutyTypes.id' => $this->requireId($id)])
            ->select(array_map($table->aliasField(...), ['id', ...array_keys(DutyType::WRITE_FIELDS)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $this->setJsonResponse(['success' => true, 'data' => DutyFields::format($row, DutyTypesTable::FORMATS)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put', 'patch']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('DutyTypes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        Rules::write($table->getConnection(), function () use ($table, $id): void {
            $row = $this->record($table, $id, lock: true);
            $this->assertEditable($table, $row);
            $row->set('is_deleted', true);
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => [], 'checkRules' => false])) {
                throw new ApiProblemException('Không thể xóa bản ghi.', 422);
            }
        });
        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa mềm.']);
    }

    private function saveRecord(DutyTypesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, DutyType::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        if ($id === null) {
            $input += [
                'is_active' => true,
            ];
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $id, $input): DutyType|false {
            $restored = $id === null ? $this->findDeleted($table, $input) : null;
            $row = $id === null ? ($restored ?? $table->newEmptyEntity()) : $this->record($table, $id, lock: true);
            if (!$row->isNew()) {
                $this->assertEditable($table, $row);
            }
            $table->patchEntity($row, $input, ['fields' => array_keys($input), 'associated' => []]);
            if ($row->hasErrors()) {
                $this->setEntityErrorResponse($row, 'Dữ liệu không hợp lệ.');

                return false;
            }
            if ($restored !== null) {
                $row->set('is_deleted', false);
            }
            $this->applyAuditFields($row, maxActorId: PHP_INT_MAX);
            if (!$table->save($row, ['atomic' => false, 'associated' => []])) {
                if (isset($row->getError('code')['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false, 'error_code' => 'DUPLICATE_CODE',
                        'message' => 'Mã đã tồn tại.', 'errors' => $row->getErrors(),
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($row, 'Không thể lưu dữ liệu.');
                }

                return false;
            }

            return $row;
        });
        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => 'Đã lưu dữ liệu.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }

    private function assertEditable(DutyTypesTable $table, DutyType $row): void
    {
        if ($table->usedByDuties((int)$row->id)) {
            throw new ApiProblemException('Bản ghi đang được sử dụng. Hãy giữ phiên bản đã áp dụng.', 422);
        }
    }

    private function findDeleted(DutyTypesTable $table, array $input): ?DutyType
    {
        $keys = ['legacy_value'];
        foreach ($keys as $key) {
            if (!is_string($input[$key] ?? null) && !is_int($input[$key] ?? null)) {
                return null;
            }
        }
        $query = $table->find()->where(['is_deleted' => 1] + array_intersect_key($input, array_fill_keys($keys, true)));

        return Rules::locked($query, $table->getConnection())->first();
    }

    private function record(DutyTypesTable $table, int $id, bool $lock = false): DutyType
    {
        $query = $table->find('visible')->useWriteRole()->where([$table->aliasField('id') => $id]);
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
