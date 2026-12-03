<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeBankAccount;
use App\Model\Table\EmployeeBankAccountsTable;
use App\Service\OptionService;
use Cake\Database\Driver\Mysql;
use DateTimeInterface;

class EmployeeBankAccountsController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'employee_id',
        'is_transfer',
        'is_cash',
        'bank_id_1',
        'bank_branch_1',
        'account_name',
        'account_no',
        'iban',
        'swift_code',
        'sort_code',
        'date_expiry_1',
        'bank_id_2',
        'bank_branch_2',
        'account_name_2',
        'account_no_2',
        'iban_2',
        'swift_code_2',
        'sort_code_2',
        'date_expiry_2',
        'description',
    ];
    private const TEXT_FIELDS = ['code', 'bank_branch_1', 'account_name', 'account_no', 'iban', 'swift_code', 'sort_code', 'bank_branch_2', 'account_name_2', 'account_no_2', 'iban_2', 'swift_code_2', 'sort_code_2', 'description'];
    private const LIST_FIELDS = [
        'EmployeeBankAccounts.id',
        'EmployeeBankAccounts.code',
        'EmployeeBankAccounts.employee_id',
        'EmployeeBankAccounts.is_transfer',
        'EmployeeBankAccounts.is_cash',
        'EmployeeBankAccounts.account_no',
        'EmployeeBankAccounts.account_no_2',
        'EmployeeBankAccounts.created',
    ];
    private const SORT_FIELDS = [
        'id' => 'EmployeeBankAccounts.id',
        'code' => 'EmployeeBankAccounts.code',
        'employee_name' => 'Employees.employee_name',
        'created' => 'EmployeeBankAccounts.created',
        'bank_name_1' => 'BankOne.bank_name',
        'bank_name_2' => 'BankTwo.bank_name',
        'is_transfer' => 'EmployeeBankAccounts.is_transfer',
        'is_cash' => 'EmployeeBankAccounts.is_cash',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Tài khoản ngân hàng',
            'breadcrumbs' => [
                ['title' => 'Quản lý nhân sự', 'url' => null],
                ['title' => 'Tài khoản ngân hàng', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters([
            'keyword', 'employee_id', 'bank_id_1', 'page', 'page_size', 'sortBy', 'sortDirection',
        ], 100);
        $query = $table->find('visible')->find('withLabels');
        if ($filters['keyword'] !== '') {
            if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
                throw new ApiProblemException('Từ khóa tìm kiếm không hợp lệ.', 400);
            }
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'EmployeeBankAccounts.code LIKE' => $pattern,
                'Employees.code LIKE' => $pattern,
                'Employees.employee_name LIKE' => $pattern,
            ]]);
        }
        foreach (['employee_id', 'bank_id_1'] as $field) {
            if ($filters[$field] !== '') {
                $max = $field === 'employee_id' ? 2147483647 : 4294967295;
                $query->where(['EmployeeBankAccounts.' . $field => $this->requireId($filters[$field], $max)]);
            }
        }

        $size = $filters['page_size'] === '' ? 20 : $this->requireId($filters['page_size'], 100);
        if (!in_array($size, [10, 20, 50, 100], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $total = $query->count();
        $requested = $filters['page'] === '' ? 1 : $this->requireId($filters['page']);
        $page = min($requested, max(1, (int)ceil($total / $size)));
        $column = self::SORT_FIELDS[$filters['sortBy']] ?? 'EmployeeBankAccounts.id';
        $direction = strtoupper($filters['sortDirection']) === 'ASC' ? 'ASC' : 'DESC';
        $order = [$column => $direction] + ['EmployeeBankAccounts.id' => 'DESC'];
        $rows = $query->select(self::LIST_FIELDS)->orderBy($order)
            ->limit($size)->page($page)->enableHydration(false)->toArray();

        foreach ($rows as &$row) {
            $row['account_no_masked'] = $this->maskAccountNumber($row['account_no']);
            $row['account_no_2_masked'] = $this->maskAccountNumber($row['account_no_2']);
            unset($row['account_no'], $row['account_no_2']);
        }
        unset($row);

        $this->setJsonResponse([
            'success' => true,
            'data' => array_map($this->formatDates(...), $rows),
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $size],
        ]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'view');
        $data = OptionService::getReferenceList($table->getConnection(), 'banks');
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'view');
        $record = $table->find('visible')->find('withLabels')
            ->select(array_map(static fn(string $field): string => 'EmployeeBankAccounts.' . $field, [
                'id', ...self::WRITE_FIELDS, 'created', 'modified',
            ]))
            ->where(['EmployeeBankAccounts.id' => $this->requireId($id)])->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }
        $data = $record->extract(['id', ...self::WRITE_FIELDS, 'created', 'modified', 'employee_code', 'employee_name', 'bank_name_1', 'bank_name_2']);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($data)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('EmployeeBankAccounts');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);

        $deleted = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $record = $this->getForWrite($table, $id);
            $record->set('is_deleted', true);
            $record->set('modified_by', (string)$this->currentUserId());
            if (!$table->save($record, ['associated' => [], 'atomic' => false, 'checkRules' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể xóa hồ sơ.');

                return false;
            }

            return true;
        });
        if ($deleted) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa hồ sơ.']);
        }
    }

    private function saveRecord(EmployeeBankAccountsTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu hồ sơ không hợp lệ.', 400);
        }
        $fields = array_intersect_key($input, array_flip(self::WRITE_FIELDS));
        if ($id !== null && $fields === []) {
            throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
        }
        foreach ($fields as $field => $value) {
            if ($value !== null && !is_scalar($value)) {
                $this->setJsonResponse([
                    'success' => false,
                    'message' => 'Kiểu dữ liệu không hợp lệ.',
                    'error_code' => 'VALIDATION_FAILED',
                    'errors' => [$field => ['Kiểu dữ liệu không hợp lệ.']],
                ], 422);

                return;
            }
            if (is_string($value) && in_array($field, self::TEXT_FIELDS, true)) {
                $value = trim($value);
            }
            $fields[$field] = $value === '' ? null : $value;
        }

        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): EmployeeBankAccount|false {
            $record = $id === null ? $table->newEmptyEntity() : $this->getForWrite($table, $id);
            $table->patchEntity($record, $fields, ['fields' => array_keys($fields), 'associated' => []]);
            $actor = (string)$this->currentUserId();
            $record->set('modified_by', $actor);
            if ($record->isNew()) {
                $record->set('created_by', $actor);
                $record->set('is_deleted', false);
            }
            if ($record->hasErrors() || !$table->save($record, ['associated' => [], 'atomic' => false])) {
                $this->setEntityErrorResponse($record, 'Không thể lưu hồ sơ.');

                return false;
            }

            return $record;
        });
        if ($saved !== false) {
            $this->setJsonResponse(['success' => true, 'message' => 'Đã lưu hồ sơ.', 'data' => ['id' => $saved->id]]);
        }
    }

    private function getForWrite(EmployeeBankAccountsTable $table, int $id): EmployeeBankAccount
    {
        $query = $table->find('visible')->where(['EmployeeBankAccounts.id' => $id])->useWriteRole();
        if ($table->getConnection()->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }
        $record = $query->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }

        return $record;
    }

    private function requireId(?string $id, int $max = 4294967295): int
    {
        if (!$this->isValidIntegerId($id, max: $max)) {
            throw new ApiProblemException('ID hoặc giá trị phân trang không hợp lệ.', 400);
        }

        return (int)$id;
    }

    private function formatDates(array $row): array
    {
        foreach (['date_expiry_1', 'date_expiry_2', 'created', 'modified'] as $field) {
            if (($row[$field] ?? null) instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }

    private function maskAccountNumber(?string $value): string
    {
        $number = trim($value ?? '');
        $length = mb_strlen($number);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return str_repeat('*', min(8, max(4, $length - 4))) . mb_substr($number, -4);
    }
}
