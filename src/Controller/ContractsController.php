<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Contract;
use App\Model\Table\ContractsTable;
use App\Service\ContractInputService;
use App\Service\ContractPrintService;
use App\Service\OptionService;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Exception\QueryException;
use Cake\Log\Log;
use DateTimeInterface;
use PDOException;

class ContractsController extends AppController
{
    private const LIST_FIELDS = [
        'Contracts.id', 'Contracts.code', 'Contracts.contract_no', 'Contracts.date_signed',
        'Contracts.date_start', 'Contracts.date_end', 'Contracts.status', 'Contracts.basic_salary',
    ];
    private const SORT_FIELDS = [
        'contract_no' => 'Contracts.contract_no',
        'code' => 'Contracts.code',
        'employee_name' => 'Employees.employee_name',
        'contract_type_name' => 'ContractTypes.contract_type_name',
        'date_signed' => 'Contracts.date_signed',
        'date_start' => 'Contracts.date_start',
        'date_end' => 'Contracts.date_end',
        'salary_rank_name' => 'SalaryRanks.salary_rank_name',
        'basic_salary' => 'Contracts.basic_salary',
        'status' => 'Contracts.status',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'index');
        $this->setPage('Hợp đồng lao động');
        $this->set('contractPermissions', $this->getCrudPermissions($table) + [
            'print' => $this->printUnits($table) !== [],
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'view');
        $query = $table->find('visible')
            ->leftJoin(['Employees' => 'employees'], 'Employees.id = Contracts.employee_id')
            ->leftJoin(['ContractTypes' => 'contract_types'], 'ContractTypes.id = Contracts.contract_type_id')
            ->leftJoin(['SalaryRanks' => 'salary_ranks'], 'SalaryRanks.id = Contracts.salary_rank_id');

        $filters = $this->getStringQueryFilters([
            'employee_id', 'contract_type_id', 'keyword', 'status', 'date_from', 'date_to', 'page', 'page_size',
            'sort_by', 'sort_direction',
        ], 100);
        foreach ($filters as $value) {
            if (!mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
                throw new ApiProblemException('Điều kiện tìm kiếm không hợp lệ.', 400);
            }
        }
        foreach (['employee_id', 'contract_type_id'] as $field) {
            if ($filters[$field] !== '') {
                $query->where(['Contracts.' . $field => $this->requireId($filters[$field])]);
            }
        }
        if ($filters['keyword'] !== '') {
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => ['Contracts.contract_no LIKE' => $pattern, 'Contracts.code LIKE' => $pattern]]);
        }
        if ($filters['status'] !== '') {
            $query->where(['Contracts.status' => $filters['status']]);
        }
        $from = $filters['date_from'] === '' ? null : $this->parseDate($filters['date_from']);
        $to = $filters['date_to'] === '' ? null : $this->parseDate($filters['date_to']);
        if ($from !== null && $to !== null && $from > $to) {
            throw new ApiProblemException('Ngày hiệu lực từ không được sau ngày hiệu lực đến.', 400);
        }
        if ($from !== null) {
            $query->where(['Contracts.date_start >=' => $from . ' 00:00:00']);
        }
        if ($to !== null) {
            $query->where(['Contracts.date_start <=' => $to . ' 23:59:59']);
        }

        $size = $filters['page_size'] === '' ? 20 : $this->requireId($filters['page_size']);
        if (!in_array($size, [10, 20, 50, 100], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $total = $query->count();
        $requested = $filters['page'] === '' ? 1 : $this->requireId($filters['page']);
        $page = min($requested, max(1, (int)ceil($total / $size)));
        $column = self::SORT_FIELDS[$filters['sort_by']] ?? 'Contracts.date_start';
        $direction = $filters['sort_direction'] === 'asc' ? 'ASC' : 'DESC';
        $order = [$column => $direction, 'Contracts.id' => 'DESC'];
        $units = $this->printUnits($table);
        if ($units !== []) {
            $query->select(['print_unit' => 'Employees.org_structure_id', 'print_deleted' => 'Employees.is_deleted']);
        }
        $rows = $query->select(self::LIST_FIELDS)->select([
            'employee_name' => 'Employees.employee_name',
            'contract_type_name' => 'ContractTypes.contract_type_name',
            'salary_rank_name' => 'SalaryRanks.salary_rank_name',
        ])->orderBy($order)->limit($size)->page($page)->enableHydration(false)->toArray();

        if ($units !== []) {
            foreach ($rows as &$row) {
                $row['can_print'] = $row['print_deleted'] !== null && (int)$row['print_deleted'] === 0
                    && ($units === null || in_array((int)$row['print_unit'], $units, true));
                unset($row['print_unit'], $row['print_deleted']);
            }
            unset($row);
        }
        $this->setJsonResponse([
            'success' => true,
            'data' => array_map($this->formatDates(...), $rows),
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $size],
        ]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'add');
        $this->Authorization->authorize($table, 'view');
        $this->showForm('Thêm hợp đồng lao động', 'add');
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'edit');
        $this->Authorization->authorize($table, 'view');
        $record = $this->getActive($table, $this->requireId($id));
        $this->showForm('Chỉnh sửa hợp đồng lao động', 'edit', $record);
    }

    public function details(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'view');
        $record = $this->getActive($table, $this->requireId($id));
        $this->showForm('Chi tiết hợp đồng lao động', 'view', $record);
    }

    public function printContract(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'print');
        $service = new ContractPrintService($this->getTableLocator());
        $document = $service->forContract($this->requireId($id), $this->printUnits($table));
        $this->setResponse($this->getResponse()->withHeader('Cache-Control', 'private, no-store')
            ->withStatus(isset($document['error']) ? 422 : 200));
        $this->viewBuilder()->setLayout('contract_print')->setTemplate('print');
        $this->set(compact('document'));
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'view');
        $fields = ['id', ...array_keys(Contract::WRITE_FIELDS), 'created', 'modified'];
        $row = $table->find('visible')->find('withLabels')
            ->select(array_map(static fn(string $field): string => 'Contracts.' . $field, $fields))
            ->where(['Contracts.id' => $this->requireId($id)])
            ->enableHydration(false)->first();
        if ($row === null) {
            throw new ApiProblemException('Không tìm thấy hợp đồng.', 404);
        }
        $row['stored_currencies'] = OptionService::getStoredCurrencies($this->fetchTable('Currencies'), $row);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($row)]);
    }

    public function saveNew(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'add');
        $this->saveContract($table);
    }

    public function saveExisting(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'edit');
        $this->saveContract($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Contracts');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $record = $this->getActive($table, $id, lock: true);
            if ($this->hasAppendices($table, $id)) {
                throw new ApiProblemException('Hợp đồng đang có phụ lục hiệu lực.', 409);
            }
            $record->set('is_deleted', true);
            $record->set('modified_by', (string)$this->currentUserId());
            if (!$table->save($record, ['associated' => [], 'atomic' => false, 'checkRules' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể xóa hợp đồng.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa hợp đồng.']);
        }
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $contracts = $this->fetchTable('Contracts');
        $input = $this->getStringQueryFilters(['context', 'type', 'parent_id', 'contract_id'], 32);
        $appendix = $input['context'] === 'appendix';
        if ($appendix) {
            $this->Authorization->authorize($this->fetchTable('AppendixContracts'), 'view');
            $this->getActive($contracts, $this->requireId($input['contract_id']));
        } elseif ($input['context'] === '') {
            $this->Authorization->authorize($contracts, 'view');
        } else {
            throw new ApiProblemException('Mục đích tải danh mục không hợp lệ.', 400);
        }

        $type = $input['type'];
        $connection = $contracts->getConnection();
        if ($type === 'salary_rank_details' || ($type === 'work_histories' && !$appendix)) {
            $id = $this->requireId($input['parent_id']);
            $data = OptionService::getReferenceList($connection, $type, $id);
        } elseif ($type === '') {
            $data = ['salary_ranks' => OptionService::getReferenceList($connection, 'salary_ranks')];
            $data['currencies'] = OptionService::getCurrencyOptions($this->fetchTable('Currencies'));
            if ($appendix) {
                $data['app_contract_types'] = OptionService::getList($this->fetchTable('AppContractTypes'), 'app_contract_type_name');
            } else {
                $data['contract_types'] = OptionService::getList($this->fetchTable('ContractTypes'), 'contract_type_name');
                $data['statuses'] = $this->statusOptions($contracts);
            }
        } else {
            throw new ApiProblemException('Danh mục không được phép truy vấn.', 400);
        }

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    private function statusOptions(ContractsTable $table): array
    {
        $values = $table->find('visible')->select(['status'])
            ->distinct(['Contracts.status'])->where(['Contracts.status IS NOT' => null, 'Contracts.status !=' => ''])
            ->orderBy(['Contracts.status' => 'ASC'])->enableHydration(false)->all()->extract('status');
        $options = [];
        foreach ($values as $value) {
            $value = trim($value);
            if ($value !== '') {
                $name = in_array(strtolower($value), ['-1', 'null', 'undefined'], true) ? 'Mã trạng thái lịch sử' : $value;
                $options[$value] = ['id' => $value, 'name' => $name];
            }
        }

        return array_values($options);
    }

    private function saveContract(ContractsTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu hợp đồng không hợp lệ.', 400);
        }
        if ($id !== null && array_intersect_key($input, Contract::WRITE_FIELDS) === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }

        $connection = $table->getConnection();
        $guardNumber = $id === null || array_key_exists('contract_no', $input);
        $lock = $guardNumber ? $this->lockNumber($connection) : null;
        try {
            $saved = $connection->transactional(function () use ($table, $id, $input): Contract|false {
                $record = $id === null ? $table->newEmptyEntity() : $this->getActive($table, $id, lock: true);
                (new ContractInputService())->patch(
                    $table,
                    $record,
                    $input,
                    Contract::WRITE_FIELDS,
                    ContractsTable::DATE_FIELDS,
                    $this->fetchTable('Currencies')
                );
                if ($record->hasErrors()) {
                    $this->setEntityErrorResponse($record, 'Dữ liệu hợp đồng không hợp lệ.');

                    return false;
                }
                if ($id !== null && $record->isDirty('employee_id') && $this->hasAppendices($table, $id)) {
                    throw new ApiProblemException('Không thể đổi nhân viên khi hợp đồng đang có phụ lục hiệu lực.', 409);
                }
                $actor = (string)$this->currentUserId();
                $record->set('modified_by', $actor);
                if ($id === null) {
                    $record->set('created_by', $actor);
                    $record->set('is_deleted', false);
                }
                if (!$table->save($record, ['associated' => [], 'atomic' => false])) {
                    if (isset($record->getError('contract_no')['uniqueActiveNumber'])) {
                        $message = 'Số hợp đồng đã tồn tại.';
                        $this->setJsonResponse([
                            'success' => false,
                            'message' => $message,
                            'error_code' => 'DUPLICATE_CONTRACT_NO',
                            'errors' => ['contract_no' => [$message]],
                        ], 409);
                    } else {
                        $this->setEntityErrorResponse($record, 'Không thể lưu hợp đồng.');
                    }

                    return false;
                }

                return $record;
            });
        } finally {
            if ($lock !== null) {
                try {
                    $connection->execute('SELECT RELEASE_LOCK(:lock_name)', ['lock_name' => $lock]);
                } catch (QueryException | PDOException) {
                    Log::warning('Không thể giải phóng khóa số hợp đồng.');
                }
            }
        }
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu hợp đồng.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function lockNumber(Connection $connection): ?string
    {
        $driver = $connection->getDriver();
        if (!$driver instanceof Mysql) {
            return null;
        }

        // One lock per schema also covers numbers that compare equal under the database collation.
        $lock = 'hrm_v2_contract_no_' . substr(hash('sha256', (string)($driver->config()['database'] ?? 'hrm')), 0, 32);
        $result = $connection->execute('SELECT GET_LOCK(:lock_name, 5) AS acquired', ['lock_name' => $lock])->fetch('assoc');
        if ((int)($result['acquired'] ?? 0) !== 1) {
            throw new ApiProblemException('Đang cập nhật số hợp đồng. Vui lòng thử lại.', 409);
        }

        return $lock;
    }

    private function getActive(ContractsTable $table, int $id, bool $lock = false): Contract
    {
        return $table->findActiveById($id, $lock) ?? throw new ApiProblemException('Không tìm thấy hợp đồng.', 404);
    }

    private function hasAppendices(ContractsTable $table, int $id): bool
    {
        return $table->getAssociation('AppendixContracts')->getTarget()->find('visible')->useWriteRole()
            ->where(['AppendixContracts.contract_id' => $id])->first() !== null;
    }

    private function requireId(?string $id): int
    {
        if (!$this->isValidIntegerId($id, max: 4294967295)) {
            throw new ApiProblemException('ID hoặc giá trị phân trang không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function setPage(string $title): void
    {
        $this->set([
            'pageTitle' => $title,
            'breadcrumbs' => [
                ['title' => 'Quản lý nhân sự', 'url' => null],
                ['title' => 'Hợp đồng', 'url' => ['action' => 'index']],
            ],
        ]);
    }

    /** The print scope follows the employee export boundary, independently of the list filters. */
    private function printUnits(ContractsTable $table): ?array
    {
        return $this->Authorization->can($table, 'print')
            ? $this->fetchTable('Employees')->exportUnits($this->currentUserId())
            : [];
    }

    private function showForm(string $title, string $mode, ?Contract $record = null): void
    {
        $this->setPage($title);
        $canPrint = false;
        if ($record !== null) {
            $units = $this->printUnits($this->fetchTable('Contracts'));
            if ($units !== []) {
                $where = ['Employees.id' => $record->employee_id];
                if ($units !== null) {
                    $where['Employees.org_structure_id IN'] = $units;
                }
                $canPrint = $this->fetchTable('Employees')->find('visible')->where($where)->count() > 0;
            }
        }
        $this->set([
            'formMode' => $mode,
            'contractId' => $record?->id,
            'canPrint' => $canPrint,
            'appendixPermissions' => $this->getCrudPermissions($this->fetchTable('AppendixContracts')) + [
                'print' => $record !== null && $this->Authorization->can($this->fetchTable('AppendixContracts'), 'print'),
            ],
        ]);
        $this->render('profile');
    }

    private function formatDates(array $row): array
    {
        foreach ([...ContractsTable::DATE_FIELDS, 'created', 'modified'] as $field) {
            if (($row[$field] ?? null) instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }
}
