<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\OrgStructure;
use App\Model\Table\OrgStructuresTable;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use Cake\ORM\Table;
use DateTimeInterface;

class OrgStructuresController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'org_structure_name',
        'org_structure_name_en',
        'parent_id',
        'org_structure_level',
        'order_number',
        'description',
        'manager_id',
        'senior_manager_id',
        'region_id',
        'province_id',
        'district_id',
        'ward_id',
        'address',
        'location_id',
        'company_id',
        'headcount_plan',
        'date_start',
        'date_end',
    ];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Cơ cấu tổ chức',
            'pageDescription' => 'Tra cứu và quản lý các đơn vị theo cơ cấu tổ chức.',
            'breadcrumbs' => [
                ['title' => 'Tổ chức', 'url' => null],
                ['title' => 'Cơ cấu tổ chức', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getTree(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        $data = (new OrgStructureHierarchyService($table))->getTree($filters['keyword']);

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'view');

        $type = $this->request->getQuery('type');
        $parentId = $this->request->getQuery('parent_id');
        $hierarchy = new OrgStructureHierarchyService($table);
        $connection = $table->getConnection();
        if ($type === null && $parentId === null) {
            $data = [
                'org_structures' => $hierarchy->getTreeOptions(),
                'companies' => OptionService::getReferenceList($connection, 'companies'),
                'locations' => OptionService::getReferenceList($connection, 'locations'),
                'provinces' => OptionService::getReferenceList($connection, 'provinces'),
                'regions' => OptionService::getList($this->fetchTable('Regions'), 'region_name'),
                'employees' => OptionService::getList(
                    new Table(['table' => 'employees', 'connection' => $connection]),
                    'employee_name',
                ),
            ];
        } elseif ($type === 'org_structures' && $parentId === null) {
            $data = $hierarchy->getTreeOptions();
        } elseif (in_array($type, ['districts', 'wards'], true) && is_string($parentId)
            && $this->isValidIntegerId($parentId, max: 2147483647)
        ) {
            $data = OptionService::getReferenceList($connection, $type, (int)$parentId);
        } else {
            throw new ApiProblemException('Điều kiện tra danh mục tổ chức không hợp lệ.', 400);
        }

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleOrgStructure($table, $this->requireOrgStructureId($id));

        $data = $item->extract(self::READ_FIELDS);
        foreach (['date_start', 'date_end'] as $field) {
            if ($data[$field] instanceof DateTimeInterface) {
                $data[$field] = $data[$field]->format('Y-m-d H:i:s');
            }
        }
        if ((int)$item->get('parent_id') > 0) {
            $parent = $table->find()->select(['org_structure_name'])
                ->where(['OrgStructures.id' => $item->get('parent_id')])
                ->first();
            $data['parent_name'] = $parent?->get('org_structure_name');
        }

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'add');

        $this->saveOrgStructure($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireOrgStructureId($id);

        $this->saveOrgStructure($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('OrgStructures');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireOrgStructureId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $table->lockForWrite();
            $item = $this->getVisibleOrgStructure($table, $id);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Đơn vị còn cấp con hoặc đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa đơn vị tổ chức.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa đơn vị tổ chức thành công.']);
        }
    }

    private function requireOrgStructureId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: OrgStructuresTable::MAX_ID)) {
            throw new ApiProblemException('ID đơn vị tổ chức không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleOrgStructure(OrgStructuresTable $table, int $id): OrgStructure
    {
        $query = $table->find('visible')->useWriteRole()->where(['OrgStructures.id' => $id]);

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy đơn vị tổ chức.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu đơn vị tổ chức không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveOrgStructure(OrgStructuresTable $table, array $fields, ?int $id = null): void
    {
        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): OrgStructure|false {
            $table->lockForWrite();
            $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleOrgStructure($table, $id);
            $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
            if ($item->hasErrors()) {
                $this->setEntityErrorResponse($item, 'Dữ liệu đơn vị tổ chức không hợp lệ.');

                return false;
            }

            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);
            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                if (isset($item->getErrors()['code']['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false,
                        'message' => 'Mã đã tồn tại trong cây đang hoạt động.',
                        'error_code' => 'DUPLICATE_CODE',
                        'errors' => ['code' => $item->getErrors()['code']],
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($item, 'Không thể lưu đơn vị tổ chức.');
                }

                return false;
            }

            return $item;
        });

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm đơn vị tổ chức thành công.' : 'Cập nhật đơn vị tổ chức thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }
}
