<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Model\Table\WorkHistoriesTable;
use App\Service\AttendanceConfigurationRules as Rules;
use App\Service\DutyFields;
use App\Service\OrgStructureHierarchyService;
use Cake\Database\Connection;
use Cake\Database\Query\SelectQuery;
use DateTimeImmutable;
use HashContext;

/** One request-scoped projection. Keep page rows only, but count and digest all matches. */
abstract class AttendanceActivityReport
{
    public const MAX_DAYS = 93;
    protected const PAGE = 50;
    protected const STAFF = [
        'employee_code' => 'Mã NV',
        'employee_name' => 'Họ và tên',
        'department' => 'Bộ phận',
    ];
    protected const STATES = [
        'Calculated' => 'Đã tính công',
        'Uncalculated' => 'Chưa tính công',
        'Review' => 'Cần đối soát',
        'Excluded' => 'Chưa duyệt hoặc đã hủy',
    ];
    protected const REFERENCES = [
        'location_id' => ['locations', 'location_name'],
        'position_id' => ['positions', 'position_name'],
        'job_title_id' => ['job_titles', 'job_title_name'],
        'employee_type_id' => ['employee_types', 'employee_type_name'],
    ];
    protected const STAFF_FIELDS = [
        'location_id' => 'Nơi làm việc',
        'employee_type_id' => 'Loại nhân viên',
        'position_id' => 'Chức vụ',
        'job_title_id' => 'Chức danh',
    ];

    protected Connection $db;
    protected WorkdayReportAssignments $history;
    protected array $filters;
    protected array $types;
    protected array $sheets = [];
    protected array $people = [];
    protected array $summary = [];
    protected array $warnings = [];
    protected array $dynamic = [];
    protected array $groups = [];
    protected array $orgs = [];
    protected string $start;
    protected string $stop;
    protected ?string $detailKey;
    private ?int $page;
    private string $tab;
    private ?array $found = null;
    private HashContext $hash;
    private int $cells = 0;

    /** Share one connection for references, history and results. */
    public function __construct(WorkHistoriesTable $history, private readonly OrgStructureHierarchyService $tree)
    {
        $this->db = $history->getConnection();
        $this->history = new WorkdayReportAssignments($history);
    }

    /** Labels define the filter whitelist for the page and all APIs. */
    abstract public static function fields(): array;

    /** Set up small catalogs and sheet definitions. */
    abstract protected function prepare(): void;

    /** Read all data for a bounded set of employees. */
    abstract protected function batch(array $ids): void;

    /** Finish employee, type and KPI totals after every batch. */
    abstract protected function finish(): void;

    /** Catalog and enum values are shared by validation and select widgets. */
    protected function choices(): array
    {
        $choices = ['state' => static::STATES, 'status' => DutyFields::LABELS['status']];
        if (static::TABLE !== 'employee_duties') {
            $statuses = $this->query(static::TABLE, 'status')->distinct()->execute();
            while ($row = $statuses->fetch('assoc')) {
                $status = $row['status'];
                if ($status !== null && $status !== '') {
                    $choices['status'][$status] ??= $status === '-1' ? 'Chưa xác định' : $status;
                }
            }
        }
        foreach (static::REFERENCES as $key => [$table, $field]) {
            if (isset(static::fields()[$key])) {
                $rows = $this->query($table, "id $field")->orderByAsc($field)->execute()->fetchAll('assoc');
                $choices[$key] = array_column($rows, $field, 'id');
            }
        }
        foreach ($this->types as $id => $type) {
            $choices['type_id'][$id] = $this->typeName($id);
        }
        $choices['type_id'] ??= [];

        return $choices;
    }

    /** Read only the configured type fields. */
    private function catalog(): void
    {
        $rows = $this->query(static::CATALOG, static::TYPE_FIELDS)
            ->orderByAsc('code')->orderByAsc('id')->execute()->fetchAll('assoc');
        $this->types = array_column($rows, null, 'id');
    }

    /** Keep deleted catalog IDs distinguishable on old transactions. */
    protected function typeName(int $id): string
    {
        $type = $this->types[$id] ?? null;

        return $type ? trim($type['code'] . ' · ' . $type[static::TYPE_NAME]) : ($id ? "#$id" : 'Chưa rõ loại');
    }

    /** Reference options never include free-text request data. */
    public function options(): array
    {
        $this->catalog();
        $data = ['orgs' => $this->tree->getTreeOptions()];
        $choices = $this->choices();
        foreach (static::fields() as $key => $label) {
            $data[$key] = [];
            foreach ($choices[$key] as $id => $name) {
                $data[$key][] = ['id' => (string)$id, 'name' => (string)$name];
            }
        }

        return $data;
    }

    /** Projections and SQL identifiers are internal constants only. */
    protected function query(string $table, string $fields): SelectQuery
    {
        return $this->db->selectQuery()->from($table)->select(explode(' ', $fields))->where(Rules::active($table));
    }

    /** Filter source rows at the database, including the full last calendar day. */
    protected function range(array $ids, string $date): array
    {
        return ['employee_id IN' => $ids, "$date >=" => $this->start, "$date <" => $this->stop];
    }

    /** Index one-to-many rows separately before projecting business groups. */
    protected function grouped(SelectQuery $query, ?string $date = null, string $id = 'employee_id'): array
    {
        $result = [];
        $statement = $query->execute();
        while ($row = $statement->fetch('assoc')) {
            if ($date === null) {
                $result[$row[$id]][] = $row;
            } else {
                $result[$row[$id]][substr($row[$date], 0, 10)][] = $row;
            }
        }

        return $result;
    }

    /** Match the saved business date, not the header month. Never merge competing periods. */
    protected function items(array $ids, array $fields): array
    {
        $query = $this->db->selectQuery()->from(['a' => 'attendances'])
            ->innerJoin(['i' => 'attendance_items'], 'a.id = i.attendance_id')
            ->select(['a.employee_id', 'a.attendance_month', 'stamp' => 'a.modified',
                'i.id', 'i.attendance_id', 'i.attendance_date', 'i.shift_id', 'i.workday_type'])
            ->select(array_map(static fn($field) => 'i.' . $field, $fields))
            ->where(Rules::active('a'))->where(Rules::active('i'))
            ->where($this->range($ids, 'i.attendance_date'))
            ->orderByAsc('i.attendance_date')->orderByAsc('i.id');

        return $this->grouped($query, 'attendance_date');
    }

    /** A repeated shift or competing attendance IDs cannot be safely added. */
    protected function ambiguous(array $items): bool
    {
        return count(array_unique(array_column($items, 'attendance_id'))) > 1
            || count(array_unique(array_column($items, 'shift_id'))) !== count($items);
    }

    /** A missing slot is distinct from an explicit zero. */
    protected function buckets(array $item, string $kind, int $count): array
    {
        $result = [];
        for ($i = 1; $i <= $count; $i++) {
            $id = (int)$item[$kind . '_type_id' . $i];
            if ($id) {
                $value = $item[$kind . '_hours' . $i];
                $this->sum($result, $id, $value === null ? null : (float)$value);
            }
        }

        return $result;
    }

    /** Both database queries and historical filters use this selected population. */
    protected function person(int $id, string $date): ?array
    {
        $assignment = $this->history->forDay($id, $date);
        if ($this->orgs && !isset($this->orgs[$assignment['org_structure_id']])) {
            return null;
        }
        foreach (static::STAFF_FIELDS as $key => $_) {
            if (!empty($this->filters[$key]) && $assignment[$key] !== $this->filters[$key]) {
                return null;
            }
        }
        if ($assignment['history_issue']) {
            $this->warnings['history'] = 'Có ngày thiếu hoặc chồng lấn lịch sử công tác.';
        }

        return $this->people[$id] + [
            'department' => $assignment['org_structure_name'],
            'position' => $assignment['position_name'],
            'job' => $assignment['job_title_name'],
            'location' => $assignment['location_name'],
        ];
    }

    /** A subtotal stays unknown until there is at least one known observation. */
    protected function sum(array &$row, string|int $key, ?float $amount): void
    {
        $row[$key] ??= null;
        if ($amount !== null) {
            $row[$key] = round(($row[$key] ?? 0) + $amount, 6);
        }
    }

    /** Keep all represented historical departments on a single employee summary. */
    protected function employee(array $row, array $metrics, ?int $type = null, ?float $value = null): void
    {
        $id = $row['employee_id'];
        $this->groups[$id] ??= array_intersect_key($row, self::STAFF);
        $group = &$this->groups[$id];
        $group['units'][$row['department'] ?? 'Chưa xác định'] = true;
        if ($type !== null) {
            $field = 'type_' . $type;
            $this->dynamic[$field] = ($this->types[$type]['code'] ?? "#$type") . " (#$type)";
            $this->sum($group, $field, $value);
        }
        foreach ($metrics as $field => $number) {
            $this->sum($group, $field, $number);
        }
    }

    /** Insert the dynamic columns once all represented types are known. */
    protected function employees(array $metrics): void
    {
        $sheet = &$this->sheets['employees'];
        asort($this->dynamic, SORT_NATURAL);
        $sheet['columns'] = self::STAFF + $this->dynamic + $metrics;
        foreach ($this->groups as $row) {
            $row['department'] = implode(' / ', array_keys($row['units']));
            unset($row['units']);
            $this->append('employees', $row);
        }
    }

    /** One table definition drives both the web tab and the matching workbook sheet. */
    protected function sheet(string $key, string $title, array $columns = [], bool $number = true): void
    {
        $this->sheets[$key] = [
            'title' => $title,
            'columns' => ($number ? ['number' => 'STT'] : []) + $columns,
            'rows' => [],
            'total' => 0,
            'totals' => [],
        ];
    }

    /** Aggregate before pagination. Internal IDs support scoped drilldown only. */
    protected function append(string $tab, array $row, ?string $key = null, array $sources = []): void
    {
        $sheet = &$this->sheets[$tab];
        $index = ++$sheet['total'];
        $row['number'] = $index;
        $visible = array_intersect_key($row, $sheet['columns']);
        foreach ($visible as $field => $value) {
            if (is_float($value) || is_int($value)) {
                if (!in_array($field, ['number', 'rate', 'company_rate', 'insurance_rate', 'order_days'], true)) {
                    $this->sum($sheet['totals'], $field, $value);
                }
            }
        }
        hash_update($this->hash, serialize([$tab, $visible]));
        if ($this->detailKey !== null) {
            if ($key === $this->detailKey && $tab === $this->tab) {
                $this->found = ['row' => $visible, 'columns' => $sheet['columns'], 'sources' => $sources];
            }

            return;
        }
        if ($this->page === null) {
            $this->cells += count($sheet['columns']);
            if ($this->cells > 180000 || count($sheet['columns']) > 500) {
                throw new ApiProblemException('Tệp quá lớn. Hãy thu hẹp khoảng ngày hoặc bộ phận.', 422);
            }
            $sheet['rows'][] = $visible;
        } elseif ($tab === $this->tab && intdiv($index - 1, self::PAGE) === $this->page - 1) {
            $sheet['rows'][] = $visible + ['key' => $key, 'person' => $row['employee_id'] ?? null];
        }
    }

    /** Shared business filters, including explicit zero selections. */
    protected function matches(string $field, mixed $value): bool
    {
        $filter = $this->filters[$field] ?? '';

        return $filter === '' || (string)$filter === (string)$value;
    }

    /** A comparison requires both observations. */
    protected function passes(string $state, ?float $delta): bool
    {
        return $this->matches('state', $state)
            && (empty($this->filters['difference']) || ($delta !== null && abs($delta) > 0.000001))
            && (empty($this->filters['only_unpaid']) || $state === 'Uncalculated');
    }

    /** Search, detail and full export consume exactly the same ordered projection. */
    public function build(array $filters, ?int $page, string $tab = 'detail', ?string $detailKey = null): array
    {
        $from = new DateTimeImmutable($filters['date_from']);
        $to = new DateTimeImmutable($filters['date_to']);
        if ($from > $to || $from->diff($to)->days >= self::MAX_DAYS) {
            throw new ApiProblemException('Kiểm tra thứ tự ngày và giới hạn ' . self::MAX_DAYS . ' ngày.', 422);
        }
        $this->filters = $filters;
        $this->page = $page;
        $this->tab = $tab;
        $this->detailKey = $detailKey;
        $this->start = $from->format('Y-m-d H:i:s');
        $this->stop = $to->modify('+1 day')->format('Y-m-d H:i:s');
        $this->hash = hash_init('sha256');
        hash_update($this->hash, serialize($filters));
        $this->catalog();
        $choices = $this->choices();
        $selection = [];
        foreach (static::fields() as $field => $label) {
            $value = $filters[$field];
            if ($value === null || $value === '') {
                continue;
            }
            if (!array_key_exists($value, $choices[$field])) {
                throw new ApiProblemException("Giá trị lọc không hợp lệ · $label", 422);
            }
            $selection[] = $label . ' · ' . $choices[$field][$value];
        }
        $references = array_fill_keys(['shift_id', ...WorkdayReportAssignments::ASSIGNMENT], null);
        if (!$this->history->validReferences($filters + $references)) {
            throw new ApiProblemException('Tham chiếu bộ lọc không hợp lệ.', 422);
        }
        if ($filters['org_structure_ids']) {
            $orgIds = $this->tree->getSelfAndDescendantIdsForMany($filters['org_structure_ids']);
            $this->orgs = array_fill_keys($orgIds, true);
            if (!$this->orgs) {
                throw new ApiProblemException('Bộ phận không hợp lệ.', 422);
            }
            $selection[] = 'Đơn vị và cấp dưới #' . implode(', ', $filters['org_structure_ids']);
        }
        $this->prepare();
        if (!isset($this->sheets[$tab])) {
            throw new ApiProblemException('Bảng dữ liệu không hợp lệ.', 400);
        }
        $people = $this->query('employees', 'id code employee_name')->orderByAsc('code')->orderByAsc('id');
        if ($filters['employee_id']) {
            $people->where(['id' => $filters['employee_id']]);
            $selection[] = 'Nhân viên #' . $filters['employee_id'];
        }
        $rows = $people->execute();
        while ($employee = $rows->fetch('assoc')) {
            $id = (int)$employee['id'];
            $this->people[$id] = [
                'employee_id' => $id,
                'employee_code' => $employee['code'],
                'employee_name' => $employee['employee_name'],
            ];
            if (count($this->people) === 64) {
                $this->loadBatch();
            }
        }
        if ($this->people) {
            $this->loadBatch();
        }
        if ($detailKey !== null) {
            return $this->found ?? throw new ApiProblemException('Không tìm thấy dòng trong phạm vi báo cáo.', 404);
        }
        $this->finish();
        if (!$this->groups && $page === null) {
            throw new ApiProblemException('Không có dữ liệu để xuất.', 422);
        }
        hash_update($this->hash, serialize([$this->summary, $this->dynamic]));

        return [
            'summary' => $this->summary,
            'warnings' => array_values($this->warnings),
            'sheets' => $this->sheets,
            'selection' => $selection ? implode('  •  ', $selection) : 'Tất cả',
            'from' => $filters['date_from'],
            'to' => $filters['date_to'],
            'page_size' => self::PAGE,
            'version' => hash_final($this->hash),
            'as_of' => date('Y-m-d H:i:s'),
        ];
    }

    /** History matching precedes all organizational and job filters. */
    private function loadBatch(): void
    {
        $ids = array_keys($this->people);
        $this->history->load($ids, $this->filters);
        $this->batch($ids);
        $this->people = [];
    }
}
