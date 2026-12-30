<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\ContractType;
use App\Model\Table\ContractTypesTable;
use App\Service\ContractPrintService;
use Cake\Database\Driver\Mysql;

class ContractTypesController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'contract_type_name',
        'contract_type',
        'duration_month',
        'is_social_ins',
        'is_health_ins',
        'is_un_employ_ins',
        'next_contract_id',
        'day_expire_warning',
        'description',
    ];
    private const READ_FIELDS = ['id', ...self::WRITE_FIELDS, 'export_id'];

    public function index(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'index');

        $this->set([
            'pageTitle' => 'Quản lý loại hợp đồng',
            'pageDescription' => 'Tra cứu và quản lý danh mục loại hợp đồng.',
            'breadcrumbs' => [
                ['title' => 'Danh mục nhân sự', 'url' => null],
                ['title' => 'Loại hợp đồng', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
            'printConfigured' => $table->getSchema()->hasColumn('print_template_key'),
            'printTemplates' => ContractPrintService::TEMPLATES,
        ]);
    }

    public function getContractTypes(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('ContractTypes');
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

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'view');

        $this->setJsonResponse(['success' => true, 'data' => $table->formOptions()]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'view');
        $item = $this->getVisibleContractType($table, $this->requireContractTypeId($id));

        $this->setJsonResponse(['success' => true, 'data' => $item->extract($this->readFields($table))]);
    }

    public function previewTemplate(?string $key = null): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('ContractTypes'), 'view');
        $document = ContractPrintService::sample($key ?? '');
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store'));
        $this->viewBuilder()->setLayout('contract_print')->setTemplatePath('Contracts')->setTemplate('print');
        $this->set(compact('document'));
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'add');

        $this->saveContractType($table, $this->getWriteFields());
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'edit');
        $id = $this->requireContractTypeId($id);

        $this->saveContractType($table, $this->getWriteFields(update: true), $id);
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);

        $table = $this->fetchTable('ContractTypes');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireContractTypeId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $item = $this->getVisibleContractType($table, $id, lock: true);
            if ($table->isReferenced($id)) {
                throw new ApiProblemException('Không thể xóa loại hợp đồng đang được sử dụng.', 422);
            }

            $item->set('is_deleted', true);
            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);

            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể xóa loại hợp đồng.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Xóa loại hợp đồng thành công.']);
        }
    }

    private function readFields(ContractTypesTable $table): array
    {
        return $table->getSchema()->hasColumn('print_template_key')
            ? [...self::READ_FIELDS, 'print_template_key']
            : self::READ_FIELDS;
    }

    private function requireContractTypeId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: ContractTypesTable::MAX_ID)) {
            throw new ApiProblemException('ID loại hợp đồng không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function getVisibleContractType(ContractTypesTable $table, int $id, bool $lock = false): ContractType
    {
        $query = $table->find('visible')->where(['ContractTypes.id' => $id]);
        if ($lock) {
            $query->useWriteRole();
            if ($table->getConnection()->getDriver() instanceof Mysql) {
                $query->epilog('FOR UPDATE');
            }
        }

        $item = $query->first();
        if ($item === null) {
            throw new ApiProblemException('Không tìm thấy loại hợp đồng.', 404);
        }

        return $item;
    }

    /** @return array<string, mixed> */
    private function getWriteFields(bool $update = false): array
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu loại hợp đồng không hợp lệ.', 400);
        }

        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if (array_key_exists('print_template_key', $input)) {
            if (!$this->fetchTable('ContractTypes')->getSchema()->hasColumn('print_template_key')) {
                throw new ApiProblemException('Chưa bổ sung cột cấu hình mẫu in hợp đồng.', 422);
            }
            $fields['print_template_key'] = $input['print_template_key'];
        }
        if ($update && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        return $fields;
    }

    /** @param array<string, mixed> $fields */
    private function saveContractType(ContractTypesTable $table, array $fields, ?int $id = null): void
    {
        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): ContractType|false {
            $item = $id === null ? $table->newEmptyEntity() : $this->getVisibleContractType($table, $id, lock: true);
            $table->patchEntity($item, $fields, ['fields' => array_keys($fields), 'associated' => []]);
            if ($item->hasErrors()) {
                $this->setEntityErrorResponse($item, 'Dữ liệu loại hợp đồng không hợp lệ.');

                return false;
            }

            $this->applyAuditFields($item, maxActorId: PHP_INT_MAX);
            if (!$table->save($item, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($item, 'Không thể lưu loại hợp đồng.');

                return false;
            }

            return $item;
        });

        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Thêm loại hợp đồng thành công.' : 'Cập nhật loại hợp đồng thành công.',
                'data' => ['id' => $saved->id],
            ]);
        }
    }
}
