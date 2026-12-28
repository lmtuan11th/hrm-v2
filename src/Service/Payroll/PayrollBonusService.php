<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\DutyFields;
use App\Service\Payroll\Provider\EmployeeProvider;
use Cake\Database\Connection;
use Cake\ORM\Locator\LocatorInterface;
use InvalidArgumentException;

/** One calculated award per employee and origin month. The receiving month is explicit. */
final class PayrollBonusService
{
    private const VERSION = 'HRM_V2_07D:';
    private const MODES = ['Monthly' => 'Trong lương tháng', 'Separate' => 'Tính riêng', 'Transfer' => 'Chuyển kỳ'];
    private readonly Connection $db;
    private readonly EmployeeProvider $employees;
    private ?array $currencies = null;

    public function __construct(
        private readonly LocatorInterface $tables,
        private readonly int $actor,
        private readonly bool $all,
    ) {
        $this->db = $tables->get('Employees')->getConnection();
        $this->employees = new EmployeeProvider($tables, $actor, $all);
    }

    /** The list is filtered by origin. A transfer still belongs to its original assignment. */
    public function page(string $month, ?int $unit, ?int $employee, int $page, ?int $detail = null): array
    {
        [$from, $to] = PayrollContextService::period($month);
        $filters = ['org_structure_id' => $unit, 'employee_ids' => $employee ? [$employee] : []];
        $people = $this->employees->people($filters, $from, $to)->select('e.id', true)->orderBy([], true);
        $histories = $this->employees->visibleHistories($from, $to, $unit ?? 0);
        $query = $this->db->selectQuery()->from(['b' => 'payroll_bonuses'])->useWriteRole()
            ->innerJoin(['e' => 'employees'], 'e.id = b.employee_id')
            ->innerJoin(['w' => 'work_histories'], 'w.id = b.work_history_id AND w.employee_id = b.employee_id')
            ->where(['b.is_deleted' => 0, 'b.employee_id IN' => $people, 'b.work_history_id IN' => $histories,
                'b.year' => (int)substr($from, 0, 4), 'b.month' => (int)substr($from, 5, 2)]);
        if ($detail !== null) {
            $query->where(['b.id' => $detail]);
        }
        $total = (clone $query)->select(['total' => $query->func()->count('*')])->execute()->fetch('assoc')['total'];
        $size = PayrollContextService::BATCH;
        $rows = $query->select(['b.*', 'employee_code' => 'e.code', 'employee_name' => 'e.employee_name'])
            ->orderByAsc('e.code')->orderByAsc('b.id')->limit($size)->offset(($page - 1) * $size)
            ->execute()->fetchAll('assoc');
        $data = [];
        foreach ($rows as $row) {
            $data[] = $this->summary($row);
        }
        if ($detail !== null) {
            if (!$rows) {
                throw new ApiProblemException('Không tìm thấy bảng thưởng trong phạm vi kỳ.', 404);
            }
            $items = [];
            $warnings = [];
            if (!str_starts_with((string)$rows[0]['description'], self::VERSION)) {
                $warnings[] = 'Bản ghi cũ cần đối soát trước khi dùng để tính lương.';
            }
            foreach (range(1, 30) as $slot) {
                if ($rows[0]["element$slot"] !== null) {
                    $items[] = ['code' => $rows[0]["element$slot"], 'result' => $rows[0]["value$slot"]];
                }
            }

            return ['summaries' => $data, 'items' => $items, 'warnings' => $warnings];
        }

        return ['data' => $data, 'total' => (int)$total, 'page' => $page, 'page_size' => $size];
    }

    /** Only show stored labels and calculated amounts. Legacy layouts have no confirmed total. */
    private function summary(array $row): array
    {
        $owned = str_starts_with((string)$row['description'], self::VERSION);

        return [
            'id' => $row['id'] ?? null, 'employee_code' => $row['employee_code'], 'employee_name' => $row['employee_name'],
            'payroll_month' => substr($row['payroll_month'], 0, 7), 'payroll_bonus_name' => $row['payroll_bonus_name'],
            'status' => $owned ? (self::MODES[$row['status']] ?? 'Cần đối soát') : 'Cần đối soát',
            'amount1' => $owned ? $row['value1'] : null, 'currency_id' => $owned ? $row['value2'] : null,
        ];
    }

    /** Rebuild the formula set only for an authorized employee and the selected origin. */
    public function preview(int $employee, array $input): array
    {
        $month = $input['payroll_month'] ?? null;
        $mode = $input['mode'] ?? null;
        $currency = $input['currency_id'] ?? null;
        $kpi = ($input['kpi'] ?? '') === '' ? null : $input['kpi'];
        if (!is_string($month) || !is_string($mode) || !isset(self::MODES[$mode])
            || !is_scalar($currency) || !preg_match('/\A[1-9]\d{0,9}\z/', (string)$currency)
            || ($kpi !== null && (!is_string($kpi) || !preg_match('/\A\d{1,14}(?:\.\d{1,6})?\z/', $kpi)))) {
            throw new ApiProblemException('Chọn kỳ, hình thức, tiền tệ và kiểm tra điểm KPI.', 422);
        }
        [$origin] = PayrollContextService::period($month);
        $target = $origin;
        if ($mode === 'Transfer') {
            if (!is_string($input['transfer_month'] ?? null)) {
                throw new ApiProblemException('Cần chọn tháng nhận thưởng.', 422);
            }
            [$target] = PayrollContextService::period($input['transfer_month']);
            if ($target <= $origin) {
                throw new ApiProblemException('Tháng nhận thưởng phải sau kỳ gốc.', 422);
            }
        }
        $service = $this->contextService([$employee => $kpi]);
        $context = $service->detail($origin, $employee);
        if (!empty($input['org_structure_id']) && $context['org_structure_id'] != $input['org_structure_id']) {
            throw new ApiProblemException('Nhân viên không thuộc đơn vị đã chọn.', 403);
        }
        if ($target !== $origin) {
            [$from, $to] = PayrollContextService::period($target);
            $visible = $this->employees->people(['employee_ids' => [$employee]], $from, $to)->execute()->fetch('assoc');
            $histories = $this->employees->assignments([$employee], $from, $to)[$employee] ?? [];
            if (!$visible || count($histories) !== 1 || $histories[0]['id'] != $context['work_history_id']) {
                throw new ApiProblemException('Kỳ nhận ngoài phạm vi hoặc khác lịch sử công tác.', 422);
            }
        }
        $saved = $this->db->selectQuery()->from('payroll_bonuses')->useWriteRole()->select('*')->where([
            'employee_id' => $employee, 'is_deleted' => 0, 'year' => (int)substr($origin, 0, 4),
            'month' => (int)substr($origin, 5, 2),
        ])->execute()->fetchAll('assoc');
        $previous = $saved[0] ?? null;
        if (count($saved) > 1 || ($previous && (!str_starts_with((string)$previous['description'], self::VERSION)
            || $previous['status'] !== $mode || substr($previous['payroll_month'], 0, 10) !== $target
            || $previous['work_history_id'] != $context['work_history_id']))) {
            throw new ApiProblemException('Kỳ thưởng đã có dữ liệu khác. Cần đối soát trước khi lưu.', 409);
        }
        $result = $this->evaluate($service, $context, $mode, $target, (int)$currency, $kpi);
        $result['id'] = $previous['id'] ?? null;
        $result['token'] = hash('sha256', json_encode([$this->actor, $previous, $result['record']], JSON_THROW_ON_ERROR));
        [, $end] = PayrollContextService::period($target);
        $payroll = $this->db->selectQuery()->from('payrolls')->useWriteRole()->select(['id', 'status', 'description'])
            ->where(['employee_id' => $employee, 'payroll_month >=' => $target, 'payroll_month <=' => $end . ' 23:59:59',
                'is_deleted' => 0])->execute()->fetchAll('assoc');
        if ($payroll && $mode !== 'Separate') {
            $results = new PayrollResultService($this->tables, $this->actor, $this->all);
            if (count($payroll) !== 1 || !$results->draft($payroll[0])) {
                throw new ApiProblemException('Bảng lương kỳ nhận không cho phép cập nhật nguồn thưởng.', 409);
            }
            $result['warnings'][] = 'Kỳ nhận đã có bảng lương. Cần xem trước và tính lại bản nháp nếu dùng thưởng.';
        }

        return $result;
    }

    private function contextService(array $kpi): PayrollContextService
    {
        return new PayrollContextService($this->tables, $this->actor, $this->all, bonus: true, bonusKpi: $kpi);
    }

    /** The sole saved Number is the payable total. Remaining slots retain the calculation trace. */
    private function evaluate(
        PayrollContextService $service,
        array $context,
        string $mode,
        string $target,
        int $currency,
        ?string $kpi,
    ): array {
        if (!$context['can_calculate']) {
            $issues = [...$context['errors'], ...$service->missingInputs($context)];
            throw new ApiProblemException(implode(' · ', $issues ?: ['Thiếu dữ liệu hoặc công thức thưởng.']), 422);
        }
        if ($kpi !== null && empty($context['variable_sources']['KPIMonthFinalResult']['required'])) {
            throw new ApiProblemException('Công thức thưởng hiện tại không dùng điểm KPI.', 422);
        }
        $this->currencies ??= $this->db->selectQuery()->from('currencies')->select('id')->where(['is_deleted' => 0])
            ->execute()->fetchAll('assoc');
        if (!in_array($currency, array_column($this->currencies, 'id'))) {
            throw new ApiProblemException('Tiền tệ không hợp lệ.', 422);
        }
        foreach ($context['variable_sources'] as $source) {
            if ($source['required'] && isset($source['currency_id']) && $source['currency_id'] != $currency) {
                throw new ApiProblemException('Tiền tệ thưởng khác nguồn đầu vào.', 422);
            }
        }
        try {
            $steps = $service->calculateElements($context);
        } catch (InvalidArgumentException $error) {
            throw new ApiProblemException($error->getMessage(), 422);
        }
        foreach ($steps as $step) {
            if (isset($step['error'])) {
                throw new ApiProblemException($step['error'], 422);
            }
        }
        $total = array_values(array_filter($steps, static fn($step) => $step['save']));
        if (count($total) !== 1 || $total[0]['type'] !== 'Number' || count($steps) > 28
            || bccomp($total[0]['result'], '0', 6) < 0 || mb_strlen($total[0]['name']) > 200) {
            throw new ApiProblemException('Cần đúng một tổng thưởng kiểu số không âm và tối đa 28 bước.', 422);
        }
        $origin = $context['payroll_month'];
        $record = [
            'employee_id' => $context['employee_id'], 'work_history_id' => $context['work_history_id'],
            'year' => (int)substr($origin, 0, 4), 'month' => (int)substr($origin, 5, 2), 'payroll_month' => $target,
            'status' => $mode, 'payroll_bonus_name' => $total[0]['name'], 'is_deleted' => 0,
            'element1' => $total[0]['code'], 'value1' => PayrollDecimal::round($total[0]['result'], '4'),
            'element2' => 'CurrencyId', 'value2' => (string)$currency,
            'element3' => $kpi === null ? null : 'KPIMonthFinalResult', 'value3' => $kpi,
        ];
        $items = PayrollResultService::project($steps)['items'];
        $slot = 4;
        foreach ($items as $item) {
            if ($item['element'] !== $record['element1']) {
                $record["element$slot"] = $item['element'];
                $record["value$slot"] = $item['value'];
                $slot++;
            }
        }
        for (; $slot <= 30; $slot++) {
            $record["element$slot"] = $record["value$slot"] = null;
        }
        $record['description'] = self::VERSION . hash('sha256', json_encode([
            $record, $steps, $context['product_sources'] ?? [], $service->monthlyConfiguration((int)$context['payroll_group_id']),
        ], JSON_THROW_ON_ERROR));

        return [
            'record' => $record, 'summaries' => [$this->summary($record + $context)],
            'items' => $steps, 'warnings' => $context['warnings'],
        ];
    }

    /** Recheck the preview inside the catalog and employee locks. Never trust client amounts or IDs. */
    public function save(int $employee, array $input, string $token): array
    {
        return $this->tables->get('PayrollBonuses')->calculate(function () use ($employee, $input, $token) {
            DutyFields::lockEmployee($this->db, $employee, activeOnly: true);
            $result = $this->preview($employee, $input);
            if (!hash_equals($result['token'], $token)) {
                throw new ApiProblemException('Nguồn thưởng đã thay đổi. Vui lòng xem trước lại.', 409);
            }
            $now = date('Y-m-d H:i:s');
            $record = $result['record'] + ['modified' => $now, 'modified_by' => $this->actor];
            $id = $result['id'];
            if ($id === null) {
                $id = (int)$this->db->insert('payroll_bonuses', $record + [
                    'code' => bin2hex(random_bytes(16)), 'created' => $now, 'created_by' => $this->actor,
                ])->lastInsertId();
            } else {
                $this->db->update('payroll_bonuses', $record, ['id' => $id, 'is_deleted' => 0]);
            }

            return ['id' => $id, 'warnings' => $result['warnings']];
        });
    }

    /** Revalidate each origin as a batch, without recursively consuming bonuses or applying tax there. */
    public function receipts(array $ids, string $month): array
    {
        [$from, $to] = PayrollContextService::period($month);
        $rows = $this->db->selectQuery()->from('payroll_bonuses')->select('*')->useWriteRole()->where([
            'employee_id IN' => $ids, 'is_deleted' => 0, 'payroll_month >=' => $from,
            'payroll_month <=' => $to . ' 23:59:59',
        ])->orderByAsc('id')->execute()->fetchAll('assoc');
        $origins = $receipts = [];
        foreach ($rows as $row) {
            $id = $row['employee_id'];
            $origin = sprintf('%04d-%02d-01', $row['year'], $row['month']);
            $owned = str_starts_with((string)$row['description'], self::VERSION);
            if ($owned && $row['status'] === 'Separate') {
                continue;
            }
            if (!$owned || !in_array($row['status'], ['Monthly', 'Transfer'], true)
                || ($row['status'] === 'Monthly' ? $origin !== $from : $origin >= $from)
                || isset($origins[$origin][$id]) || $row['element2'] !== 'CurrencyId') {
                $receipts[$id][] = ['error' => 'Thưởng trùng, khác kỳ hoặc chưa xác nhận nguồn.'];
                continue;
            }
            $origins[$origin][$id] = $row;
        }
        if (!$origins) {
            return $receipts;
        }
        // The same origin may have been imported twice with different receiving dates.
        $keys = [];
        foreach (array_keys($origins) as $origin) {
            $keys[] = ['year' => (int)substr($origin, 0, 4), 'month' => (int)substr($origin, 5, 2)];
        }
        $counts = $this->db->selectQuery()->from('payroll_bonuses')->useWriteRole()
            ->where(['employee_id IN' => $ids, 'is_deleted' => 0, 'OR' => $keys]);
        $counts->select(['employee_id', 'year', 'month', 'total' => $counts->func()->count('*')])
            ->groupBy(['employee_id', 'year', 'month']);
        foreach ($counts->execute()->fetchAll('assoc') as $row) {
            $origin = sprintf('%04d-%02d-01', $row['year'], $row['month']);
            $id = $row['employee_id'];
            if ($row['total'] > 1 && isset($origins[$origin][$id])) {
                $receipts[$id][] = ['error' => 'Trùng thưởng cùng kỳ gốc.'];
                unset($origins[$origin][$id]);
            }
        }
        foreach ($origins as $origin => $batch) {
            if (!$batch) {
                continue;
            }
            try {
                $service = $this->contextService(array_map(static fn($row) => $row['value3'], $batch));
                $page = $service->calculationPage(['payroll_month' => $origin, 'employee_ids' => array_keys($batch)], 1);
                $contexts = array_column($page['contexts'], null, 'employee_id');
            } catch (ApiProblemException | InvalidArgumentException) {
                $contexts = [];
            }
            foreach ($batch as $id => $row) {
                try {
                    if (!isset($contexts[$id])) {
                        throw new InvalidArgumentException('Kỳ gốc ngoài phạm vi.');
                    }
                    $result = $this->evaluate($service, $contexts[$id], $row['status'], $from, (int)$row['value2'], $row['value3']);
                    foreach ($result['record'] as $field => $value) {
                        if ($field !== 'payroll_month' && (string)$value !== (string)$row[$field]) {
                            throw new InvalidArgumentException('Thưởng đã thay đổi.');
                        }
                    }
                    $receipts[$id][] = $row + ['origin' => $origin, 'currency_id' => (int)$row['value2']];
                } catch (ApiProblemException | InvalidArgumentException) {
                    $receipts[$id][] = ['error' => 'Thưởng chưa đồng bộ hoặc ngoài phạm vi. Cần kiểm tra kỳ gốc.'];
                }
            }
        }

        return $receipts;
    }
}
