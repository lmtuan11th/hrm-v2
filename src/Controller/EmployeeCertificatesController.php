<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeCertificate;
use App\Model\Table\EmployeeCertificatesTable;
use Cake\Database\Driver\Mysql;
use DateTimeInterface;

class EmployeeCertificatesController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'employee_id',
        'speciality',
        'place_issue',
        'date_issue',
        'date_expired',
        'is_practicing',
        'description',
    ];
    private const TEXT_FIELDS = ['code', 'speciality', 'place_issue', 'description'];
    private const LIST_FIELDS = [
        'EmployeeCertificates.id',
        'EmployeeCertificates.code',
        'EmployeeCertificates.employee_id',
        'EmployeeCertificates.speciality',
        'EmployeeCertificates.place_issue',
        'EmployeeCertificates.date_issue',
        'EmployeeCertificates.date_expired',
        'EmployeeCertificates.is_practicing',
        'EmployeeCertificates.created',
    ];
    private const SORT_FIELDS = [
        'id' => 'EmployeeCertificates.id',
        'code' => 'EmployeeCertificates.code',
        'employee_name' => 'Employees.employee_name',
        'created' => 'EmployeeCertificates.created',
        'date_issue' => 'EmployeeCertificates.date_issue',
        'date_expired' => 'EmployeeCertificates.date_expired',
        'is_practicing' => 'EmployeeCertificates.is_practicing',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeCertificates');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Chứng chỉ nhân viên',
            'breadcrumbs' => [
                ['title' => 'Quản lý nhân sự', 'url' => null],
                ['title' => 'Chứng chỉ nhân viên', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeCertificates');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters([
            'keyword', 'employee_id', 'is_practicing', 'page', 'page_size', 'sortBy', 'sortDirection',
        ], 100);
        $query = $table->find('visible')->find('withLabels');
        if ($filters['keyword'] !== '') {
            if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
                throw new ApiProblemException('Từ khóa tìm kiếm không hợp lệ.', 400);
            }
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'EmployeeCertificates.code LIKE' => $pattern,
                'Employees.code LIKE' => $pattern,
                'Employees.employee_name LIKE' => $pattern,
                'EmployeeCertificates.speciality LIKE' => $pattern,
                'EmployeeCertificates.place_issue LIKE' => $pattern,
            ]]);
        }
        foreach (['employee_id'] as $field) {
            if ($filters[$field] !== '') {
                $max = $field === 'employee_id' ? 2147483647 : 4294967295;
                $query->where(['EmployeeCertificates.' . $field => $this->requireId($filters[$field], $max)]);
            }
        }
        $flag = $filters['is_practicing'];
        if ($flag !== '') {
            if (!in_array($flag, ['0', '1'], true)) {
                throw new ApiProblemException('Tình trạng lọc không hợp lệ.', 400);
            }
            $query->where(['EmployeeCertificates.is_practicing' => (int)$flag]);
        }

        $size = $filters['page_size'] === '' ? 20 : $this->requireId($filters['page_size'], 100);
        if (!in_array($size, [10, 20, 50, 100], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $total = $query->count();
        $requested = $filters['page'] === '' ? 1 : $this->requireId($filters['page']);
        $page = min($requested, max(1, (int)ceil($total / $size)));
        $column = self::SORT_FIELDS[$filters['sortBy']] ?? 'EmployeeCertificates.id';
        $direction = strtoupper($filters['sortDirection']) === 'ASC' ? 'ASC' : 'DESC';
        $order = [$column => $direction] + ['EmployeeCertificates.id' => 'DESC'];
        $rows = $query->select(self::LIST_FIELDS)->orderBy($order)
            ->limit($size)->page($page)->enableHydration(false)->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => array_map($this->formatDates(...), $rows),
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $size],
        ]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeCertificates');
        $this->Authorization->authorize($table, 'view');
        $record = $table->find('visible')->find('withLabels')
            ->select(array_map(static fn(string $field): string => 'EmployeeCertificates.' . $field, [
                'id', ...self::WRITE_FIELDS, 'created', 'modified',
            ]))
            ->where(['EmployeeCertificates.id' => $this->requireId($id)])->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }
        $data = $record->extract(['id', ...self::WRITE_FIELDS, 'created', 'modified', 'employee_code', 'employee_name']);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatDates($data)]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('EmployeeCertificates');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('EmployeeCertificates');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('EmployeeCertificates');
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

    private function saveRecord(EmployeeCertificatesTable $table, ?int $id = null): void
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

        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): EmployeeCertificate|false {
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

    private function getForWrite(EmployeeCertificatesTable $table, int $id): EmployeeCertificate
    {
        $query = $table->find('visible')->where(['EmployeeCertificates.id' => $id])->useWriteRole();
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
        foreach (['date_issue', 'date_expired', 'created', 'modified'] as $field) {
            if (($row[$field] ?? null) instanceof DateTimeInterface) {
                $row[$field] = $row[$field]->format('Y-m-d H:i:s');
            }
        }

        return $row;
    }
}
