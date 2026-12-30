<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Entity\Employee;
use App\Model\Table\EmployeesTable;
use App\Model\Table\OrgStructuresTable;
use App\Service\EmployeeAddressValidator;
use App\Service\EmployeeInputService;
use App\Service\Excel\ExcelResponseService;
use App\Service\OptionService;
use App\Service\OrgStructureHierarchyService;
use App\Service\Report\EmployeeExcelExporter;
use Cake\Database\Driver\Mysql;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;
use DateTimeImmutable;
use DateTimeInterface;

class EmployeesController extends AppController
{
    private const LIST_FIELDS = [
        'Employees.id', 'Employees.code', 'Employees.employee_name', 'Employees.date_employment', 'Employees.status',
        'org_structure_name' => 'Organization.org_structure_name',
        'location_name' => 'Location.location_name',
        'position_name' => 'Position.position_name',
        'job_title_name' => 'JobTitle.job_title_name',
    ];

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'index');
        $this->setPage('Danh sách nhân viên');
        $this->set('crudPermissions', $this->getCrudPermissions($table));
        $this->set('canExport', $this->Authorization->can($table, 'export')
            && $table->exportUnits($this->currentUserId()) !== []);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'view');
        $query = $this->filteredEmployees($table);

        $pageSize = $this->queryText('page_size', 3);
        if ($pageSize !== '' && !in_array($pageSize, ['20', '50', '100'], true)) {
            throw new ApiProblemException('Số dòng mỗi trang không hợp lệ.', 400);
        }
        $pageSize = $pageSize === '' ? 20 : (int)$pageSize;
        $requested = $this->queryText('page', 10);
        $requested = $requested === '' ? 1 : $this->requireId($requested);
        $total = $query->count();
        $page = min($requested, max(1, (int)ceil($total / $pageSize)));

        $rows = $this->selectListFields($query)
            ->limit($pageSize)
            ->offset(($page - 1) * $pageSize)
            ->enableHydration(false)
            ->all()
            ->toList();
        foreach ($rows as &$row) {
            if ($row['date_employment'] instanceof DateTimeInterface) {
                $row['date_employment'] = $row['date_employment']->format('Y-m-d');
            }
        }
        unset($row);
        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'meta' => ['total' => $total, 'page' => $page, 'page_size' => $pageSize],
        ]);
    }

    public function exportExcel(): Response
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'export');
        $units = $table->exportUnits($this->currentUserId());
        if ($units === []) {
            throw new ApiProblemException('Tài khoản chưa có phạm vi xuất danh sách nhân viên.', 403);
        }

        $query = $this->filteredEmployees($table);
        if ($units !== null) {
            $query->where(['Employees.org_structure_id IN' => $units]);
        }
        $this->selectListFields($query);
        $table->selectExportFields($query, EmployeeExcelExporter::fields(), $units);
        $book = (new EmployeeExcelExporter())->create($query->enableHydration(false)->disableBufferedResults());

        return (new ExcelResponseService())->download(
            $this->getResponse(),
            $book,
            'DanhSachNhanVien_' . date('Ymd') . '.xlsx',
        );
    }

    public function add(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'add');
        $this->Authorization->authorize($table, 'view');
        $this->showProfile('Thêm nhân viên', 'add');
    }

    public function edit(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'edit');
        $this->Authorization->authorize($table, 'view');
        $this->showProfile('Chỉnh sửa hồ sơ', 'edit', $this->getEmployee($table, $this->requireId($id)));
    }

    public function profile(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'view');
        $this->showProfile('Hồ sơ nhân viên', 'view', $this->getEmployee($table, $this->requireId($id)));
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'view');
        $employee = $this->getEmployee($table, $this->requireId($id));
        $data = $employee->extract(['id', ...array_keys(Employee::PROFILE_FIELDS)]);
        foreach ($data as $field => $value) {
            if ($value instanceof DateTimeInterface) {
                $data[$field] = $value->format('Y-m-d H:i:s');
            }
        }
        $data['address_options'] = (new EmployeeAddressValidator())->savedOptions($table->getConnection(), $data);

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'view');

        $type = $this->queryText('type', 32);
        if ($type !== '') {
            if (!in_array($type, ['provinces', 'districts', 'wards'], true)) {
                throw new ApiProblemException('Danh mục không hỗ trợ lọc cha.', 400);
            }
            $parent = $this->requireId($this->queryText('parent_id', 10));
            $data = $table->getOptions($type, $parent);
        } else {
            $types = array_unique(explode(',', $this->queryText('types', 1400)));
            if (count($types) > 40) {
                throw new ApiProblemException('Tối đa 40 danh mục trong một lần tải.', 400);
            }
            $data = [];
            foreach ($types as $name) {
                $name = trim($name);
                if (!$table->supportsOption($name)) {
                    throw new ApiProblemException('Danh mục không được hỗ trợ.', 400);
                }
                $data[$name] = $table->getOptions($name);
            }
        }

        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function lookup(): void
    {
        $this->request->allowMethod(['get']);
        $consumer = match ($this->queryText('context', 32)) {
            'employee-qualifications' => 'EmployeeQualifications',
            'employee-certificates' => 'EmployeeCertificates',
            'employee-bank-accounts' => 'EmployeeBankAccounts',
            'employee-document-requests' => 'EmployeeDocumentRequests',
            'rewards' => 'Rewards',
            'disciplines' => 'Disciplines',
            'contracts' => 'Contracts',
            'appendix-contracts' => 'AppendixContracts',
            'att-grades' => 'AttGrades',
            'work-histories' => 'WorkHistories',
            'rosters' => 'Rosters',
            'leave-days' => 'LeaveDays',
            'overtimes' => 'Overtimes',
            'business-trips' => 'BusinessTrips',
            'maternities' => 'Maternities',
            'pregnancies' => 'Pregnancies',
            'employee-duties' => 'EmployeeDuties',
            'duty-rests' => 'DutyRests',
            'duty-daily-adjustments' => 'DutyDailyAdjustments',
            'workdays' => 'Workdays',
            'attendances' => 'Attendances',
            default => throw new ApiProblemException('Mục đích tra cứu nhân viên không hợp lệ.', 400),
        };
        $this->Authorization->authorize($this->fetchTable($consumer), 'view');
        $data = OptionService::searchEmployees($this->fetchTable('Employees'), $this->queryText('keyword', 100));
        $this->setJsonResponse(['success' => true, 'data' => $data]);
    }

    public function saveNew(): void
    {
        $this->request->allowMethod(['post']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'add');
        $this->saveEmployee($table);
    }

    public function saveExisting(?string $id = null): void
    {
        $this->request->allowMethod(['put']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'edit');
        $this->saveEmployee($table, $this->requireId($id));
    }

    public function delete(?string $id = null): void
    {
        $this->request->allowMethod(['delete']);
        $table = $this->fetchTable('Employees');
        $this->Authorization->authorize($table, 'delete');
        $id = $this->requireId($id);
        $saved = $table->getConnection()->transactional(function () use ($table, $id): bool {
            $employee = $this->getEmployee($table, $id, lock: true);
            $employee->set('is_deleted', true);
            (new EmployeeInputService())->applyAudit($employee, $this->currentUserId());

            return $table->save($employee, ['associated' => [], 'atomic' => false]) !== false;
        });
        if (!$saved) {
            throw new ApiProblemException('Không thể xóa nhân viên.', 422);
        }

        $this->setJsonResponse(['success' => true, 'message' => 'Đã xóa nhân viên.']);
    }

    private function saveEmployee(EmployeesTable $table, ?int $id = null): void
    {
        $input = $this->request->getData();
        if (!is_array($input) || ($input !== [] && array_is_list($input))) {
            throw new ApiProblemException('Dữ liệu hồ sơ không hợp lệ.', 400);
        }

        $service = new EmployeeInputService();
        $saved = $table->getConnection()->transactional(function () use ($table, $service, $input, $id): Employee|false {
            $employee = $id === null ? $table->newEmptyEntity() : $this->getEmployee($table, $id, lock: true);
            $fields = $service->filter($table, $employee, $input);
            if ($id !== null && $fields === []) {
                throw new ApiProblemException('Không có dữ liệu cần cập nhật.', 400);
            }
            $table->patchEntity($employee, $fields, ['fields' => array_keys($fields), 'associated' => []]);
            if (!$employee->hasErrors()) {
                $employee->setErrors((new EmployeeAddressValidator())->validate($table->getConnection(), $employee));
            }
            if ($employee->hasErrors()) {
                $this->setEntityErrorResponse($employee, 'Dữ liệu hồ sơ không hợp lệ.');

                return false;
            }

            $service->applyAudit($employee, $this->currentUserId());
            if (!$table->save($employee, ['associated' => [], 'atomic' => false])) {
                if (isset($employee->getErrors()['code']['uniqueCode'])) {
                    $this->setJsonResponse([
                        'success' => false,
                        'message' => 'Mã nhân viên đã tồn tại.',
                        'error_code' => 'DUPLICATE_CODE',
                        'errors' => ['code' => $employee->getErrors()['code']],
                    ], 409);
                } else {
                    $this->setEntityErrorResponse($employee, 'Không thể lưu hồ sơ.');
                }

                return false;
            }

            return $employee;
        });
        if ($saved !== false) {
            $this->setJsonResponse([
                'success' => true,
                'message' => $id === null ? 'Đã thêm nhân viên.' : 'Đã cập nhật hồ sơ.',
                'data' => ['id' => $saved->get('id')],
            ]);
        }
    }

    private function getEmployee(EmployeesTable $table, int $id, bool $lock = false): Employee
    {
        $query = $table->find('visible')->where(['Employees.id' => $id]);
        if ($lock && $table->getConnection()->getWriteDriver() instanceof Mysql) {
            $query->useWriteRole()->epilog('FOR UPDATE');
        }
        $employee = $query->first();
        if ($employee === null) {
            throw new ApiProblemException('Không tìm thấy nhân viên.', 404);
        }

        return $employee;
    }

    private function requireId(?string $value, int $max = EmployeesTable::MAX_ID): int
    {
        if (!$this->isValidIntegerId($value, max: $max)) {
            throw new ApiProblemException('ID không hợp lệ.', 400);
        }

        return (int)$value;
    }

    private function filteredEmployees(EmployeesTable $table): SelectQuery
    {
        $query = $table->find('visible');
        $keyword = $this->queryText('keyword', 100);
        if ($keyword !== '') {
            $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
            $query->where(['OR' => [
                'Employees.code LIKE' => $pattern,
                'Employees.employee_name LIKE' => $pattern,
                'Employees.mobile_phone LIKE' => $pattern,
            ]]);
        }
        foreach (['code', 'employee_name', 'mobile_phone', 'status'] as $field) {
            $value = $this->queryText($field, $field === 'employee_name' ? 100 : 32);
            if ($value !== '') {
                $query->where($field === 'status'
                    ? ['Employees.status' => $value]
                    : ['Employees.' . $field . ' LIKE' => '%' . addcslashes($value, '%_\\') . '%']);
            }
        }
        foreach (['employee_id', 'location_id', 'position_id', 'job_title_id', 'employee_type_id'] as $field) {
            $value = $this->queryText($field, 10);
            if ($value !== '') {
                $column = $field === 'employee_id' ? 'id' : $field;
                $query->where(['Employees.' . $column => $this->requireId($value)]);
            }
        }
        $orgIds = $this->getOrganizationFilter();
        if ($orgIds !== []) {
            $organizations = $table->getAssociation('OrgStructures')->getTarget();
            $descendants = (new OrgStructureHierarchyService($organizations))->getSelfAndDescendantIdsForMany($orgIds);
            $query->where($descendants === [] ? ['1 = 0'] : ['Employees.org_structure_id IN' => $descendants]);
        }

        foreach (['date_employment' => 'date', 'date_effective' => 'date_effective'] as $column => $prefix) {
            $from = $this->queryText($prefix . '_from', 10);
            $to = $this->queryText($prefix . '_to', 10);
            if ($from !== '') {
                $query->where(['Employees.' . $column . ' >=' => $this->parseDate($from)]);
            }
            if ($to !== '') {
                $until = (new DateTimeImmutable($this->parseDate($to)))->modify('+1 day');
                $query->where(['Employees.' . $column . ' <' => $until->format('Y-m-d 00:00:00')]);
            }
            if ($from !== '' && $to !== '' && $from > $to) {
                throw new ApiProblemException('Ngày từ không được sau ngày đến.', 400);
            }
        }

        return $query;
    }

    private function selectListFields(SelectQuery $query): SelectQuery
    {
        return $query->select(self::LIST_FIELDS)
            ->leftJoin(['Organization' => 'org_structures'], 'Organization.id = Employees.org_structure_id')
            ->leftJoin(['Location' => 'locations'], 'Location.id = Employees.location_id')
            ->leftJoin(['Position' => 'positions'], 'Position.id = Employees.position_id')
            ->leftJoin(['JobTitle' => 'job_titles'], 'JobTitle.id = Employees.job_title_id')
            ->orderBy(['Employees.date_employment' => 'DESC', 'Employees.id' => 'DESC']);
    }

    private function queryText(string $field, int $max): string
    {
        $value = $this->request->getQuery($field, '');
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')
            || str_contains($value, "\0") || mb_strlen($value) > $max
        ) {
            throw new ApiProblemException('Điều kiện tìm kiếm hoặc lookup không hợp lệ.', 400);
        }

        return trim($value);
    }

    private function getOrganizationFilter(): array
    {
        $raw = $this->queryText('org_structure_ids', 2399);
        if ($raw === '') {
            $legacy = $this->queryText('org_structure_id', 10);

            return $legacy === '' ? [] : [$this->requireId($legacy, OrgStructuresTable::MAX_ID)];
        }
        $tokens = explode(',', $raw);
        if (count($tokens) > 200) {
            throw new ApiProblemException('Chỉ được chọn tối đa 200 đơn vị.', 400);
        }

        return array_values(array_unique(array_map(
            fn(string $id): int => $this->requireId(trim($id), OrgStructuresTable::MAX_ID),
            $tokens,
        )));
    }

    private function setPage(string $title): void
    {
        $this->set([
            'pageTitle' => $title,
            'pageDescription' => 'Hồ sơ và thông tin công việc của nhân viên.',
            'breadcrumbs' => [
                ['title' => 'Nhân viên', 'url' => ['action' => 'index']],
                ['title' => $title, 'url' => null],
            ],
        ]);
    }

    private function showProfile(string $title, string $mode, ?Employee $employee = null): void
    {
        $this->setPage($title);
        if ($employee !== null && $this->hasPermission('work_histories.view')) {
            $this->set('historyPermissions', $this->getCrudPermissions($this->fetchTable('WorkHistories')));
        }
        $this->set([
            'profileMode' => $mode,
            'employeeId' => $employee?->get('id'),
        ]);
        $this->viewBuilder()->setTemplate('profile');
    }
}
