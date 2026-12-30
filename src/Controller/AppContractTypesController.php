<?php
declare(strict_types=1);

namespace App\Controller;

use App\Enum\AppContractType as AppContractTypeEnum;
use App\Exception\ApiProblemException;
use App\Model\Entity\AppContractType;
use App\Model\Table\AppContractTypesTable;
use App\Service\AppendixPrintService;
use Cake\Database\Driver\Mysql;

class AppContractTypesController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'app_contract_type_name',
        'description',
    ];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS, 'export_id'];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý loại phụ lục hợp đồng',
            'pageDescription' => 'Tra cứu và quản lý danh mục loại phụ lục hợp đồng.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Loại phụ lục hợp đồng', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
            'hasClassification' => $table->hasClassification(),
            'appContractTypes' => array_column(AppContractTypeEnum::options(), 'name', 'id'),
        ]);
    }

    public function getAppContractTypes(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'view');

        $filters = $this->getStringQueryFilters(['keyword']);
        if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
            throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
        }

        $data = $table->find('search', keyword: $filters['keyword'])
            ->select($this->readFields($table))
            ->enableHydration(false)
            ->toArray();

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleAppContractType($table, $this->requireAppContractTypeId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract($this->readFields($table))]);
    }

    public function previewTemplate(?string $appContractType = null): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('AppContractTypes'), 'view');
        $document = AppendixPrintService::sample($appContractType ?? '');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store')
            ->withStatus(isset($document['error']) ? 404 : 200));
        $this->viewBuilder()->setLayout('contract_print')->setTemplatePath('AppendixContracts')->setTemplate('print');
        $this->set(compact('document'));
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'add');

        $this->saveAppContractType($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireAppContractTypeId($id);

        $this->saveAppContractType($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('AppContractTypes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireAppContractTypeId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleAppContractType($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa loại phụ lục hợp đồng đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa loại phụ lục hợp đồng.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa loại phụ lục hợp đồng thành công.']);
        }
    }

    private function readFields(AppContractTypesTable $table): array
    {
        return $table->hasClassification() ? [...self::READ_FIELDS, 'app_contract_type'] : self::READ_FIELDS;
    }

    private function requireAppContractTypeId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: AppContractTypesTable::MAX_ID)) {
            throw new ApiProblemException('ID loại phụ lục hợp đồng không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleAppContractType(AppContractTypesTable $table, int $id, bool $lock = false): AppContractType
    {
        $query = $table->find('visible')->where(['AppContractTypes.id' => $id]);
        if ($lock) {
            $query->useWriteRole();
            if ($table->getConnection()->getDriver() instanceof Mysql) {
                $query->epilog('FOR UPDATE');
            }
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy loại phụ lục hợp đồng.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu loại phụ lục hợp đồng không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if (array_key_exists('app_contract_type', $input)) {
            if (!$this->fetchTable('AppContractTypes')->hasClassification()) {
                throw new ApiProblemException('Chưa bổ sung cột phân loại phụ lục hợp đồng.', 422);
            }
            $fields['app_contract_type'] = $input['app_contract_type'];
        }
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveAppContractType(AppContractTypesTable $table, array $fields, ?int $id = null): void
    {
        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): AppContractType|false {
            $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleAppContractType($table, $id, lock: true);
            $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
            if ($item->hasErrors()) {
                $this->setEntityErrorResponse($item, 'Dữ liệu loại phụ lục hợp đồng không hợp lệ.');

                return false;
            }

            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);
            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể lưu loại phụ lục hợp đồng.');

                return false;
            }

            return $item;
        });

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm loại phụ lục hợp đồng thành công.' : 'Cập nhật loại phụ lục hợp đồng thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }
}
