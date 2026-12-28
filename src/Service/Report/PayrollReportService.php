<?php
declare(strict_types=1);

namespace App\Service\Report;

use App\Exception\ApiProblemException;
use App\Model\Table\PayrollsTable;
use App\Service\Payroll\PayrollContextService;
use App\Service\Payroll\PayrollResultService;
use Cake\Database\Connection;
use Cake\ORM\Locator\LocatorInterface;
use DateTimeImmutable;

/** Read historical payroll slots only. All page, drill-down and export projections share this reader. */
final class PayrollReportService
{
    public const PAGE_SIZE = 50;
    public const STATUSES = ['Locked' => 'Đã khóa', 'Approved' => 'Đã duyệt', 'Draft' => 'Đã tính'];
    private const FIXED = [
        'employee_code' => 'Mã nhân viên', 'employee_name' => 'Họ tên', 'org_structure_name' => 'Đơn vị',
        'position' => 'Chức vụ', 'payroll_group_name' => 'Nhóm lương', 'month' => 'Tháng lương',
        'status' => 'Trạng thái', 'currency' => 'Tiền tệ',
    ];
    private const SUMMARY = [
        'gross' => 'Tổng thu nhập', 'employee_insurance' => 'Bảo hiểm nhân viên',
        'employer_insurance' => 'Bảo hiểm doanh nghiệp', 'tax' => 'Thuế TNCN đã tính',
        'advance' => 'Tạm ứng', 'deductions' => 'Tổng khấu trừ', 'net' => 'Thực lĩnh',
    ];
    private const INSURANCE = [
        'si_state' => 'Áp dụng BHXH', 'si_basis' => 'Căn cứ BHXH', 'si_employee' => 'BHXH nhân viên',
        'si_employer' => 'BHXH doanh nghiệp', 'hi_state' => 'Áp dụng BHYT', 'hi_basis' => 'Căn cứ BHYT',
        'hi_employee' => 'BHYT nhân viên', 'hi_employer' => 'BHYT doanh nghiệp', 'ui_state' => 'Áp dụng BHTN',
        'ui_basis' => 'Căn cứ BHTN', 'ui_employee' => 'BHTN nhân viên', 'ui_employer' => 'BHTN doanh nghiệp',
        'employee_insurance' => 'Tổng nhân viên đóng', 'employer_insurance' => 'Tổng doanh nghiệp đóng',
        'contribution' => 'Tổng đóng góp',
    ];
    private const TAX = [
        'payment_date' => 'Ngày chi trả xác nhận', 'tax_month' => 'Kỳ thuế', 'gross' => 'Tổng thu nhập',
        'TaxableIncome' => 'Thu nhập chịu thuế', 'TaxExemptIncome' => 'Thu nhập miễn thuế',
        'TaxDeductibleInsurance' => 'Bảo hiểm được giảm trừ', 'PersonalDeduction' => 'Giảm trừ bản thân',
        'DependantCount' => 'Số người phụ thuộc', 'DependentDeduction' => 'Giảm trừ người phụ thuộc',
        'OtherTaxDeductions' => 'Giảm trừ khác', 'TaxableAssessableIncome' => 'Thu nhập tính thuế',
        'PersonalIncomeTax' => 'Thuế TNCN đã tính',
    ];
    private const PERFORMANCE = [
        'source' => 'Nguồn kết quả', 'origin' => 'Tháng ghi nhận', 'transfer' => 'Tháng chuyển',
        'ProductQuantity' => 'Khối lượng công việc', 'Efficiency' => 'Hiệu suất',
        'KPIMonthFinalResult' => 'Điểm KPI', 'rate' => 'Hệ số cá nhân', 'weight' => 'Công quy đổi',
        'ProductSalary' => 'Tiền theo khối lượng', 'ProductGroupSalary' => 'Phân bổ quỹ 1',
        'ProductGroupSalary2' => 'Phân bổ quỹ 2', 'transferred' => 'Quỹ chuyển đến',
        'ProductBonus' => 'Thưởng trong bảng lương', 'separate' => 'Thưởng tính riêng',
    ];
    private const NON_ADDITIVE = [
        'si_state', 'hi_state', 'ui_state', 'si_basis', 'hi_basis', 'ui_basis', 'payment_date', 'tax_month',
        'DependantCount', 'source', 'origin', 'transfer', 'ProductQuantity', 'Efficiency', 'KPIMonthFinalResult',
        'rate', 'weight',
    ];
    private readonly Connection $db;
    private readonly PayrollResultService $results;
    private array $warnings = [];

    public function __construct(LocatorInterface $tables, int $actor, bool $all)
    {
        $this->db = $tables->get('Payrolls')->getConnection();
        $this->results = new PayrollResultService($tables, $actor, $all);
    }

    /** Month-by-month scope prevents a later transfer from disclosing another department's results. */
    public function records(array $filters): iterable
    {
        [$from] = PayrollContextService::period($filters['from']);
        [$to] = PayrollContextService::period($filters['to']);
        $month = new DateTimeImmutable($from);
        if ($from > $to || $month->modify('+12 months')->format('Y-m-d') <= $to) {
            throw new ApiProblemException('Chọn khoảng từ 1 đến 12 tháng lương.', 422);
        }
        $status = $filters['status'] ?? 'Locked';
        if (!isset(self::STATUSES[$status])) {
            throw new ApiProblemException('Trạng thái bảng lương không hợp lệ.', 422);
        }
        while ($month->format('Y-m-d') <= $to) {
            $scope = [
                'payroll_month' => $month->format('Y-m-d'), 'payroll_status' => $status,
                'org_structure_id' => $filters['org_structure_id'] ?? 0,
                'payroll_group_id' => $filters['payroll_group_id'] ?? null,
                'employee_ids' => isset($filters['employee_id']) ? [$filters['employee_id']] : [],
                'payroll_ids' => isset($filters['payroll_id']) ? [$filters['payroll_id']] : [],
            ];
            $query = $this->results->visible($scope)
                ->leftJoin(['pos' => 'positions'], 'pos.id = w.position_id')
                ->select([
                    'p.*', 'employee_code' => 'e.code', 'employee_name' => 'e.employee_name',
                    'org_structure_id' => 'w.org_structure_id', 'org_structure_code' => 'o.code',
                    'org_structure_name' => 'o.org_structure_name', 'position' => 'pos.position_name',
                    'payroll_group_id' => 'w.payroll_group_id', 'payroll_group_name' => 'g.payroll_group_name',
                    'payroll_table_id' => 'w.payroll_table_id',
                ])->orderByAsc('p.id')->limit(self::PAGE_SIZE);
            if (isset($filters['exact_unit'])) {
                $query->where(['w.org_structure_id' => $filters['exact_unit']]);
            }
            $last = 0;
            do {
                $headers = (clone $query)->where(['p.id >' => $last])->execute()->fetchAll('assoc');
                $this->results->verifyStoredResults($headers);
                $steps = $this->results->storedSteps(array_column($headers, 'id'));
                $separate = ($filters['mode'] ?? '') === 'Separate' && $headers
                    ? $this->separateBonuses($headers, $scope['payroll_month']) : [];
                foreach ($headers as $header) {
                    $last = (int)$header['id'];
                    if ($header['status'] !== $status) {
                        continue;
                    }
                    $record = $this->record($header, $steps[$last] ?? []);
                    if (($filters['mode'] ?? '') === 'Separate') {
                        $bonus = $separate[$header['employee_id']] ?? null;
                        if (!$bonus || $bonus['work_history_id'] != $header['work_history_id']) {
                            continue;
                        }
                        $record['currency_id'] = (int)$bonus['value2'];
                        $record['currency'] = 'ID ' . $record['currency_id'];
                        $record['separate'] = $bonus['value1'];
                    }
                    if (isset($filters['currency_id']) && $filters['currency_id'] !== $record['currency_id']) {
                        continue;
                    }
                    yield $record;
                }
            } while (count($headers) === self::PAGE_SIZE);
            $month = $month->modify('+1 month');
        }
    }

    /** Separate awards are read only on explicit request, and only for matching authorized assignments. */
    private function separateBonuses(array $headers, string $month): array
    {
        $query = $this->db->selectQuery()->from('payroll_bonuses')->useWriteRole()
            ->select(['employee_id', 'work_history_id', 'value1', 'value2', 'description'])
            ->where([
                'employee_id IN' => array_column($headers, 'employee_id'), 'status' => 'Separate',
                'is_deleted' => 0, 'year' => (int)substr($month, 0, 4), 'month' => (int)substr($month, 5, 2),
                'payroll_month >=' => $month, 'payroll_month <' => (new DateTimeImmutable($month))->modify('+1 month')->format('Y-m-d'),
                'element2' => 'CurrencyId',
            ]);
        $awards = [];
        foreach ($query->execute()->fetchAll('assoc') as $bonus) {
            if (!str_starts_with((string)$bonus['description'], 'HRM_V2_07D:') || isset($awards[$bonus['employee_id']])
                || !$this->decimal($bonus['value1']) || !preg_match('/\A[1-9]\d*\z/', (string)$bonus['value2'])) {
                throw new ApiProblemException('Thưởng tính riêng trùng hoặc chưa xác minh. Cần đối soát.', 409);
            }
            $awards[$bonus['employee_id']] = $bonus;
        }

        return $awards;
    }

    /** Never use today's labels or policy to interpret older results. */
    private function record(array $header, array $steps): array
    {
        $values = $items = $inputs = $products = $evidence = $currencies = [];
        $complete = (bool)$steps;
        $details = [];
        foreach ($steps as $index => $step) {
            $code = $step['code'];
            $details[$step['detail_id']] = true;
            if (!$code || isset($items[$code])
                || count($details) !== intdiv($index, PayrollsTable::DETAIL_SLOTS) + 1
                || (int)$step['slot_no'] !== $index % PayrollsTable::DETAIL_SLOTS + 1) {
                throw new ApiProblemException('Chi tiết bảng lương có mã hoặc vị trí trùng, thiếu. Cần đối soát.', 409);
            }
            $snapshot = json_decode($step['inputs'] ?? '', true);
            if (!is_array($snapshot) || !isset($step['formula'], $step['type'], $step['name'])) {
                $complete = false;
                $snapshot = [];
                $step['name'] = $code;
                $step['type'] = null;
            }
            $step['meta'] = is_array($snapshot['__report'] ?? null) ? $snapshot['__report'] : [];
            if (isset($step['meta']['currency_id'])) {
                $currencies[(int)$step['meta']['currency_id']] = true;
            }
            if (is_array($snapshot['__product'] ?? null)) {
                $products += $snapshot['__product'];
            }
            if (is_array($snapshot['__evidence']['policies']['Tax']['rules'] ?? null)) {
                if ($evidence && $evidence !== $snapshot['__evidence']) {
                    throw new ApiProblemException('Bằng chứng chính sách không thống nhất. Cần đối soát.', 409);
                }
                $evidence = $snapshot['__evidence'];
            }
            unset($snapshot['__report'], $snapshot['__product'], $snapshot['__group'], $snapshot['__evidence']);
            foreach ($snapshot as $name => $value) {
                if (array_key_exists($name, $inputs) && $inputs[$name] !== $value) {
                    throw new ApiProblemException('Đầu vào lịch sử không thống nhất. Cần đối soát.', 409);
                }
                $inputs[$name] = $value;
            }
            unset($step['inputs']);
            $items[$code] = $step;
            $values[$code] = $step['result'];
        }
        $master = [];
        for ($i = 1; $i <= PayrollsTable::MASTER_SLOTS; $i++) {
            $code = $header["element$i"];
            if ($code === null || $code === '') {
                continue;
            }
            if (isset($master[$code]) || (isset($items[$code]) && $values[$code] !== $header["value$i"])) {
                throw new ApiProblemException('Tổng hợp và chi tiết bảng lương không khớp. Cần đối soát.', 409);
            }
            $master[$code] = true;
            if (!isset($items[$code])) {
                $complete = false;
                $values[$code] = $header["value$i"];
                $items[$code] = ['name' => $code, 'type' => null, 'order_no' => $i, 'meta' => []];
            }
        }
        $rules = $evidence['policies']['Tax']['rules'] ?? [];
        if (isset($rules['currency_id'])) {
            $currencies[(int)$rules['currency_id']] = true;
        }
        $currency = count($currencies) === 1 ? array_key_first($currencies) : null;
        if (!$complete) {
            $this->warnings['snapshot'] = 'Thiếu snapshot lịch sử ở một số dòng. Chỉ hiển thị mã và giá trị đã lưu.';
        }
        if (!$currency) {
            $this->warnings['currency'] = 'Thiếu hoặc có nhiều loại tiền trong một bảng lương. Không cộng các khoản đó.';
        }
        $row = array_intersect_key($header, array_flip([
            'id', 'employee_id', 'employee_code', 'employee_name', 'org_structure_id', 'org_structure_code',
            'org_structure_name', 'position', 'payroll_group_id', 'payroll_group_name', 'payroll_table_id', 'status',
        ]));
        $row['month'] = substr($header['payroll_month'], 0, 7);
        $row['currency_id'] = $currency;
        $row['currency'] = $currency ? 'ID ' . $currency : 'Chưa xác định';
        $row['snapshot'] = $complete;

        return $row + compact('items', 'values', 'master', 'evidence', 'rules', 'inputs', 'products');
    }

    /** Only persisted policy mappings identify gross, deductions and net. */
    private function financial(array $record): array
    {
        $rules = $record['rules'];
        if (!$rules) {
            $this->warnings['policy'] = 'Thiếu đối soát Phase 06. Các khoản chưa xác định để trống.';
            return [];
        }
        $values = $record['values'];

        return [
            'gross' => $values[$rules['gross'] ?? ''] ?? null,
            'employee_insurance' => $values['EmployeeInsuranceTotal'] ?? null,
            'employer_insurance' => $values['EmployerInsuranceTotal'] ?? null,
            'tax' => $values['PersonalIncomeTax'] ?? null,
            'advance' => $values['SalaryAdvance'] ?? null,
            'deductions' => $values[$rules['total'] ?? ''] ?? null,
            'net' => $values[$rules['net'] ?? ''] ?? null,
        ];
    }

    /** Phase 06 results are stored on detail slots. Only the evidence determines applicability. */
    private function insurance(array $record): array
    {
        if (!$record['rules']) {
            $this->warnings['policy'] = 'Thiếu snapshot bảo hiểm. Không suy diễn nghĩa vụ đóng.';
            return [];
        }
        $row = [];
        foreach (\App\Service\Payroll\PayrollInsuranceService::ELEMENTS as $kind => [$employee, $employer]) {
            $prefix = strtolower($kind);
            $detail = $record['evidence']['insurance'][$kind] ?? [];
            $apply = $detail['apply'] ?? null;
            $row[$prefix . '_state'] = match ($apply) {
                true => 'Có đóng', false => 'Không áp dụng', default => 'Chưa xác định',
            };
            if ($apply === true) {
                $row[$prefix . '_basis'] = $detail['basis'] ?? null;
                $row[$prefix . '_employee'] = $record['values'][$employee] ?? null;
                $row[$prefix . '_employer'] = $record['values'][$employer] ?? null;
            }
        }
        $row['employee_insurance'] = $record['values']['EmployeeInsuranceTotal'] ?? null;
        $row['employer_insurance'] = $record['values']['EmployerInsuranceTotal'] ?? null;
        if (isset($row['employee_insurance'], $row['employer_insurance'])
            && $this->decimal($row['employee_insurance']) && $this->decimal($row['employer_insurance'])) {
            $row['contribution'] = bcadd($row['employee_insurance'], $row['employer_insurance'], 4);
        }

        return $row;
    }

    /** The payment date in the historical evidence establishes the tax period. */
    private function tax(array $record): array
    {
        if (!$record['rules']) {
            $this->warnings['policy'] = 'Thiếu snapshot thuế. Không suy diễn kỳ thuế hoặc số thuế.';
            return [];
        }
        $payment = $record['evidence']['payment_date'] ?? null;
        $row = [
            'payment_date' => $payment, 'tax_month' => $payment ? substr($payment, 0, 7) : null,
            'gross' => $record['values'][$record['rules']['gross'] ?? ''] ?? null,
        ];

        return $row + array_intersect_key($record['values'], self::TAX);
    }

    /** Display the historical inputs once, even when multiple formulas reference the same receipt. */
    private function performance(array $record, string $mode): ?array
    {
        if ($mode === 'Separate') {
            return ['source' => 'Thưởng tính riêng', 'origin' => $record['month'], 'separate' => $record['separate']];
        }
        $inputs = $record['inputs'];
        $row = array_intersect_key($inputs, self::PERFORMANCE);
        $sources = $origins = $modes = $groups = [];
        foreach ($record['products'] as $key => $source) {
            if (!is_array($source)) {
                continue;
            }
            if (str_starts_with($key, 'unit:')) {
                $sources['analysis'] = 'Phân tích kết quả công việc';
                $origins[$record['month']] = true;
            } elseif (str_starts_with($key, 'group:')) {
                $sources['group'] = 'Phân bổ lương thưởng nhóm';
                $groups[] = $source;
                if (!empty($source['origin'])) {
                    $origins[substr($source['origin'], 0, 7)] = true;
                } else {
                    $this->warnings['origin'] = 'Thiếu kỳ ghi nhận quỹ nhóm trong snapshot.';
                }
                if (!empty($source['transfer'])) {
                    $row['transfer'] = substr($source['transfer'], 0, 7);
                }
            } elseif (str_starts_with($key, 'bonus:')) {
                if (empty($source['origin'])) {
                    $this->warnings['origin'] = 'Thiếu kỳ ghi nhận thưởng trong snapshot.';
                    continue;
                }
                $origin = substr($source['origin'], 0, 7);
                $origins[$origin] = true;
                $modes[$origin === $record['month'] ? 'Monthly' : 'Transfer'] = true;
                $sources['bonus'] = 'Thưởng trong bảng lương';
                if ($origin !== $record['month']) {
                    $row['transfer'] = $record['month'];
                }
            }
        }
        if ($mode !== '' && !isset($modes[$mode])) {
            return null;
        }
        if (count($groups) === 1) {
            $row['rate'] = $groups[0]['rate'] ?? null;
            $row['weight'] = $groups[0]['weight'] ?? null;
            $row['KPIMonthFinalResult'] ??= $groups[0]['kpi'] ?? null;
        }
        foreach ($inputs as $name => $value) {
            if (!$this->decimal($value)) {
                continue;
            }
            if (str_starts_with($name, 'TotalAmoutSalaryTransfer_')) {
                $row['transferred'] = bcadd($row['transferred'] ?? '0', $value, 4);
            }
            foreach (['ProductGroupType_' => 'ProductGroupSalary', 'ProductGroup2Type_' => 'ProductGroupSalary2'] as $prefix => $field) {
                if (str_starts_with($name, $prefix) && !isset($inputs[$field])) {
                    $row[$field] = bcadd($row[$field] ?? '0', $value, 4);
                }
            }
        }
        if (!$row && !$sources) {
            return null;
        }
        $row['source'] = implode(' · ', $sources) ?: 'Đầu vào đã lưu';
        $row['origin'] = $origins ? implode(', ', array_keys($origins)) : null;

        return $row;
    }

    /** Retain the exact code and snapshot type. Unknown semantics do not confer a right to sum. */
    private function dynamic(array $record, array &$columns, bool $summary): array
    {
        $row = [];
        foreach ($record['items'] as $code => $item) {
            if (!preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,49}\z/', $code)) {
                $this->warnings['code'] = 'Có mã phần tử không hợp lệ. Cần đối soát.';
                continue;
            }
            $meta = $item['meta'];
            $type = $item['type'];
            $unit = $meta['unit'] ?? null;
            $additive = $type === 'Number' && ($meta['statistic_type'] ?? null) === 'SUM'
                && in_array($unit, ['tiền', 'giờ', 'công', 'ngày', 'ca', 'lượt', 'sản phẩm'], true)
                && ($unit !== 'tiền' || !empty($meta['currency_id']))
                && !preg_match('/BasicSalary|SalaryInsurance|Remain|Available|Rate|Ratio|Percent|Average|Cumulative|Ytd|Accum/i',
                    $code . ' ' . ($item['formula'] ?? ''));
            $key = 'v_' . $code;
            $column = [
                'label' => $item['name'] . ($item['name'] === $code ? '' : " ($code)"),
                'type' => $type, 'unit' => $unit, 'additive' => $additive, 'order' => $item['order_no'] ?? PHP_INT_MAX,
            ];
            if (isset($columns[$key]) && $columns[$key] !== $column) {
                $column = ['label' => $code, 'type' => null, 'unit' => null, 'additive' => false, 'order' => PHP_INT_MAX];
                $this->warnings['metadata'] = 'Một số mã có metadata khác nhau giữa kỳ hoặc nhóm. Chỉ dùng mã gốc.';
            }
            if (!$summary || isset($record['master'][$code])) {
                $columns[$key] = $column;
                $row[$key] = $record['values'][$code];
            }
        }

        return $row;
    }

    private function decimal(mixed $value): bool
    {
        return is_scalar($value) && preg_match('/\A-?\d{1,16}(?:\.\d{1,6})?\z/', (string)$value) === 1;
    }

    /** Accept only explicit, comparable decimal amounts. A missing value invalidates that total. */
    private function accumulate(array &$bucket, array $row, array $columns): void
    {
        $bucket['employees'][$row['employee_id']] = true;
        $bucket['count'] = ($bucket['count'] ?? 0) + 1;
        foreach ($columns as $field => $meta) {
            if (!$meta['additive'] || (!$row['currency_id'] && ($meta['unit'] ?? 'tiền') === 'tiền')) {
                continue;
            }
            $value = $row[$field] ?? null;
            if (!$this->decimal($value)) {
                $bucket['invalid'][$field] = true;
                continue;
            }
            $bucket['sums'][$field] = bcadd($bucket['sums'][$field] ?? '0', (string)$value, 6);
            $bucket['seen'][$field] = ($bucket['seen'][$field] ?? 0) + 1;
        }
    }

    private function totals(array $bucket, array $columns): array
    {
        $totals = ['employees' => count($bucket['employees']), 'payroll_count' => $bucket['count']];
        foreach ($bucket['sums'] ?? [] as $field => $value) {
            if ($columns[$field]['additive'] && !isset($bucket['invalid'][$field])
                && $bucket['seen'][$field] === $bucket['count']) {
                $totals[$field] = str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
            }
        }

        return $totals;
    }

    /** A single projection for jqxGrid, full filtered export and the summary drill-down. */
    public function report(string $kind, array $filters, bool $export = false): array
    {
        $this->warnings = [];
        if (!in_array($kind, ['summary', 'detail', 'insurance', 'tax', 'performance'], true)) {
            throw new ApiProblemException('Báo cáo không hợp lệ.', 422);
        }
        $summary = $kind === 'summary';
        $group = $filters['group'] ?? 'unit';
        $fixed = $summary ? match ($group) {
            'group' => ['payroll_group_name' => 'Nhóm lương'],
            'employee' => ['employee_code' => 'Mã nhân viên', 'employee_name' => 'Họ tên'],
            default => ['org_structure_code' => 'Mã đơn vị', 'org_structure_name' => 'Đơn vị'],
        } : self::FIXED;
        if ($summary) {
            $fixed += ['status' => 'Trạng thái', 'currency' => 'Tiền tệ', 'employees' => 'Số nhân viên',
                'payroll_count' => 'Số bảng lương'];
        }
        $columns = [];
        foreach ($fixed as $key => $label) {
            $type = in_array($key, ['employees', 'payroll_count'], true) ? 'Number' : 'Text';
            $columns[$key] = ['label' => $label, 'type' => $type, 'additive' => false];
        }
        $financial = match ($kind) {
            'summary' => self::SUMMARY, 'insurance' => self::INSURANCE, 'tax' => self::TAX,
            'performance' => self::PERFORMANCE, default => [],
        };
        foreach ($financial as $field => $label) {
            $additive = !in_array($field, self::NON_ADDITIVE, true);
            $type = match ($field) {
                'payment_date' => 'Date',
                'si_state', 'hi_state', 'ui_state', 'tax_month', 'source', 'origin', 'transfer' => 'Text',
                default => 'Number',
            };
            $columns[$field] = ['label' => $label, 'type' => $type, 'additive' => $additive];
        }
        $rows = $groups = $currencies = $dynamic = [];
        $count = 0;
        foreach ($this->records($filters) as $record) {
            $base = array_intersect_key($record, $fixed + array_flip([
                'id', 'employee_id', 'org_structure_id', 'payroll_group_id', 'currency_id',
            ]));
            $base['status'] = self::STATUSES[$record['status']];
            $currency = $record['currency_id'] ?? 'unknown';
            $values = match ($kind) {
                'insurance' => $this->insurance($record),
                'tax' => $this->tax($record),
                'performance' => $this->performance($record, $filters['mode'] ?? ''),
                'summary' => $this->financial($record) + $this->dynamic($record, $dynamic, true),
                default => $this->dynamic($record, $dynamic, false),
            };
            if ($values === null) {
                continue;
            }
            $row = $base + $values;
            $currencies[$currency] ??= [];
            $this->accumulate($currencies[$currency], $row, $columns + $dynamic);
            if ($summary) {
                $key = match ($group) {
                    'group' => $record['payroll_group_id'], 'employee' => $record['employee_id'],
                    default => $record['org_structure_id'],
                };
                $key = $currency . ':' . $key;
                $groups[$key]['base'] ??= array_intersect_key($base, $fixed + ['currency_id' => true]);
                $groups[$key]['base']['group_id'] = match ($group) {
                    'group' => $record['payroll_group_id'], 'employee' => $record['employee_id'],
                    default => $record['org_structure_id'],
                };
                $this->accumulate($groups[$key], $row, $columns + $dynamic);
            } else {
                $rows[] = $row;
            }
            $count++;
            if ($count > 20000 || $count * max(1, count($dynamic)) > 350000) {
                throw new ApiProblemException('Phạm vi quá lớn. Vui lòng thu hẹp kỳ hoặc đơn vị.', 422);
            }
        }
        uasort($dynamic, static fn($a, $b) => [$a['order'], $a['label']] <=> [$b['order'], $b['label']]);
        foreach ($dynamic as $key => $meta) {
            if (!$summary || $meta['additive']) {
                $columns[$key] = $meta;
            }
        }
        foreach ($groups as $bucket) {
            $rows[] = $bucket['base'] + $this->totals($bucket, $columns);
        }
        $totals = [];
        foreach ($currencies as $currency => $bucket) {
            $totals[] = ['currency' => $currency === 'unknown' ? 'Chưa xác định' : 'ID ' . $currency]
                + $this->totals($bucket, $columns);
        }
        if (count($totals) > 1) {
            $this->warnings['mixed'] = 'Tổng được tách theo tiền tệ.';
        }
        $sort = $filters['sort'] ?? '';
        if ($sort !== '') {
            if (!isset($columns[$sort])) {
                throw new ApiProblemException('Cột sắp xếp không hợp lệ.', 422);
            }
            $numeric = $columns[$sort]['type'] === 'Number';
            $direction = ($filters['direction'] ?? '') === 'DESC' ? -1 : 1;
            usort($rows, static function ($a, $b) use ($sort, $direction, $numeric) {
                $x = $a[$sort] ?? null;
                $y = $b[$sort] ?? null;
                if ($x === null || $y === null) {
                    return ($x === null) <=> ($y === null);
                }
                if ($numeric && preg_match('/^-?\d+(?:\.\d+)?$/D', (string)$x)
                    && preg_match('/^-?\d+(?:\.\d+)?$/D', (string)$y)) {
                    return $direction * bccomp((string)$x, (string)$y, 6);
                }

                return $direction * strnatcasecmp((string)$x, (string)$y);
            });
        }
        $total = count($rows);
        $size = self::PAGE_SIZE;
        $page = min($filters['page'] ?? 1, max(1, (int)ceil($total / $size)));
        if (!$export) {
            $rows = array_slice($rows, ($page - 1) * $size, $size);
        }
        foreach ($rows as $index => &$row) {
            $row['number'] = ($export ? 0 : ($page - 1) * $size) + $index + 1;
        }
        unset($row);
        $columns = ['number' => ['label' => 'STT', 'type' => 'Number', 'additive' => false]] + $columns;

        return compact('columns', 'rows', 'totals', 'total', 'page') + [
            'page_size' => $size, 'warnings' => array_values($this->warnings),
        ];
    }
}
