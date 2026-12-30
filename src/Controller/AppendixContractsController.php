<?php
declare(strict_types=1);

namespace App\Controller;

use App\Enum\AppContractType;
use App\Exception\ApiProblemException;
use App\Model\Entity\AppendixContract;
use App\Model\Entity\Contract;
use App\Model\Table\AppendixContractsTable;
use App\Service\AppendixPrintService;
use App\Service\ContractInputService;
use App\Service\OptionService;
use DateTimeInterface;

class AppendixContractsController extends AppController
{
    public function getList(?string $contractId = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'view');
        $parent = $this->requireId($contractId);
        $contract = $this->getParent($table, $parent);
        $query = $table->find('visible')
            ->leftJoin(['AppContractTypes' => 'app_contract_types'], 'AppContractTypes.id = AppendixContracts.appendix_contract_type_id')
            ->select([
                'AppendixContracts.id', 'AppendixContracts.code', 'AppendixContracts.date_effect',
                'AppendixContracts.date_end', 'AppendixContracts.basic_salary', 'AppendixContracts.description',
                'app_contract_type_name' => 'AppContractTypes.app_contract_type_name',
            ])
            ->where(['AppendixContracts.contract_id' => $parent])
            ->orderBy(['AppendixContracts.date_effect' => 'DESC', 'AppendixContracts.id' => 'DESC']);
        $canPrint = $this->Authorization->can($table, 'print');
        $hasClassification = $canPrint && $this->fetchTable('AppContractTypes')->hasClassification();
        if ($hasClassification) {
            $query->select(['classification' => 'AppContractTypes.app_contract_type']);
        }
        $rows = $query->enableHydration(false)->toArray();
        if ($canPrint) {
            $units = $this->fetchTable('Employees')->exportUnits($this->currentUserId());
            $worker = $this->fetchTable('Employees')->find('visible')->where(['Employees.id' => $contract->employee_id]);
            if ($units !== null && $units !== []) {
                $worker->where(['Employees.org_structure_id IN' => $units]);
            }
            $inScope = $units !== [] && $worker->count() > 0;
            $canPrintSalary = $this->Authorization->can($table, 'printSalary');
            foreach ($rows as &$row) {
                $row['can_print'] = $inScope
                    && ($canPrintSalary || ($row['classification'] ?? null) !== AppContractType::SalPromotion->value);
                unset($row['classification']);
            }
            unset($row);
        }
        $this->setJsonResponse(['success' => true, 'data' => array_map($this->formatDates(...), $rows)]);
    }

    public function printAppendix(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'print');
        $service = new AppendixPrintService($this->getTableLocator());
        $document = $service->forAppendix(
            $this->requireId($id),
            $this->fetchTable('Employees')->exportUnits($this->currentUserId()),
            $this->Authorization->can($table, 'printSalary'),
        );
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store')
            ->withStatus(isset($document['error']) ? 422 : 200));
        $this->viewBuilder()->setLayout('contract_print')->setTemplate('print');
        $this->set(compact('document'));
    }

    public function view(?string $contractId = null, ?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'view');
        $parent = $this->requireId($contractId);
        $this->getParent($table, $parent);
        $fields = [
            'id', 'contract_id', 'employee_id', ...array_keys(AppendixContract::WRITE_FIELDS),
            'created', 'modified',
        ];
        $row = $table->find('visible')->find('withLabels')
            ->select(array_map(static fn(string $field): string => 'AppendixContracts.' . $field, $fields))
            ->where(['AppendixContracts.contract_id' => $parent, 'AppendixContracts.id' => $this->requireId($id)])
            ->enableHydration(false)->first();
        if ($row === null) {
            throw new ApiProblemException('Không tìm thấy phụ lục thuộc hợp đồng này.', 404);
        }
        $row['stored_currencies'] = OptionService::getStoredCurrencies($this->fetchTable('Currencies'), $row);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($row)]);
    }

    public function add(?string $contractId = null): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'add');
        $this->saveAppendix($table, $this->requireId($contractId));
    }

    public function edit(?string $contractId = null, ?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'edit');
        $this->saveAppendix($table, $this->requireId($contractId), $this->requireId($id));
    }

    public function delete(?string $contractId = null, ?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('AppendixContracts');
        $this->Authorization->authorize($table, 'delete');
        $parent = $this->requireId($contractId);
        $id = $this->requireId($id);
        $deleted = $table->getConnection()->transactional(function () use ($table, $parent, $id): bool {
            $this->getParent($table, $parent, lock: true);
            $record = $this->getAppendix($table, $parent, $id, lock: true);
            $record->set('is_deleted', true);
            $record->set('modified_by', (string)$this->currentUserId());
            if (!$table->save($record, ['associated' => [], 'atomic' => false, 'checkRules' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể xóa phụ lục.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa phụ lục.']);
        }
    }

    private function saveAppendix(AppendixContractsTable $table, int $parentId, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu phụ lục không hợp lệ.', 400);
        }
        if ($id !== null && array_intersect_key($input, AppendixContract::WRITE_FIELDS) === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $saved = $table->getConnection()->transactional(function () use ($table, $parentId, $id, $input): AppendixContract|false {
            // All appendix writes and contract deletion lock the same parent first.
            $parent = $this->getParent($table, $parentId, lock: true);
            $record = $id === null ? $table->newEmptyEntity() : $this->getAppendix($table, $parentId, $id, lock: true);
            $values = $input;
            if ($id === null) {
                if ($parent->employee_id === null ||
                    !$table->getAssociation('Employees')->getTarget()->exists(['id' => $parent->employee_id])
                ) {
                    throw new ApiProblemException('Hợp đồng gốc chưa có nhân viên hợp lệ.', 422);
                }
                $record->set('contract_id', $parent->id);
                $record->set('employee_id', $parent->employee_id);
                if (!array_key_exists('work_history_id', $values) && $parent->work_history_id !== null) {
                    $values['work_history_id'] = $parent->work_history_id;
                }
            } elseif ((int)$record->employee_id !== (int)$parent->employee_id) {
                throw new ApiProblemException('Nhân viên của phụ lục không khớp với hợp đồng gốc.', 409);
            }
            (new ContractInputService())->patch(
                $table,
                $record,
                $values,
                AppendixContract::WRITE_FIELDS,
                AppendixContractsTable::DATE_FIELDS,
                $this->fetchTable('Currencies')
            );
            $actor = (string)$this->currentUserId();
            $record->set('modified_by', $actor);
            if ($id === null) {
                $record->set('created_by', $actor);
                $record->set('is_deleted', false);
            }
            if ($record->hasErrors() || !$table->save($record, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể lưu phụ lục.');

                return false;
            }

            return $record;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu phụ lục.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function getParent(AppendixContractsTable $table, int $parent, bool $lock = false): Contract
    {
        $contracts = $table->getAssociation('Contracts')->getTarget();

        return $contracts->findActiveById($parent, $lock) ?? throw new ApiProblemException('Không tìm thấy hợp đồng gốc.', 404);
    }

    private function getAppendix(AppendixContractsTable $table, int $parent, int $id, bool $lock = false): AppendixContract
    {
        return $table->findForContract($parent, $id, $lock)
            ?? throw new ApiProblemException('Không tìm thấy phụ lục thuộc hợp đồng này.', 404);
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: 4294967295)) {
            throw new ApiProblemException('ID hợp đồng hoặc phụ lục không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function formatDates(array $data): array
    {
        foreach ([...AppendixContractsTable::DATE_FIELDS, 'created', 'modified'] as $field) {
            if (($data[$field] ?? null) instanceof DateTimeInterface) {
                $data[$field] = $data[$field]->format('Y-m-d H:i:s');
            }
        }

        return $data;
    }
}
