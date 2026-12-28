<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\Payroll\Provider\EmployeeProvider;
use Cake\Database\Connection;
use Cake\Database\Query\SelectQuery;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;
use InvalidArgumentException;

/** A unit-month is the smallest complete scope for the three analysis projections. */
final class ProductAnalysisService
{
    public const VERSION = 'HRM_V2_07B:';
    private readonly Connection $db;
    private readonly EmployeeProvider $employees;
    private readonly PayrollFormulaEngine $engine;

    /** Read only data within the payroll actor's scope. */
    public function __construct(private readonly LocatorInterface $tables, private readonly int $actor, bool $all)
    {
        $this->db = $tables->get('Employees')->getConnection();
        $this->employees = new EmployeeProvider($tables, $actor, $all);
        $this->engine = new PayrollFormulaEngine();
    }

    /** Only rows with an authorized employee and assignment can be read by ID. */
    private function visible(string $month): SelectQuery
    {
        [$from, $to] = PayrollContextService::period($month);
        $people = $this->employees->people([], $from, $to)->select('e.id', true)->orderBy([], true);
        $outside = $this->db->selectQuery()->from(['x' => 'product_personals'])->select('x.org_structure_id')
            ->where(['x.is_deleted' => 0, 'x.work_date >=' => $from, 'x.work_date <=' => $to . ' 23:59:59',
                'x.org_structure_id IS NOT' => null, 'OR' => [
                    'x.employee_id IS' => null, 'x.employee_id NOT IN' => clone $people,
                ]]);
        $query = $this->db->selectQuery()->from(['p' => 'product_analyses'])->useWriteRole()
            ->leftJoin(['e' => 'employees'], 'e.id = p.employee_id')
            ->where(['p.is_deleted' => 0, 'p.payroll_month >=' => $from, 'p.payroll_month <=' => $to . ' 23:59:59',
                'OR' => [
                    'p.employee_id IN' => $people,
                    ['p.employee_id IS' => null, 'p.org_structure_id NOT IN' => $outside],
                ]]);
        if ($this->employees->units() !== null) {
            $query->where(['p.org_structure_id IN' => $this->employees->units()]);
        }

        return $query;
    }

    /** Read stored projections, keeping the three analysis types distinct. */
    public function page(string $month, int $unit, ?int $employee, mixed $type, int $page): array
    {
        $this->employees->requireUnit($unit);
        $query = $this->visible($month)->where(['p.org_structure_id' => $unit]);
        if ($employee) {
            $query->where(['p.employee_id' => $employee]);
        }
        if ($type !== '') {
            if (!in_array($type, ['Employee', 'EmployeeGroup', 'Department'], true)) {
                throw new ApiProblemException('Loại phân tích không hợp lệ.', 422);
            }
            $query->where(['p.analysis_type' => $type]);
        }
        $total = (int)(clone $query)->select(['total' => $query->func()->count('*')])->execute()->fetchColumn(0);
        $data = $query->select(['p.*', 'employee_code' => 'e.code', 'employee_name' => 'e.employee_name'])
            ->orderByAsc('p.id')->limit(50)->offset(($page - 1) * 50)->execute()->fetchAll('assoc');

        return compact('data', 'total', 'page') + ['page_size' => 50];
    }

    /** Show the latest source separately from the stored result, with a version warning. */
    public function detail(string $month, int $id): array
    {
        $row = $this->visible($month)->select(['p.*'])->where(['p.id' => $id])->execute()->fetch('assoc');
        if (!$row) {
            throw new ApiProblemException('Không tìm thấy kết quả trong phạm vi truy cập.', 404);
        }
        $employee = $row['employee_id'] === null ? null : (int)$row['employee_id'];
        $preview = $this->preview($month, (int)$row['org_structure_id'], $employee);

        return [
            'items' => $preview['items'], 'summaries' => [$row],
            'warnings' => $row['description'] !== self::VERSION . $preview['revision']
                ? ['Nguồn đã thay đổi. Cần phân tích lại.'] : [],
        ];
    }

    /** Recompute the entire unit, even when a single person is displayed. */
    public function preview(string $month, int $unit, ?int $employee = null): array
    {
        $this->employees->requireUnit($unit);
        [$from, $to] = PayrollContextService::period($month);
        $query = $this->db->selectQuery()->from(['p' => 'product_personals'])->useWriteRole()
            ->leftJoin(['prod' => 'products'], 'prod.id = p.product_id AND prod.is_deleted = 0')
            ->leftJoin(['cur' => 'currencies'], 'cur.id = prod.currency_id AND cur.is_deleted = 0')
            ->select(['p.id', 'p.employee_id', 'p.work_history_id', 'p.work_date', 'p.product_id', 'p.operation_id',
                'p.revision_no', 'p.quantity', 'currency_id' => 'cur.id', 'product_code' => 'prod.code'])
            ->where(['p.org_structure_id' => $unit, 'p.is_deleted' => 0, 'p.work_date >=' => $from,
                'p.work_date <=' => $to . ' 23:59:59'])->orderByAsc('p.id');
        $query->select(['quantity' => $query->expr('CAST(p.quantity AS CHAR)')]);
        $source = $query->execute()->fetchAll('assoc');
        if (!$source) {
            throw new ApiProblemException('Chưa có sản lượng của đơn vị trong kỳ.', 422);
        }
        $ids = array_values(array_unique(array_column($source, 'employee_id')));
        $people = $this->employees->people(['employee_ids' => $ids], $from, $to)->execute()->fetchAll('assoc');
        if (count($people) !== count($ids) || ($employee && !in_array($employee, array_map('intval', $ids), true))) {
            throw new ApiProblemException('Không đủ phạm vi để phân tích toàn đơn vị.', 403);
        }
        $people = array_column($people, null, 'id');
        $histories = $this->employees->assignments($ids, $from, $to);
        $productIds = array_unique(array_column($source, 'product_id'));
        $prices = $this->db->selectQuery()->from('product_bonus_rates')->select('*')->useWriteRole()
            ->where(['org_structure_id' => $unit, 'product_id IN' => $productIds, 'is_deleted' => 0,
                'date_effective <=' => $to . ' 23:59:59'])->orderByDesc('date_effective')->orderByAsc('id');
        $procedures = $this->db->selectQuery()->from('procedures')->select('*')->useWriteRole()
            ->where(['product_id IN' => $productIds, 'is_deleted' => 0, 'date_effective <=' => $to . ' 23:59:59'])
            ->orderByDesc('date_effective')->orderByAsc('id');
        $targets = $this->db->selectQuery()->from('efficiencies')->select('*')->useWriteRole()
            ->where(['efficiency_year' => (int)substr($from, 0, 4), 'is_deleted' => 0, 'date_from <=' => $to,
                'date_to >=' => $from])->orderByAsc('id')->execute()->fetchAll('assoc');
        $prices->select(['total_unit_price' => $prices->expr('CAST(total_unit_price AS CHAR)')]);
        $rates = $settings = $totals = [];
        foreach ($prices->execute()->fetchAll('assoc') as $price) {
            $rates[$price['product_id']][$price['revision_no']][] = $price;
        }
        foreach ($procedures->execute()->fetchAll('assoc') as $procedure) {
            $settings[$procedure['product_id']][] = $procedure;
        }
        foreach ($source as $item) {
            $id = $item['employee_id'];
            $product = $item['product_id'];
            if ($item['quantity'] === null || !preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', $item['quantity'])) {
                throw new ApiProblemException('Sản lượng giao dịch không hợp lệ.', 422);
            }
            $totals[$id][$product] = bcadd($totals[$id][$product] ?? '0', $item['quantity'], 6);
        }
        $hours = $this->hours($ids, $from, $to);
        $items = $groups = $summaries = [];
        $currency = array_unique(array_column($source, 'currency_id'));
        if (count($currency) !== 1 || !$currency[0]) {
            throw new ApiProblemException('Thiếu tiền tệ hoặc có nhiều loại tiền trong đơn vị.', 422);
        }
        try {
            foreach ($source as $item) {
                $id = $item['employee_id'];
                $product = $item['product_id'];
                $day = substr($item['work_date'], 0, 10);
                $matches = array_filter($histories[$id] ?? [], static fn($h) => $h['from'] <= $day && $day <= $h['to']);
                $history = reset($matches);
                if (count($matches) !== 1 || $history['id'] != $item['work_history_id'] || !$item['product_code']
                    || ($people[$id]['date_employment'] && substr($people[$id]['date_employment'], 0, 10) > $day)
                    || ($people[$id]['date_quit'] && substr($people[$id]['date_quit'], 0, 10) < $day)
                    || $item['operation_id'] !== null || $item['revision_no'] === null || $item['quantity'] === null) {
                    throw new InvalidArgumentException("Giao dịch #{$item['id']} sai lịch sử, sản phẩm hoặc công đoạn.");
                }
                $this->employees->requireUnit((int)$history['org_structure_id']);
                $rate = $this->effective($rates[$product][$item['revision_no']] ?? [], $day);
                $procedure = $this->effective($settings[$product] ?? [], $day, true);
                $result = $this->line($item, $rate, $procedure, $totals[$id][$product]);
                $items[] = $result;
                $groups[$id][$history['id']][] = $result;
            }
            foreach ($groups as $id => $assignments) {
                $all = [];
                foreach ($assignments as $history => $lines) {
                    $summaries[] = $this->summary('Employee', $id, $history, $lines, $hours[$id] ?? [], $from);
                    $all = [...$all, ...$lines];
                }
                $row = $this->summary('EmployeeGroup', $id, null, $all, $hours[$id] ?? [], $from);
                $row['efficiency_request'] = $this->target($people[$id], $targets, $from, $to);
                $summaries[] = $row;
            }
            $summaries[] = $this->summary('Department', null, null, $items, [], $from);
        } catch (InvalidArgumentException $error) {
            throw new ApiProblemException($error->getMessage(), 422);
        }
        $revision = hash('sha256', json_encode([$unit, $from, $items, $summaries, $hours], JSON_THROW_ON_ERROR));
        $saved = $this->db->selectQuery()->from('product_analyses')->select(['id', 'description', 'employee_id'])
            ->where(['org_structure_id' => $unit, 'payroll_month >=' => $from,
                'payroll_month <=' => $to . ' 23:59:59', 'is_deleted' => 0])->orderByAsc('id')
            ->useWriteRole()->execute()->fetchAll('assoc');
        $token = hash('sha256', json_encode([$this->actor, $revision, $saved], JSON_THROW_ON_ERROR));
        $warnings = [];
        $used = $this->db->selectQuery()->from('payrolls')->useWriteRole()->select('id')->where([
            'employee_id IN' => $ids, 'is_deleted' => 0,
            'payroll_month >=' => $from, 'payroll_month <=' => $to . ' 23:59:59',
        ])->limit(1)->execute()->fetch('assoc');
        if ($used) {
            $warnings[] = 'Kỳ này đã có bảng lương. Cần đối soát bản nháp đã dùng kết quả sản lượng.';
        }
        foreach ($summaries as &$row) {
            $id = $row['employee_id'];
            $row['employee_code'] = $people[$id]['code'] ?? null;
            $row['employee_name'] = $people[$id]['name'] ?? null;
            if ($row['analysis_type'] === 'EmployeeGroup' && $row['efficiency'] === null) {
                $warnings[] = $row['employee_code'] . ' thiếu giờ hợp lệ hoặc có nhiều sản phẩm khác đơn vị đo.';
            }
        }
        unset($row);
        if ($employee) {
            $items = array_values(array_filter($items, static fn($row) => $row['employee_id'] == $employee));
            $summaries = array_values(array_filter($summaries, static fn($row) =>
                $row['employee_id'] == $employee || $row['analysis_type'] === 'Department'));
        }

        return compact('items', 'summaries', 'revision', 'token', 'warnings') + ['currency_id' => $currency[0]];
    }

    /** Pick a single effective revision. Do not use a future price or an unverified operation. */
    private function effective(array $rows, string $day, bool $optional = false): ?array
    {
        $selected = null;
        foreach ($rows as $row) {
            $date = substr((string)$row['date_effective'], 0, 10);
            if ($date === '' || $date > $day) {
                continue;
            }
            if ($selected && substr($selected['date_effective'], 0, 10) !== $date) {
                break;
            }
            if ($selected || ($optional && $row['operation_id'] !== null)) {
                throw new InvalidArgumentException('Trùng cấu hình hiệu lực hoặc thiếu danh mục công đoạn.');
            }
            $selected = $row;
        }
        if (!$optional && !$selected) {
            throw new InvalidArgumentException('Thiếu đơn giá đúng phiên bản tại ngày làm việc.');
        }

        return $selected;
    }

    /** Evaluate price and amount using the same typed parser as monthly payroll. */
    private function line(array $item, array $rate, ?array $procedure, string $total): array
    {
        $price = PayrollDecimal::input($rate['total_unit_price']);
        $quantity = PayrollDecimal::input((string)$item['quantity']);
        if ($procedure && $procedure['unit_price_currency_id'] !== null
            && $procedure['unit_price_currency_id'] != $item['currency_id']) {
            throw new InvalidArgumentException('Tiền tệ của quy trình khác sản phẩm.');
        }
        $inputs = ['Quality' => $quantity, 'TotalQuality' => $total, 'ProductPrice' => $price];
        foreach (['formula_price', 'formula_amount1'] as $field) {
            $expression = trim((string)($procedure[$field] ?? ''));
            if ($expression === '') {
                $expression = $field === 'formula_price' ? 'ProductPrice' : 'Quality * ProductPrice';
            }
            $plan = $this->engine->compile($expression, array_fill_keys(array_keys($inputs), 'Number'));
            if ($plan['type'] !== 'Number') {
                throw new InvalidArgumentException('Công thức sản lượng phải trả về số.');
            }
            $result = $this->engine->evaluate($plan, $inputs);
            if (bccomp($result, '0', 4) < 0 || bccomp($quantity, '0', 6) < 0) {
                throw new InvalidArgumentException('Sản lượng hoặc tiền sản phẩm âm.');
            }
            $inputs['ProductPrice'] = $result;
        }
        if (strlen(explode('.', $result)[0]) > 14) {
            throw new InvalidArgumentException('Giá trị vượt DECIMAL(20,6).');
        }

        return $item + [
            'amount1' => $result, 'amount2' => $quantity, 'bonus_plan' => $rate['bonus_plan'],
            'rate_id' => $rate['id'], 'procedure_id' => $procedure['id'] ?? null, 'price' => $price,
            'formula_price' => $procedure['formula_price'] ?? null, 'formula_amount1' => $procedure['formula_amount1'] ?? null,
        ];
    }

    /** Load the saved attendance detail once. No hours are derived from paid days. */
    private function hours(array $ids, string $from, string $to): array
    {
        $query = $this->db->selectQuery()->from(['a' => 'attendances'])->useWriteRole()
            ->leftJoin(['i' => 'attendance_items'], 'i.attendance_id = a.id AND i.is_deleted = 0')
            ->select(['a.employee_id', 'a.work_history_id', 'header' => 'a.id', 'i.attendance_date', 'i.work_paid_hours',
                'i.paid_leave_hours', 'i.un_paid_leave_hours'])->where([
                'a.employee_id IN' => $ids, 'a.is_deleted' => 0, 'a.attendance_month >=' => $from,
                'a.attendance_month <=' => $to . ' 23:59:59',
            ])->orderByAsc('a.id')->orderByAsc('i.id');
        foreach (['work_paid_hours', 'paid_leave_hours', 'un_paid_leave_hours'] as $field) {
            $query->select([$field => $query->expr("CAST(i.$field AS CHAR)")]);
        }
        $rows = [];
        foreach ($query->execute()->fetchAll('assoc') as $row) {
            $rows[$row['employee_id']][] = $row;
        }

        return $rows;
    }

    /** Week one starts on day one, ends on Sunday and includes a possible sixth partial week. */
    private function summary(string $kind, ?int $employee, ?int $history, array $items, array $hours, string $from): array
    {
        $row = ['analysis_type' => $kind, 'employee_id' => $employee, 'work_history_id' => $history,
            'amount1' => '0', 'amount2' => '0', 'paid_work_hours' => null, 'efficiency' => null,
            'efficiency_request' => null, 'total_leave_hours' => null];
        $first = (int)(new DateTimeImmutable($from))->format('N');
        $quantities = $weeks = [];
        foreach ($items as $item) {
            $week = intdiv((int)substr($item['work_date'], 8, 2) + $first - 2, 7) + 1;
            $quantities[$week] = bcadd($quantities[$week] ?? '0', $item['amount2'], 6);
            foreach (['amount1', 'amount2'] as $field) {
                $row[$field] = bcadd($row[$field], $item[$field], 6);
                if (strlen(explode('.', $row[$field])[0]) > 14) {
                    throw new InvalidArgumentException('Tổng sản lượng hoặc tiền vượt DECIMAL(20,6).');
                }
            }
        }
        if (!$employee || !$hours || count(array_unique(array_column($hours, 'header'))) !== 1) {
            return $row;
        }
        $total = $leave = '0';
        $dates = [];
        foreach ($hours as $day) {
            $date = substr((string)$day['attendance_date'], 0, 10);
            if (!isset($day['work_paid_hours']) || substr($date, 0, 7) !== substr($from, 0, 7)
                || isset($dates[$date]) || ($history !== null && $day['work_history_id'] != $history)) {
                return $row;
            }
            $dates[$date] = true;
            $week = intdiv((int)substr($date, 8, 2) + $first - 2, 7) + 1;
            $weeks[$week] = bcadd($weeks[$week] ?? '0', (string)$day['work_paid_hours'], 6);
            $total = bcadd($total, (string)$day['work_paid_hours'], 6);
            if (isset($day['paid_leave_hours'], $day['un_paid_leave_hours'], $leave)) {
                $leave = bcadd($leave, bcadd((string)$day['paid_leave_hours'], (string)$day['un_paid_leave_hours'], 6), 6);
            } else {
                $leave = null;
            }
        }
        $row['paid_work_hours'] = $total;
        $row['total_leave_hours'] = $leave;
        if (bccomp($total, '0', 6) > 0 && count(array_unique(array_column($items, 'product_id'))) === 1) {
            $row['efficiency'] = bcdiv($row['amount2'], $total, 6);
            foreach ($weeks as $week => $value) {
                if (bccomp($value, '0', 6) > 0) {
                    $row['efficiency_week' . $week] = bcdiv($quantities[$week] ?? '0', $value, 6);
                }
            }
        }

        return $row;
    }

    /** Match the exact seniority band and the starting month, not the payroll month. */
    private function target(array $person, array $targets, string $from, string $to): ?string
    {
        if (!$person['date_employment']) {
            return null;
        }
        $start = new DateTimeImmutable($person['date_employment']);
        $period = new DateTimeImmutable($from);
        $months = ((int)$period->format('Y') - (int)$start->format('Y')) * 12
            + (int)$period->format('n') - (int)$start->format('n') + 1;
        $matches = array_values(array_filter($targets, static fn($row) => $row['seniority_month'] == $months));
        if (count($matches) > 1) {
            throw new InvalidArgumentException('Cấu hình hiệu suất thay đổi hoặc trùng trong kỳ.');
        }
        $row = $matches[0] ?? null;
        if (!$row || substr($row['date_from'], 0, 10) > $from || substr($row['date_to'], 0, 10) < $to) {
            return null;
        }
        $level = $row['month' . $start->format('n')];

        return $level === null ? null : (string)$level;
    }

    /** Replace only this unit's own projections under the shared catalog write lock. */
    public function save(string $month, int $unit, string $token): array
    {
        return $this->tables->get('ProductAnalyses')->calculate(function () use ($month, $unit, $token) {
            $result = $this->preview($month, $unit);
            if (!hash_equals($result['token'], $token)) {
                throw new ApiProblemException('Nguồn đã thay đổi. Vui lòng xem trước lại.', 409);
            }
            [$from, $to] = PayrollContextService::period($month);
            $now = date('Y-m-d H:i:s');
            $audit = ['modified' => $now, 'modified_by' => $this->actor];
            $query = $this->db->selectQuery()->from('product_analyses')->select('*')->useWriteRole()
                ->where(['org_structure_id' => $unit, 'payroll_month >=' => $from,
                    'payroll_month <=' => $to . ' 23:59:59', 'is_deleted' => 0]);
            $saved = [];
            foreach ($query->execute()->fetchAll('assoc') as $row) {
                if (!str_starts_with((string)$row['description'], self::VERSION) || isset($saved[$row['code']])) {
                    throw new ApiProblemException('Kết quả cũ cần đối soát trước khi tính lại.', 409);
                }
                $saved[$row['code']] = $row['id'];
            }
            foreach ($result['items'] as $item) {
                $this->db->update('product_personals', array_intersect_key($item, array_flip([
                    'amount1', 'amount2', 'bonus_plan',
                ])) + $audit, ['id' => $item['id'], 'is_deleted' => 0]);
            }
            foreach ($result['summaries'] as $row) {
                unset($row['employee_code'], $row['employee_name']);
                $key = [$unit, $from, $row['analysis_type'], $row['employee_id'], $row['work_history_id']];
                $code = substr(hash('sha256', implode('|', $key)), 0, 32);
                $data = $row + $audit + ['code' => $code, 'payroll_month' => $from, 'org_structure_id' => $unit,
                    'description' => self::VERSION . $result['revision'], 'is_deleted' => 0];
                foreach (range(1, 6) as $week) {
                    $data['efficiency_week' . $week] ??= null;
                }
                if (isset($saved[$code])) {
                    $this->db->update('product_analyses', $data, ['id' => $saved[$code]]);
                    unset($saved[$code]);
                } else {
                    $this->db->insert('product_analyses', $data + ['created' => $now, 'created_by' => $this->actor]);
                }
            }
            if ($saved) {
                $this->db->update('product_analyses', ['is_deleted' => 1] + $audit, ['id IN' => array_values($saved)]);
            }

            return ['count' => count($result['summaries']), 'warnings' => $result['warnings']];
        });
    }
}
