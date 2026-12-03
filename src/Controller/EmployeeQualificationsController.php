<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\EmployeeQualification;
use App\Model\Table\EmployeeQualificationsTable;
use App\Service\OptionService;
use Cake\Database\Driver\Mysql;

class EmployeeQualificationsController extends AppController
{
    private const WRITE_FIELDS = [
        'code',
        'employee_id',
        'graduation_id',
        'subject',
        'academy',
        'grade',
        'year',
        'description',
    ];
    private const TEXT_FIELDS = ['code', 'subject', 'academy', 'grade', 'description'];
    private const LIST_FIELDS = [
        'EmployeeQualifications.id',
        'EmployeeQualifications.code',
        'EmployeeQualifications.employee_id',
        'EmployeeQualifications.subject',
        'EmployeeQualifications.academy',
        'EmployeeQualifications.grade',
        'EmployeeQualifications.year',
        'EmployeeQualifications.created',
    ];
    private const SORT_FIELDS = [
        'id' => 'EmployeeQualifications.id',
        'code' => 'EmployeeQualifications.code',
        'employee_name' => 'Employees.employee_name',
        'created' => 'EmployeeQualifications.created',
        'graduation_name' => 'Graduation.graduation_name',
        'year' => 'EmployeeQualifications.year',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'index');
        $this->set([
            'pageTitle' => 'Trình độ chuyên môn',
            'breadcrumbs' => [
                ['title' => 'Quản lý nhân sự', 'url' => null],
                ['title' => 'Trình độ chuyên môn', 'url' => null],
            ],
            'crudPermissions' => $this->getCrudPermissions($table),
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'view');
        $filters = $this->getStringQueryFilters([
            'keyword', 'employee_id', 'graduation_id', 'page', 'page_size', 'sortBy', 'sortDirection',
        ], 100);
        $query = $table->find('visible')->find('withLabels');
        if ($filters['keyword'] !== '') {
            if (!mb_check_encoding($filters['keyword'], 'UTF-8') || str_contains($filters['keyword'], "\0")) {
                throw new ApiProblemException('Từ khóa tìm kiếm không hợp lệ.', 400);
            }
            $pattern = '%' . addcslashes($filters['keyword'], '%_\\') . '%';
            $query->where(['OR' => [
                'EmployeeQualifications.code LIKE' => $pattern,
                'Employees.code LIKE' => $pattern,
                'Employees.employee_name LIKE' => $pattern,
                'EmployeeQualifications.subject LIKE' => $pattern,
                'EmployeeQualifications.academy LIKE' => $pattern,
                'EmployeeQualifications.grade LIKE' => $pattern,
            ]]);
        }
        foreach (['employee_id', 'graduation_id'] as $field) {
            if ($filters[$field] !== '') {
                $max = $field === 'employee_id' ? 2147483647 : 4294967295;
                $query->where(['EmployeeQualifications.' . $field => $this->requireId($filters[$field], $max)]);
            }
        }

        $size = $filters['page_size'] === '' ? 20 : $this->requireId($filters['page_size'], 100);
        if (!in_array($size, [10, 20, 50, 100], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $total = $query->count();
        $requested = $filters['page'] === '' ? 1 : $this->requireId($filters['page']);
        $page = min($requested, max(1, (int)ceil($total / $size)));
        $column = self::SORT_FIELDS[$filters['sortBy']] ?? 'EmployeeQualifications.id';
        $direction = strtoupper($filters['sortDirection']) === 'ASC' ? 'ASC' : 'DESC';
        $order = [$column => $direction] + ['EmployeeQualifications.id' => 'DESC'];
        $rows = $query->select(self::LIST_FIELDS)->orderBy($order)
            ->limit($size)->page($page)->enableHydration(false)->toArray();

        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $size],
        ]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'view');
        $data = OptionService::getList($table->getAssociation('Graduations')->getTarget(), 'graduation_name');
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'view');
        $record = $table->find('visible')->find('withLabels')
            ->select(array_map(static fn(string $field): string => 'EmployeeQualifications.' . $field, [
                'id', ...self::WRITE_FIELDS, 'created', 'modified',
            ]))
            ->where(['EmployeeQualifications.id' => $this->requireId($id)])->first();
        if ($record === null) {
            throw new ApiProblemException('Không tìm thấy hồ sơ.', 404);
        }
        $data = $record->extract(['id', ...self::WRITE_FIELDS, 'created', 'modified', 'employee_code', 'employee_name', 'graduation_name']);
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function add(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'add');
        $this->saveRecord($table);
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('EmployeeQualifications');
        $this->Authorization->authorize($table, 'edit');
        $this->saveRecord($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('EmployeeQualifications');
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

    private function saveRecord(EmployeeQualificationsTable $table, ?int $id = null): void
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

        $saved = $table->getConnection()->transactional(function () use ($table, $fields, $id): EmployeeQualification|false {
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

    private function getForWrite(EmployeeQualificationsTable $table, int $id): EmployeeQualification
    {
        $query = $table->find('visible')->where(['EmployeeQualifications.id' => $id])->useWriteRole();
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
}
