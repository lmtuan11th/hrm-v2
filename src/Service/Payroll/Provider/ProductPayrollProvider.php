<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

use App\Exception\ApiProblemException;
use App\Service\Payroll\PayrollBonusService;
use App\Service\Payroll\PayrollDecimal;
use App\Service\Payroll\ProductAnalysisService;
use App\Service\Payroll\ProductGroupService;
use Cake\Database\Connection;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

/** Read approved inputs once per authorized batch. Recheck each complete unit or fund only once. */
final class ProductPayrollProvider
{
    private readonly Connection $db;
    private array $units = [];
    private array $groups = [];
    private array $bonuses = [];
    private array $cache = [];

    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actor,
        private readonly bool $all,
        private readonly array $ids,
        private readonly string $from,
        private readonly string $to,
    ) {
        $this->db = $tables->get('Employees')->getConnection();
    }

    /** A group without product formulas never needs any product tables. */
    public function populate(array &$context, array $required, ?string $kpi): void
    {
        $names = [];
        foreach ($required as $input) {
            if ($input['group'] === 'Năng suất' && $input['availability'] === 'source') {
                $names[$input['name']] = true;
            }
        }
        if (!$names) {
            return;
        }
        $context['product_sources'] = [];
        $days = $periods = [];
        $individual = $groupPay = false;
        foreach (array_keys($names) as $name) {
            if ($name === 'ProductBonus') {
                try {
                    $this->bonuses($context);
                } catch (InvalidArgumentException $error) {
                    $context['conflicts'][$name] = $error->getMessage();
                }
            } elseif ($name === 'KPIMonthFinalResult' || str_starts_with($name, 'ProductGroup')
                || str_starts_with($name, 'TotalAmoutSalaryTransfer_')) {
                if ($name === 'KPIMonthFinalResult' && $kpi !== null) {
                    $context['variables'][$name] = $kpi;
                    $context['product_sources']['kpi'] = $kpi;
                    continue;
                }
                $this->groups($context, $name, $periods);
                $groupPay = $groupPay || $name !== 'KPIMonthFinalResult';
            } else {
                $this->individual($context, $name, $days);
                $individual = $individual || in_array($name, ['ProductSalary', 'ProductQuantity'], true)
                    || str_starts_with($name, 'CountProduct_');
            }
        }
        if ($individual && $groupPay) {
            foreach ($periods as [$start, $end]) {
                foreach ($days as $day) {
                    if ($day >= $start && $day <= $end) {
                        $context['errors'][] = 'Lương cá nhân và quỹ nhóm cùng thời gian. Cần xác nhận nguồn độc lập.';
                        break 2;
                    }
                }
            }
        }
        foreach (['ProductGroupSalary' => 'ProductGroupType_', 'ProductGroupSalary2' => 'ProductGroup2Type_'] as $total => $prefix) {
            if (isset($names[$total]) && array_filter(array_keys($names), static fn($n) => str_starts_with($n, $prefix))) {
                $context['errors'][] = "Trùng tổng $total và chi tiết theo mã.";
            }
        }
        $currencies = array_unique(array_intersect_key($context['currency_ids'], $names));
        if (count($currencies) > 1) {
            $context['errors'][] = 'Các khoản sản phẩm và thưởng khác tiền tệ.';
        }
    }

    /** Include both raw lines and stored summaries so a deletion cannot leave a payable orphan. */
    private function loadUnits(): void
    {
        if (isset($this->cache['units'])) {
            return;
        }
        $this->cache['units'] = true;
        foreach (['product_personals' => 'work_date', 'product_analyses' => 'payroll_month'] as $table => $date) {
            $query = $this->db->selectQuery()->from($table)->useWriteRole()->select('*')->where([
                'employee_id IN' => $this->ids, 'is_deleted' => 0, "$date >=" => $this->from,
                "$date <=" => $this->to . ' 23:59:59',
            ])->orderByAsc('id');
            $fields = $table === 'product_analyses'
                ? ['amount1', 'amount2', 'efficiency', 'efficiency_request'] : ['amount1', 'amount2'];
            foreach ($fields as $field) {
                $query->select([$field => $query->expr("CAST($field AS CHAR)")]);
            }
            foreach ($query->execute()->fetchAll('assoc') as $row) {
                $this->units[$row['employee_id']][$row['org_structure_id']][$table][] = $row;
            }
        }
    }

    /** Verify saved amounts and revision against the full unit, then use only this employee's records. */
    private function individual(array &$context, string $name, array &$days): void
    {
        $this->loadUnits();
        $id = $context['employee_id'];
        $units = $this->units[$id] ?? [];
        if (count($units) > 1 && str_starts_with($name, 'Efficiency')) {
            $context['conflicts'][$name] = 'Hiệu suất thuộc nhiều đơn vị.';
            return;
        }
        foreach ($units as $unit => $saved) {
            $key = "unit:$unit";
            if (isset($this->cache[$key]['error'])) {
                $context['conflicts'][$name] = $this->cache[$key]['error'];
                continue;
            }
            try {
                if (!isset($this->cache[$key])) {
                    $service = new ProductAnalysisService($this->tables, $this->actor, $this->all);
                    $result = $service->preview($this->from, (int)$unit);
                    $this->cache[$key] = [
                        'revision' => $result['revision'], 'currency' => $result['currency_id'],
                        'items' => array_column($result['items'], null, 'id'),
                        'summaries' => array_filter($result['summaries'], static fn($r) => $r['employee_id'] !== null),
                    ];
                }
                $source = $this->cache[$key];
                $lines = $saved['product_personals'] ?? [];
                $rows = $saved['product_analyses'] ?? [];
                $expected = array_filter($source['summaries'], static fn($r) => $r['employee_id'] == $id);
                if (!$rows && $lines) {
                    throw new InvalidArgumentException('Có sản lượng nhưng chưa lưu phân tích.');
                }
                if (!$lines || count($rows) !== count($expected) || count($expected) !== 2) {
                    throw new InvalidArgumentException('Thiếu hoặc trùng phân tích sản lượng đã lưu.');
                }
                foreach ($lines as $line) {
                    $current = $source['items'][$line['id']] ?? [];
                    if ($line['work_history_id'] != $context['work_history_id'] || !$current) {
                        throw new InvalidArgumentException('Sản lượng khác lịch sử công tác.');
                    }
                    $this->matchValues($line, $current, ['amount1', 'amount2']);
                    $days[] = substr($line['work_date'], 0, 10);
                    if ($name === 'CountProduct_' . $current['product_code']) {
                        $this->add($context, $name, $line['amount2']);
                    }
                }
                $expected = array_column($expected, null, 'analysis_type');
                foreach ($rows as $row) {
                    $kind = $row['analysis_type'];
                    $current = $expected[$kind] ?? null;
                    if (!$current || $row['description'] !== ProductAnalysisService::VERSION . $source['revision']
                        || $row['work_history_id'] != $current['work_history_id']) {
                        throw new InvalidArgumentException('Nguồn đã thay đổi. Cần phân tích và lưu lại.');
                    }
                    unset($expected[$kind]);
                    $this->matchValues($row, $current, ['amount1', 'amount2', 'efficiency', 'efficiency_request']);
                    $field = match ([$kind, $name]) {
                        ['Employee', 'ProductSalary'] => 'amount1',
                        ['Employee', 'ProductQuantity'] => 'amount2',
                        ['EmployeeGroup', 'Efficiency'] => 'efficiency',
                        ['EmployeeGroup', 'EfficiencyRequest'] => 'efficiency_request',
                        default => null,
                    };
                    if ($field && $row[$field] !== null) {
                        $this->add($context, $name, $row[$field], $field === 'amount1' ? $source['currency'] : null);
                    }
                }
                $context['product_sources'][$key] = [
                    'revision' => $source['revision'], 'analysis_ids' => array_column($rows, 'id'),
                    'line_ids' => array_column($lines, 'id'),
                ];
            } catch (ApiProblemException | InvalidArgumentException $error) {
                $context['conflicts'][$name] = $error->getCode() === 403
                    ? 'Nguồn ngoài phạm vi truy cập.' : $error->getMessage();
                $this->cache[$key] ??= ['error' => $context['conflicts'][$name]];
            }
        }
    }

    /** Never infer a saved zero from a missing value. */
    private function matchValues(array $stored, array $current, array $fields): void
    {
        foreach ($fields as $field) {
            if (($stored[$field] === null) !== ($current[$field] === null)
                || ($stored[$field] !== null && bccomp($stored[$field], $current[$field], 6) !== 0)) {
                throw new InvalidArgumentException('Phân tích đã lưu không khớp nguồn. Cần tính lại.');
            }
        }
    }

    /** Resolve the receiving month before aggregation. A transferred fund is counted once, under its transfer code. */
    private function groups(array &$context, string $name, array &$periods): void
    {
        if (!isset($this->cache['groups'])) {
            $this->cache['groups'] = true;
            $rows = $this->db->selectQuery()->from(['d' => 'product_group_details'])->useWriteRole()
                ->innerJoin(['g' => 'product_groups'], 'g.id = d.product_group_id AND g.is_deleted = 0')
                ->leftJoin(['t' => 'product_group_types'], 't.id = g.product_group_type_id AND t.is_deleted = 0')
                ->select(['d.employee_id', 'g.id', 'g.month_transfer', 'g.month_year', 't.code'])
                ->where(['d.employee_id IN' => $this->ids, 'd.is_deleted' => 0, 'OR' => [
                    ['g.month_transfer IS' => null, 'g.month_year >=' => $this->from,
                        'g.month_year <=' => $this->to . ' 23:59:59'],
                    ['g.month_transfer >=' => $this->from, 'g.month_transfer <=' => $this->to . ' 23:59:59'],
                ]])->orderByAsc('g.id')->execute()->fetchAll('assoc');
            foreach ($rows as $row) {
                $this->groups[$row['employee_id']][] = $row;
            }
        }
        $id = $context['employee_id'];
        foreach ($this->groups[$id] ?? [] as $row) {
            $transfer = $row['month_transfer'] !== null;
            $code = $row['code'];
            $field = match (true) {
                $transfer && $name === "TotalAmoutSalaryTransfer_$code" => 'transfer',
                !$transfer && in_array($name, ['ProductGroupSalary', "ProductGroupType_$code"], true) => 'amount_salary',
                !$transfer && in_array($name, ['ProductGroupSalary2', "ProductGroup2Type_$code"], true) => 'amount_salary2',
                !$transfer && $name === 'KPIMonthFinalResult' => 'kpi',
                default => null,
            };
            if (!$field) {
                continue;
            }
            $key = 'group:' . $row['id'];
            if (isset($this->cache[$key]['error'])) {
                $context['conflicts'][$name] = $this->cache[$key]['error'];
                continue;
            }
            try {
                if (!isset($this->cache[$key])) {
                    $service = new ProductGroupService($this->tables, $this->actor, $this->all);
                    $result = $service->preview((int)$row['id'], verifySaved: true);
                    $result['members'] = array_column($result['members'], null, 'employee_id');
                    $this->cache[$key] = $result;
                }
                $result = $this->cache[$key];
                $member = $result['members'][$id];
                $group = $result['group'];
                if ($member['history_id'] != $context['work_history_id'] || ($transfer && $row['month_year'] >= $this->from)) {
                    throw new InvalidArgumentException('Quỹ khác lịch sử hoặc kỳ chuyển không hợp lệ.');
                }
                $value = $field === 'transfer'
                    ? bcadd($member['amount_salary'], $member['amount_salary2'] ?? '0', 4) : $member[$field];
                if ($value === null) {
                    continue;
                }
                if ($field === 'kpi' && isset($context['variables'][$name])) {
                    throw new InvalidArgumentException('Nhiều điểm KPI trong kỳ.');
                }
                $this->add($context, $name, $value, $field === 'kpi' ? null : $group['currency_id']);
                $context['product_sources'][$key] = [
                    'revision' => $result['revision'], 'member_id' => $member['id'],
                ];
                // Display metadata must not invalidate existing Phase 07 receipts or Phase 08 approvals.
                $context['report_groups'][$key] = [
                    'origin' => $group['month_year'], 'transfer' => $group['month_transfer'],
                    'rate' => $member['rate'], 'weight' => $member['conversed_work_hours'], 'kpi' => $member['kpi'],
                ];
                if ($field !== 'kpi') {
                    $periods[] = [substr($group['date_from'], 0, 10), substr($group['date_to'], 0, 10)];
                }
            } catch (ApiProblemException | InvalidArgumentException $error) {
                $context['conflicts'][$name] = $error->getCode() === 403
                    ? 'Nguồn ngoài phạm vi truy cập.' : $error->getMessage();
                $this->cache[$key] ??= ['error' => $context['conflicts'][$name]];
            }
        }
    }

    /** A separate bonus never becomes monthly income. Verify the origin before accepting saved monthly amounts. */
    private function bonuses(array &$context): void
    {
        if (!isset($this->cache['bonuses'])) {
            $this->cache['bonuses'] = true;
            $service = new PayrollBonusService($this->tables, $this->actor, $this->all);
            $this->bonuses = $service->receipts($this->ids, $this->from);
        }
        foreach ($this->bonuses[$context['employee_id']] ?? [] as $receipt) {
            if (isset($receipt['error']) || $receipt['work_history_id'] != $context['work_history_id']) {
                $context['conflicts']['ProductBonus'] = $receipt['error'] ?? 'Thưởng khác lịch sử công tác.';
                return;
            }
            $this->add($context, 'ProductBonus', $receipt['value1'], $receipt['currency_id']);
            $context['product_sources']['bonus:' . $receipt['id']] = [
                'revision' => $receipt['description'], 'origin' => $receipt['origin'], 'code' => $receipt['element1'],
            ];
        }
    }

    /** Retain a real zero and reject any implicit conversion between currencies. */
    private function add(array &$context, string $name, string $value, ?int $currency = null): void
    {
        if ($currency !== null) {
            if (($context['currency_ids'][$name] ?? $currency) != $currency) {
                throw new InvalidArgumentException('Nguồn sản phẩm khác tiền tệ.');
            }
            $context['currency_ids'][$name] = $currency;
        }
        $current = $context['variables'][$name] ?? '0';
        $context['variables'][$name] = PayrollDecimal::normalize(bcadd($current, $value, 6));
    }
}
