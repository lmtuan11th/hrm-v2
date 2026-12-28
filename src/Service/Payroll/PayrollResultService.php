<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollsTable;
use App\Service\Payroll\Provider\EmployeeProvider;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Query\SelectQuery;
use Cake\ORM\Locator\LocatorInterface;

/** Read saved results and maintain the three result tables inside the caller's employee transaction. */
final class PayrollResultService
{
    public const VERSION = 'HRM_V2_PHASE05:';
    public const PRODUCT_WARNING = 'Nguồn sản phẩm hoặc thưởng đã thay đổi. Cần đối soát và tính lại bản nháp.';
    private const SNAPSHOT = [
        'formula_name_snapshot', 'formula_type_snapshot', 'formula_snapshot', 'order_no_snapshot', 'inputs_snapshot',
    ];
    private readonly Connection $db;
    private readonly EmployeeProvider $employees;
    public readonly bool $snapshot;
    public readonly PayrollActionHistory $history;

    /** Detect the optional historical evidence columns once per request. */
    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actorId,
        private readonly bool $all,
    ) {
        $this->db = $tables->get('Payrolls')->getConnection();
        $this->employees = new EmployeeProvider($tables, $actorId, $all);
        $this->history = new PayrollActionHistory($this->db, $actorId);
        $schema = $this->db->getSchemaCollection()->describe('payroll_detail_items');
        $this->snapshot = !array_diff(self::SNAPSHOT, $schema->columns());
    }

    /** Filter by both the employee's monthly scope and the specific assignment stored on the result. */
    public function visible(array $filters): SelectQuery
    {
        [$from, $to] = PayrollContextService::period($filters['payroll_month']);
        $people = $this->employees->people($filters, $from, $to)->select('e.id', true)->orderBy([], true);
        $histories = $this->employees->visibleHistories($from, $to, $filters['org_structure_id'] ?? 0);
        $query = $this->db->selectQuery()->from(['p' => 'payrolls'])->useWriteRole()
            ->innerJoin(['e' => 'employees'], 'e.id = p.employee_id')
            ->innerJoin(['w' => 'work_histories'], 'w.id = p.work_history_id AND w.employee_id = e.id')
            ->leftJoin(['o' => 'org_structures'], 'o.id = w.org_structure_id')
            ->leftJoin(['g' => 'payroll_groups'], 'g.id = w.payroll_group_id')
            ->where([
                'p.is_deleted' => 0, 'p.payroll_month >=' => $from, 'p.payroll_month <=' => $to . ' 23:59:59',
                'p.employee_id IN' => $people,
                'p.work_history_id IN' => $histories,
            ]);
        if (!empty($filters['payroll_ids'])) {
            $query->where(['p.id IN' => $filters['payroll_ids']]);
        }
        if (!empty($filters['payroll_status'])) {
            $query->where(['p.status' => $filters['payroll_status']]);
        }
        if (!empty($filters['payroll_group_id'])) {
            $query->where(['w.payroll_group_id' => $filters['payroll_group_id']]);
        }

        return $query;
    }

    /** Expose only saved master values. Current configuration supplies labels for the list only. */
    public function page(array $filters, int $page): array
    {
        if (($filters['payroll_status'] ?? '') === 'new') {
            return $this->uncalculated($filters, $page);
        }
        if (($filters['payroll_status'] ?? '') === 'stale') {
            return $this->stalePage($filters, $page);
        }
        $query = $this->visible($filters);
        $statusQuery = $this->visible(['payroll_month' => $filters['payroll_month']]);
        $statuses = $statusQuery->select(['status' => 'p.status'])->distinct()->where(['p.status IS NOT' => null])
            ->orderByAsc('p.status')->execute()->fetchAll('assoc');
        $count = (clone $query)->select(['total' => $query->func()->count('*')])->execute()->fetch('assoc');
        $total = (int)$count['total'];
        $size = PayrollContextService::BATCH;
        $page = min($page, max(1, (int)ceil($total / $size)));
        $headers = $query->select(['p.*', 'employee_code' => 'e.code', 'employee_name' => 'e.employee_name',
            'org_structure_name' => 'o.org_structure_name', 'payroll_group_name' => 'g.payroll_group_name',
            'payroll_group_id' => 'w.payroll_group_id'])
            ->orderByAsc('e.code')->orderByAsc('p.id')->limit($size)->offset(($page - 1) * $size)
            ->execute()->fetchAll('assoc');
        $reviews = $this->review($headers, $filters['payroll_month']);
        $rows = [];
        $columns = [];
        $config = $headers ? $this->tables->get('PayrollFormulas')->configuration() : [];
        $labels = [];
        foreach ($config as $formula) {
            if (!$formula['is_bonus'] && $formula['is_save_payroll']) {
                $group = $formula['is_all_payroll_group'] ? 0 : $formula['payroll_group_id'];
                $labels[$group][$formula['code']] = $formula;
            }
        }
        foreach ($headers as $header) {
            $row = array_intersect_key($header, array_flip([
                'id', 'employee_id', 'employee_code', 'employee_name', 'org_structure_name',
                'payroll_group_name', 'payroll_month', 'work_history_id', 'status',
            ]));
            $row['recalculable'] = $this->draft($header);
            $row += $reviews[$header['id']] ?? ['sync' => 'unverified'];
            $row['values'] = [];
            for ($i = 1; $i <= PayrollsTable::MASTER_SLOTS; $i++) {
                $code = $header['element' . $i];
                if ($code === null || $code === '') {
                    continue;
                }
                $row['values'][$code] = $header['value' . $i];
                $formula = $labels[$header['payroll_group_id']][$code] ?? $labels[0][$code] ?? [];
                $type = $formula['formula_type'] ?? null;
                $column = [
                    'code' => $code, 'name' => $formula['formula_name'] ?? $code, 'type' => $type,
                    'order_no' => $formula['order_no'] ?? $i, 'precision' => $type === 'Number' ? 4 : null,
                ];
                if (isset($columns[$code]) && $columns[$code] !== $column) {
                    $column = [
                        'code' => $code, 'name' => $code, 'type' => null,
                        'order_no' => min($columns[$code]['order_no'], $column['order_no']), 'precision' => null,
                    ];
                }
                $columns[$code] = $column;
            }
            $rows[] = $row;
        }
        usort($columns, static function (array $a, array $b): int {
            return [$a['order_no'], $a['code']] <=> [$b['order_no'], $b['code']];
        });

        return [
            'data' => $rows, 'columns' => $columns, 'statuses' => array_column($statuses, 'status'),
            'total' => $total, 'page' => $page, 'page_size' => $size,
        ];
    }

    /** Compare all saved master slots and active detail rows against the recorded projection. */
    private function integrity(array $headers, array $events): array
    {
        $ids = array_column($headers, 'id');
        $query = $this->db->selectQuery()->from(['d' => 'payroll_details'])->useWriteRole()
            ->leftJoin(['i' => 'payroll_detail_items'], 'i.payroll_detail_id = d.id AND i.is_deleted = 0')
            ->select(['d.payroll_id', 'detail_id' => 'd.id', 'i.slot_no', 'i.element', 'i.value'])
            ->where(['d.payroll_id IN' => $ids, 'd.is_deleted' => 0])->orderByAsc('d.id')->orderByAsc('i.slot_no');
        if ($this->snapshot) {
            $query->select(array_map(static fn(string $field): string => "i.$field", self::SNAPSHOT));
        }
        $items = [];
        $groups = [];
        foreach ($query->execute()->fetchAll('assoc') as $item) {
            $id = $item['payroll_id'];
            $groups[$id][$item['detail_id']] = true;
            $index = count($items[$id] ?? []);
            if ((int)$item['slot_no'] !== $index % PayrollsTable::DETAIL_SLOTS + 1
                || count($groups[$id]) !== intdiv($index, PayrollsTable::DETAIL_SLOTS) + 1) {
                $items[$id][] = [];
                continue;
            }
            unset($item['payroll_id'], $item['detail_id'], $item['slot_no']);
            $items[$id][] = $item;
        }
        $valid = [];
        foreach ($headers as $header) {
            $id = $header['id'];
            $event = $events[$id] ?? [];
            $master = [];
            $empty = false;
            for ($slot = 1; $slot <= PayrollsTable::MASTER_SLOTS; $slot++) {
                $code = $header["element$slot"];
                $value = $header["value$slot"];
                if ($code === null && $value === null) {
                    $empty = true;
                    continue;
                }
                if ($empty || $code === null || $value === null || isset($master[$code])) {
                    continue 2;
                }
                $master[$code] = $value;
            }
            $detail = $items[$id] ?? [];
            if (!$master || !$detail || in_array([], $detail, true) || $event['new_status'] !== $header['status']) {
                continue;
            }
            $projection = ['master' => $master, 'items' => $detail];
            $valid[$id] = hash_equals($event['result_hash'], self::resultHash($header, $projection));
        }

        return $valid;
    }

    /** Bind the result to its employee, assignment, period, slots and historical evidence. */
    private static function resultHash(array $header, array $projection): string
    {
        $items = [];
        foreach ($projection['items'] as $item) {
            $item['order_no_snapshot'] = isset($item['order_no_snapshot']) ? (int)$item['order_no_snapshot'] : null;
            $items[] = $item;
        }

        return hash('sha256', json_encode([
            (int)$header['employee_id'], (int)$header['work_history_id'], substr($header['payroll_month'], 0, 10),
            $projection['master'], $items,
        ], JSON_THROW_ON_ERROR));
    }

    /** Check only saved result hashes. Reports must never re-evaluate current payroll inputs. */
    public function verifyStoredResults(array $headers): void
    {
        if (!$headers || !$this->history->enabled) {
            return;
        }
        $events = $this->history->latest(array_column($headers, 'id'));
        $checked = array_filter($headers, static fn(array $row): bool =>
            isset($events[$row['id']]) || str_contains((string)$row['description'], ':A8:'));
        if (!$checked) {
            return;
        }
        $valid = $this->integrity($checked, $events);
        foreach ($checked as $row) {
            if (empty($valid[$row['id']])) {
                throw new ApiProblemException('Bảng lương không khớp lịch sử thao tác. Cần đối soát.', 409);
            }
        }
    }

    /** Archived or unverified records never become approvable merely because the values look plausible. */
    private function review(array $headers, string $month): array
    {
        if (!$headers || !$this->history->enabled) {
            return [];
        }
        $events = $this->history->latest(array_column($headers, 'id'));
        $existing = $this->existing(array_unique(array_column($headers, 'employee_id')), $month, includeHistory: false);
        $checked = array_filter($headers, static fn(array $header): bool => isset($events[$header['id']]));
        $valid = $checked ? $this->integrity($checked, $events) : [];
        $ids = [];
        foreach ($checked as $header) {
            if (($valid[$header['id']] ?? false) && $header['status'] !== PayrollsTable::LOCKED) {
                $ids[] = $header['employee_id'];
            }
        }
        $sources = [];
        if ($ids && $this->snapshot) {
            $service = new PayrollCalculationService($this->tables, $this->actorId, $this->all);
            try {
                $sources = $service->sourceHashes($month, $ids);
            } catch (ApiProblemException) {
                // An unavailable source must not conceal the saved results or authorize a transition.
            }
        }
        $reviews = [];
        foreach ($headers as $header) {
            $id = $header['id'];
            $event = $events[$id] ?? null;
            $source = $sources[$header['employee_id']] ?? null;
            $sync = match (true) {
                count($existing[$header['employee_id']] ?? []) !== 1 => 'invalid',
                !$event || !$this->snapshot || !str_starts_with((string)$header['description'], self::VERSION)
                    || !str_contains($header['description'], ':A8:') => 'unverified',
                !($valid[$id] ?? false) => 'invalid',
                $header['status'] === PayrollsTable::LOCKED => 'frozen',
                $source !== $event['source_hash'] => 'stale',
                default => 'current',
            };
            $reviews[$id] = [
                'sync' => $sync,
                'version' => hash('sha256', json_encode([
                    $header['description'], $header['status'], $event, $sync, $source,
                ], JSON_THROW_ON_ERROR)),
            ];
        }

        return $reviews;
    }

    /** Authorize the payroll itself before looking up any actions. */
    public function audit(string $month, int $id): array
    {
        $row = $this->visible(['payroll_month' => $month])->select('p.id')->where(['p.id' => $id])
            ->execute()->fetch('assoc');
        if (!$row) {
            throw new ApiProblemException('Không tìm thấy bảng lương trong phạm vi truy cập.', 404);
        }

        return $this->history->events($id);
    }

    /** List candidates without creating placeholder payrolls. */
    private function uncalculated(array $filters, int $page): array
    {
        [$from, $to] = PayrollContextService::period($filters['payroll_month']);
        $query = $this->employees->people($filters, $from, $to);
        $count = (clone $query)->select(['total' => $query->func()->count('*')], true)->orderBy([], true)
            ->execute()->fetch('assoc');
        $total = (int)$count['total'];
        $size = PayrollContextService::BATCH;
        $page = min($page, max(1, (int)ceil($total / $size)));
        $people = $query->limit($size)->offset(($page - 1) * $size)->execute()->fetchAll('assoc');
        $histories = $people ? $this->employees->assignments(array_column($people, 'id'), $from, $to) : [];
        $data = [];
        foreach ($people as $person) {
            $assignments = $histories[$person['id']] ?? [];
            $history = count($assignments) === 1 ? $assignments[0] : [];
            $data[] = [
                'id' => null, 'employee_id' => $person['id'], 'employee_code' => $person['code'],
                'employee_name' => $person['name'], 'org_structure_name' => $history['org_structure_name'] ?? null,
                'payroll_group_name' => $history['payroll_group_name'] ?? null, 'payroll_month' => $from,
                'status' => 'new', 'values' => [], 'recalculable' => false, 'sync' => null,
            ];
        }

        return compact('data', 'total', 'page') + ['columns' => [], 'statuses' => [], 'page_size' => $size];
    }

    /** A derived state is filtered after reconciliation, before pagination. */
    private function stalePage(array $filters, int $page): array
    {
        $filters['payroll_status'] = PayrollsTable::DRAFT;
        $size = PayrollContextService::BATCH;
        $total = 0;
        $rows = $columns = $last = [];
        for ($index = 1; ; $index++) {
            $result = $this->page($filters, $index);
            foreach ($result['data'] as $row) {
                if (!$row['recalculable'] || $row['sync'] === 'current') {
                    continue;
                }
                if ($total % $size === 0) {
                    $last = [];
                }
                $last[] = $row;
                if (intdiv($total, $size) + 1 === $page) {
                    $rows[] = $row;
                }
                $total++;
            }
            $columns += array_column($result['columns'], null, 'code');
            if ($index * $size >= $result['total']) {
                break;
            }
        }
        if (!$rows && $last) {
            $rows = $last;
            $page = (int)ceil($total / $size);
        }
        $codes = [];
        foreach ($rows as $row) {
            $codes += $row['values'];
        }

        return ['data' => $rows, 'total' => $total, 'page' => $page, 'page_size' => $size,
            'columns' => array_values(array_intersect_key($columns, $codes)), 'statuses' => $result['statuses']];
    }

    /** Batch read of stored slots only. No reconciliation against live inputs or formulas. */
    public function storedSteps(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $fields = [
            'payroll_id' => 'd.payroll_id', 'code' => 'i.element', 'result' => 'i.value',
            'slot_no' => 'i.slot_no', 'detail_id' => 'd.id',
        ];
        if ($this->snapshot) {
            $fields += [
                'name' => 'i.formula_name_snapshot', 'type' => 'i.formula_type_snapshot',
                'formula' => 'i.formula_snapshot', 'order_no' => 'i.order_no_snapshot', 'inputs' => 'i.inputs_snapshot',
            ];
        }
        $query = $this->db->selectQuery()->from(['d' => 'payroll_details'])->useWriteRole()
            ->innerJoin(['i' => 'payroll_detail_items'], 'i.payroll_detail_id = d.id')
            ->select($fields)->where(['d.payroll_id IN' => $ids, 'd.is_deleted' => 0, 'i.is_deleted' => 0])
            ->orderByAsc('d.id')->orderByAsc('i.slot_no');
        $steps = [];
        foreach ($query->execute()->fetchAll('assoc') as $step) {
            $id = $step['payroll_id'];
            unset($step['payroll_id']);
            $steps[$id][] = $step;
        }

        return $steps;
    }

    /** Never reconstruct historical formulas from the live catalog. */
    public function detail(string $month, int $id): array
    {
        $header = $this->visible(['payroll_month' => $month])->where(['p.id' => $id])->select([
            'p.*', 'employee_code' => 'e.code', 'employee_name' => 'e.employee_name',
            'org_structure_name' => 'o.org_structure_name', 'payroll_group_name' => 'g.payroll_group_name',
        ])->execute()->fetch('assoc');
        if (!$header) {
            throw new ApiProblemException('Không tìm thấy bảng lương trong phạm vi truy cập.', 404);
        }
        $row = array_intersect_key($header, array_flip([
            'id', 'employee_code', 'employee_name', 'org_structure_name', 'payroll_group_name',
            'payroll_month', 'status', 'work_history_id', 'modified', 'created', 'employee_id', 'description',
        ]));
        $row['steps'] = $this->storedSteps([$id])[$id] ?? [];
        $row['snapshot'] = $row['steps'] !== [];
        $row['warnings'] = [];
        if ($this->history->enabled) {
            $row['sync'] = $this->review([$header], $month)[$id]['sync'];
            $notice = match ($row['sync']) {
                'stale' => $row['status'] === PayrollsTable::APPROVED
                    ? 'Nguồn đã thay đổi. Cần hủy duyệt và tính lại trước khi khóa.'
                    : 'Nguồn đã thay đổi. Cần tính lại bảng lương.',
                'invalid' => 'Kết quả đã lưu hoặc lịch sử thao tác không khớp. Cần đối soát.',
                'unverified' => 'Thiếu thông tin đối soát. Cần kiểm tra trước khi duyệt.',
                default => null,
            };
            if ($notice) {
                $row['warnings'][] = $notice;
            }
        } elseif ($row['status'] !== PayrollsTable::LOCKED && str_contains((string)$row['description'], ':P7:')) {
            try {
                $service = new PayrollContextService($this->tables, $this->actorId, $this->all, monthly: true);
                $context = $service->detail($month, (int)$row['employee_id']);
                if (!$context['can_calculate'] || self::productChanged($row['description'], $context['product_sources'] ?? [])) {
                    $row['warnings'][] = self::PRODUCT_WARNING;
                }
            } catch (ApiProblemException) {
                $row['warnings'][] = 'Không xác minh được nguồn sản phẩm của bảng lương đã lưu.';
            }
        }
        unset($row['description'], $row['employee_id']);
        foreach ($row['steps'] as &$step) {
            $row['snapshot'] = $row['snapshot'] && isset($step['formula']);
            $step['inputs'] = isset($step['inputs']) ? json_decode($step['inputs'], true) : null;
            unset($step['inputs']['__report']);
            if (isset($step['inputs']['__product'])) {
                $row['product_sources'] = $step['inputs']['__product'];
                unset($step['inputs']['__product']);
            }
            if (isset($step['inputs']['__group'])) {
                $step['group'] = $step['inputs']['__group'];
                $step['evidence'] = $step['inputs']['__evidence'] ?? null;
                unset($step['inputs']['__group'], $step['inputs']['__evidence']);
            }
        }
        unset($step);

        return $row;
    }

    /** Check the entire employee-month for duplicates or a different assignment, including legacy drafts. */
    public function existing(array $ids, string $month, bool $lock = false, bool $includeHistory = true): array
    {
        if (!$ids) {
            return [];
        }
        [$from, $to] = PayrollContextService::period($month);
        $query = $this->db->selectQuery()->from('payrolls')->useWriteRole()
            ->select(['id', 'employee_id', 'work_history_id', 'status', 'description', 'modified'])
            ->where(['employee_id IN' => $ids, 'payroll_month >=' => $from,
                'payroll_month <=' => $to . ' 23:59:59', 'is_deleted' => 0])->orderByAsc('id');
        if ($lock && $this->db->getDriver() instanceof Mysql) {
            $query->epilog('FOR UPDATE');
        }
        $existing = [];
        $rows = $query->execute()->fetchAll('assoc');
        $events = $includeHistory ? $this->history->latest(array_column($rows, 'id')) : [];
        foreach ($rows as $row) {
            $row['event_id'] = $events[$row['id']]['id'] ?? null;
            $row['source_hash'] = $events[$row['id']]['source_hash'] ?? null;
            $existing[$row['employee_id']][] = $row;
        }

        return $existing;
    }

    /** Legacy statuses have no confirmed workflow, so only drafts created here may be replaced. */
    public function draft(array $row): bool
    {
        return $row['status'] === PayrollsTable::DRAFT && str_starts_with((string)$row['description'], self::VERSION)
            && ($this->history->enabled || !str_contains($row['description'], ':A8:'));
    }

    /** A compact revision supports stale checks even on installations without the optional detail columns. */
    private static function productVersion(array $sources): string
    {
        return $sources ? ':P7:' . substr(hash('sha256', json_encode($sources, JSON_THROW_ON_ERROR)), 0, 32) : '';
    }

    public static function productChanged(?string $description, array $sources): bool
    {
        $position = strpos((string)$description, ':P7:');
        $stored = $position === false ? '' : substr($description, $position);

        return $stored !== self::productVersion($sources);
    }

    /** Validate every slot before writing, including results that appear only in detail. */
    public static function project(
        array $steps,
        bool $snapshot = false,
        array $products = [],
        array $configuration = [],
        array $variables = [],
    ): array {
        $configuration = array_column($configuration, null, 'code');
        $master = [];
        $items = [];
        foreach ($steps as $step) {
            $code = $step['code'];
            $value = $step['result'];
            if ($value === null || mb_strlen($code) > 50 || mb_strlen((string)$value) > 100) {
                throw new ApiProblemException("$code: Kết quả thiếu hoặc vượt độ dài lưu trữ.", 422);
            }
            $value = is_bool($value) ? (string)(int)$value : (string)$value;
            if ($step['save']) {
                $master[$code] = $value;
            }
            $item = ['element' => $code, 'value' => $value];
            if ($snapshot) {
                $source = $step['inputs'];
                if (isset($configuration[$code])) {
                    $formula = $configuration[$code];
                    $meta = ['formula_id' => $formula['id'], 'statistic_type' => $formula['statistic_type']];
                    $direct = $variables[trim($step['formula'], " []\t\n\r")] ?? null;
                    if ($direct && count($source) === 1) {
                        $meta += ['unit' => $direct['unit'], 'currency_id' => $direct['currency_id']];
                    }
                    $source['__report'] = $meta;
                }
                if ($products && !$items) {
                    $source['__product'] = $products;
                }
                if (isset($step['group'])) {
                    $source['__group'] = $step['group'];
                    $source['__evidence'] = $step['evidence'] ?? null;
                }
                $inputs = json_encode($source, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                if (strlen($inputs) > 65535) {
                    throw new ApiProblemException("$code: Dữ liệu đối soát vượt giới hạn TEXT.", 422);
                }
                $item += array_combine(self::SNAPSHOT, [
                    $step['name'], $step['type'], $step['formula'], $step['order_no'], $inputs,
                ]);
            }
            $items[] = $item;
        }
        if (count($master) > PayrollsTable::MASTER_SLOTS) {
            throw new ApiProblemException('Vượt 30 phần tử tổng hợp. Giảm số phần tử đánh dấu lưu bảng lương.', 422);
        }

        return ['master' => $master, 'items' => $items];
    }

    /** Persist only calculated values. A new revision also invalidates concurrent previews within the same second. */
    public function write(array $row, ?int $id, int $actorId): int
    {
        if (!$this->db->inTransaction() || $actorId !== $this->actorId) {
            throw new ApiProblemException('Cần giao dịch hợp lệ để ghi bảng lương.', 409);
        }
        $employee = $row['employee_id'];
        $saved = $this->existing([$employee], $row['payroll_month'], true)[$employee] ?? [];
        if (($id === null && $saved) || ($id !== null && (count($saved) !== 1 || (int)$saved[0]['id'] !== $id
            || !$this->draft($saved[0]) || $saved[0]['work_history_id'] != $row['work_history_id']))) {
            throw new ApiProblemException('Bảng lương đã thay đổi hoặc không được tính lại.', 409);
        }
        $now = date('Y-m-d H:i:s');
        $audit = ['modified' => $now, 'modified_by' => $actorId];
        $created = ['created' => $now, 'created_by' => $actorId];
        $header = [
            'employee_id' => $row['employee_id'], 'work_history_id' => $row['work_history_id'],
            'payroll_month' => $row['payroll_month'], 'status' => PayrollsTable::DRAFT,
            'description' => self::VERSION . bin2hex(random_bytes(12)) . ($this->history->enabled ? ':A8:' : '')
                . self::productVersion($row['product_sources'] ?? []),
            'is_deleted' => 0,
        ] + $audit;
        $master = $row['projection']['master'];
        $codes = array_keys($master);
        for ($i = 1; $i <= PayrollsTable::MASTER_SLOTS; $i++) {
            $header['element' . $i] = $codes[$i - 1] ?? null;
            $header['value' . $i] = $master[$codes[$i - 1] ?? ''] ?? null;
        }
        if ($id === null) {
            $header['code'] = bin2hex(random_bytes(16));
            $id = (int)$this->db->insert('payrolls', $header + $created)->lastInsertId();
        } else {
            $updated = $this->db->update('payrolls', $header, [
                'id' => $id, 'status' => PayrollsTable::DRAFT, 'is_deleted' => 0,
            ]);
            if ($updated->rowCount() !== 1) {
                throw new ApiProblemException('Bảng lương đã thay đổi. Vui lòng xem trước lại.', 409);
            }
        }
        $this->replaceDetails($id, $row['projection']['items'], $audit, $created);
        if ($this->history->enabled) {
            $this->history->append(
                $id, $saved ? 'Recalculate' : 'Calculate', $saved ? PayrollsTable::DRAFT : null,
                PayrollsTable::DRAFT, '', $now,
                ['source_hash' => $row['source_hash'], 'result_hash' => self::resultHash($header, $row['projection'])],
            );
        }

        return $id;
    }

    /** Reuse soft-deleted slots because the unique index includes deleted items. */
    private function replaceDetails(int $id, array $items, array $audit, array $created): void
    {
        $details = $this->db->selectQuery()->from('payroll_details')->select('id')->useWriteRole()
            ->where(['payroll_id' => $id])->orderByAsc('id')->execute()->fetchAll('assoc');
        $ids = array_column($details, 'id');
        $slots = [];
        if ($ids) {
            $result = $this->db->selectQuery()->from('payroll_detail_items')->useWriteRole()
                ->select(['id', 'slot_no', 'payroll_detail_id'])->where(['payroll_detail_id IN' => $ids]);
            foreach ($result->execute()->fetchAll('assoc') as $slot) {
                $slots[$slot['payroll_detail_id']][$slot['slot_no']] = $slot['id'];
            }
        }
        foreach (array_chunk($items, PayrollsTable::DETAIL_SLOTS) as $index => $chunk) {
            $detail = ['payroll_detail_name' => 'Chi tiết ' . ($index + 1), 'is_deleted' => 0] + $audit;
            $detailId = $ids[$index] ?? null;
            if ($detailId === null) {
                $detail += ['payroll_id' => $id, 'code' => bin2hex(random_bytes(16))];
                $detailId = $this->db->insert('payroll_details', $detail + $created)->lastInsertId();
            } else {
                $this->db->update('payroll_details', $detail, ['id' => $detailId]);
                unset($ids[$index]);
            }
            $insert = null;
            foreach ($chunk as $offset => $item) {
                $number = $offset + 1;
                $item += ['payroll_detail_id' => $detailId, 'slot_no' => $number, 'is_deleted' => 0] + $audit;
                if (isset($slots[$detailId][$number])) {
                    $this->db->update('payroll_detail_items', $item, ['id' => $slots[$detailId][$number]]);
                    unset($slots[$detailId][$number]);
                } else {
                    $insert ??= $this->db->insertQuery()->into('payroll_detail_items')
                        ->insert(array_keys($item + $created));
                    $insert->values($item + $created);
                }
            }
            $insert?->execute();
        }
        $removed = array_merge(...array_values($slots));
        $deleted = ['is_deleted' => 1] + $audit;
        if ($removed) {
            $this->db->update('payroll_detail_items', $deleted, ['id IN' => $removed, 'is_deleted' => 0]);
        }
        if ($ids) {
            $this->db->update('payroll_details', $deleted, ['id IN' => array_values($ids), 'is_deleted' => 0]);
        }
    }
}
