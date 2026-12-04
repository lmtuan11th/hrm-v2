<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\OrgRoster;
use App\Model\Table\OrgRostersTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;

class OrgRostersController extends AppController
{
    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Lịch làm việc đơn vị',
            'breadcrumbs' => [['title' => 'Chấm công', 'url' => null]],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters(['keyword', 'org_structure_id']);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        $query = $table->find('visible')->find('withNames');
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OrgRosters.code LIKE' => $pattern]);
        }
        if ($filters['org_structure_id'] !== '') {
            if (!$this->isValidIntegerId($filters['org_structure_id'], max: Rules::MAX_UNSIGNED_ID)) {
                throw new ApiProblemException('ID bộ lọc không hợp lệ.', 400);
            }
            $query->where(['OrgRosters.org_structure_id' => (int)$filters['org_structure_id']]);
        }

        $rows = $query->select([
            'OrgRosters.id', 'OrgRosters.code', 'OrgRosters.org_structure_id', 'OrgRosters.status',
            'OrgRosters.date_effective',
        ])->orderBy(['OrgRosters.id' => 'DESC'])->enableHydration(false)->toArray();
        $this->setJsonResponse(['success' => true, 'data' => array_map(static fn(array $row): array => Rules::dates($row, ['date_effective']), $rows)]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'view');
        $id = $this->requireId($id);
        $row = $table->find('visible')->find('withNames')->where(['OrgRosters.id' => $id])
            ->select(array_map(static fn(string $field): string => 'OrgRosters.' . $field, ['id', ...array_keys(OrgRoster::WRITE_FIELDS)]))
            ->enableHydration(false)->first() ?? throw new ApiProblemException('Không tìm thấy bản ghi.', 404);
        $shifts = OptionService::getStoredReferenceOptions(
            $table->getConnection(),
            'shifts',
            array_intersect_key($row, array_fill_keys(OrgRostersTable::SHIFT_FIELDS, true)),
        );
        $row['stored_labels'] = [];
        foreach (OrgRostersTable::SHIFT_FIELDS as $field) {
            $option = $shifts[$row[$field]] ?? null;
            if ($option !== null) {
                $row['stored_labels'][$field] = $option['name'] ?: $option['code'];
            }
        }
        $this->setJsonResponse(['success' => true, 'data' => Rules::dates($row, ['date_effective'])]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'view');
        $this->setJsonResponse(['success' => true, 'data' => [
            'shifts' => OptionService::getReferenceList($table->getConnection(), 'shifts'),
            'org_structures' => (new OrgStructureHierarchyService($this->fetchTable('OrgStructures')))->getTreeOptions(),
        ]]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('OrgRosters');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = Rules::write($table->getConnection(), function () use ($table, $id): bool {
            $row = $this->getRecord($table, $id, lock: true);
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

    private function saveRecord(OrgRostersTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu không hợp lệ.', 400);
        }
        $input = Rules::normalize(array_intersect_key($input, OrgRoster::WRITE_FIELDS));
        if ($id !== null && $input === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = Rules::write($table->getConnection(), function () use ($table, $input, $id): OrgRoster|false {
            // Lock the referenced org before the roster to coordinate with OrgStructures deletion.
            if ($this->isValidIntegerId($input['org_structure_id'] ?? null, max: Rules::MAX_UNSIGNED_ID)) {
                $orgs = $this->fetchTable('OrgStructures');
                $query = $orgs->find('visible')->select(['id'])
                    ->where(['OrgStructures.id' => (int)$input['org_structure_id']]);
                Rules::locked($query, $table->getConnection())->first();
            }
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

    private function setSaveError(OrgRoster $row): void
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

    private function getRecord(OrgRostersTable $table, int $id, bool $lock = false): OrgRoster
    {
        $query = $table->find('visible')->where(['OrgRosters.id' => $id]);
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
