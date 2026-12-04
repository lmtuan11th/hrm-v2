<?php
declare(strict_types=1);

namespace App\Controller;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkdaysTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\OrgStructureHierarchyService;
use App\Service\WorkdayAnalysisService;
use Cake\ORM\Query\SelectQuery;
use DateTimeImmutable;

class WorkdaysController extends AppController
{
    private const PAGE_SIZE = 100;

    public function index(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('Workdays'), 'index');
        $this->set([
            'pageTitle' => 'Phân tích ngày công',
            'breadcrumbs' => [['title' => 'Chấm công']],
            'currentMonth' => (new DateTimeImmutable())->format('Y-m'),
            'writeEnabled' => WorkdayAnalysisService::writesEnabled(),
        ]);
    }

    public function getOptions(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('Workdays'), 'view');
        $this->setJsonResponse([
            'success' => true,
            'data' => ['org_structures' => $this->organizations()->getTreeOptions()],
        ]);
    }

    public function getList(): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('Workdays'), 'view');
        $filters = $this->getStringQueryFilters(['month', 'employee_id', 'date_from', 'date_to', 'page']);
        $month = WorkdayAnalysisService::monthStart($filters['month']);
        $orgIds = $this->resolveOrganizationIds($this->request->getQuery('org_structure_ids', []));
        $page = $filters['page'] === '' ? 1 : $this->requireId($filters['page'], 'Trang');
        $from = $this->dateFilter($filters['date_from']);
        $to = $this->dateFilter($filters['date_to']);
        if ($from !== null && $to !== null && $from > $to) {
            throw new ApiProblemException('Từ ngày phải nhỏ hơn hoặc bằng đến ngày.', 422);
        }

        $query = $this->displayQuery()->where([
            'Workdays.work_date >=' => max($month, $from ?? $month)->format('Y-m-d H:i:s'),
            'Workdays.work_date <' => min($month->modify('+1 month'), $to?->modify('+1 day') ?? $month->modify('+1 month'))
                ->format('Y-m-d H:i:s'),
        ]);
        if ($filters['employee_id'] !== '') {
            $query->where(['Workdays.employee_id' => $this->requireId($filters['employee_id'], 'Nhân viên')]);
        }
        if ($orgIds !== []) {
            $query->where(['Employees.org_structure_id IN' => $orgIds]);
        }

        $total = $query->count();
        $page = min($page, max(1, (int)ceil($total / self::PAGE_SIZE)));
        $rows = $query->orderBy([
            'Workdays.work_date' => 'ASC', 'Workdays.employee_id' => 'ASC', 'Workdays.id' => 'ASC',
        ])->limit(self::PAGE_SIZE)->offset(($page - 1) * self::PAGE_SIZE)
            ->all()->map($this->formatRow(...))->toList();

        $this->setJsonResponse([
            'success' => true,
            'data' => $rows,
            'total' => $total,
            'page' => $page,
            'page_size' => self::PAGE_SIZE,
        ]);
    }

    public function view(?string $id = null): void
    {
        $this->request->allowMethod(['get']);
        $this->Authorization->authorize($this->fetchTable('Workdays'), 'view');
        $row = $this->displayQuery()
            ->where(['Workdays.id' => $this->requireId($id, 'Ngày công', Rules::MAX_UNSIGNED_ID)])
            ->first() ?? throw new ApiProblemException('Không tìm thấy ngày công.', 404);
        $this->setJsonResponse(['success' => true, 'data' => $this->formatRow($row)]);
    }

    public function analyse(): void
    {
        $this->request->allowMethod(['post']);
        $this->Authorization->authorize($this->fetchTable('Workdays'), 'analyse');
        $month = $this->request->getData('month');
        if (!is_string($month)) {
            throw new ApiProblemException('Tháng phải có dạng YYYY-MM.', 422);
        }
        $month = trim($month);
        WorkdayAnalysisService::monthStart($month);
        $choice = $this->request->getData('preview', true);
        if (!in_array($choice, [true, false, 'true', 'false', 1, 0, '1', '0'], true)) {
            throw new ApiProblemException('Chế độ phân tích không hợp lệ.', 422);
        }
        $preview = in_array($choice, [true, 'true', 1, '1'], true);
        if (!$preview && !WorkdayAnalysisService::writesEnabled()) {
            throw new ApiProblemException('Chưa cho phép ghi kết quả phân tích ngày công.', 403);
        }

        $ids = $this->ids($this->request->getData('employee_ids', []), 'Nhân viên');
        $orgIds = $this->resolveOrganizationIds($this->request->getData('org_structure_ids', []));
        if ($ids === [] && $orgIds === []) {
            throw new ApiProblemException('Chọn nhân viên hoặc đơn vị cần phân tích.', 422);
        }
        $query = $this->fetchTable('Employees')->find()->select(['id', 'code', 'employee_name'])
            ->where(Rules::active('Employees'));
        if ($ids !== []) {
            $query->where(['Employees.id IN' => $ids]);
        }
        if ($orgIds !== []) {
            $query->where(['Employees.org_structure_id IN' => $orgIds]);
        }
        $employees = $query->limit(WorkdayAnalysisService::MAX_EMPLOYEES + 1)->enableHydration(false)->all()->toList();
        $selected = array_column($employees, 'id');
        if (count($selected) > WorkdayAnalysisService::MAX_EMPLOYEES) {
            throw new ApiProblemException('Chọn tối đa 100 nhân viên mỗi lần.', 422);
        }
        if ($selected === [] || array_diff($ids, $selected) !== []) {
            throw new ApiProblemException('Nhân viên không tồn tại hoặc không thuộc bộ lọc đơn vị.', 422);
        }

        $result = (new WorkdayAnalysisService($this->getTableLocator()))
            ->analyse($month, $selected, $this->currentUserId(), $preview);
        $this->setJsonResponse([
            'success' => true,
            'message' => $preview ? 'Đã xem trước phân tích ngày công.' : 'Đã phân tích ngày công.',
            'data' => $result,
            'employees' => array_column($employees, null, 'id'),
        ]);
    }

    private function displayQuery(): SelectQuery
    {
        return $this->fetchTable('Workdays')->find('forDisplay')
            ->where(['Employees.id IS NOT' => null])->where(Rules::active('Employees'))
            ->enableHydration(false);
    }

    private function formatRow(array $row): array
    {
        return Rules::dates($row, WorkdaysTable::DATE_FIELDS);
    }

    private function dateFilter(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }
        $date = preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new ApiProblemException('Ngày lọc không hợp lệ.', 422);
        }

        return $date;
    }

    private function organizations(): OrgStructureHierarchyService
    {
        return new OrgStructureHierarchyService($this->fetchTable('OrgStructures'));
    }

    private function resolveOrganizationIds(mixed $values): array
    {
        $ids = $this->ids($values, 'Đơn vị', Rules::MAX_UNSIGNED_ID);
        if ($ids === []) {
            return [];
        }
        $expanded = $this->organizations()->getSelfAndDescendantIdsForMany($ids);
        if (array_diff($ids, $expanded) !== []) {
            throw new ApiProblemException('Đơn vị không tồn tại hoặc đã lưu trữ.', 422);
        }

        return $expanded;
    }

    /** @return list<int> */
    private function ids(mixed $values, string $label, int $max = 2147483647): array
    {
        if (!is_array($values) || !array_is_list($values)) {
            throw new ApiProblemException($label . ' phải là danh sách ID.', 422);
        }

        return array_values(array_unique(array_map(fn(mixed $id): int => $this->requireId($id, $label, $max), $values)));
    }

    private function requireId(mixed $value, string $label, int $max = 2147483647): int
    {
        if (!$this->isValidIntegerId($value, max: $max)) {
            throw new ApiProblemException($label . ' không hợp lệ.', 422);
        }

        return (int)$value;
    }
}
