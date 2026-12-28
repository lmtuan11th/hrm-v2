<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Bind confirmed policies to one execution of the existing formula graph. */
final class PayrollDeductionService
{
    /** Check the configured income, deductions and net nodes before resolving any service variables. */
    public function calculate(PayrollFormulaService $engine, array $plans, array $values, array $context): array
    {
        $data = $context['policy_data'];
        $rules = $data['policies']['Tax']['rules'];
        $incomeSources = $this->checkGraph($rules, $plans, $context);
        $insurance = (new PayrollInsuranceService())->calculate(
            $context,
            $data['profile'],
            $data['conditions'],
            $data['policies'],
        );
        $deductions = $this->deductions($context, $rules, $plans, $incomeSources);
        $tax = null;
        $resolve = function (array $results) use ($rules, $data, $insurance, $deductions, &$tax): array {
            if (!isset($results[$rules['gross']])) {
                throw new InvalidArgumentException('Cần tính đủ tổng thu nhập trước khi tính khấu trừ.');
            }
            $tax = (new PayrollTaxService())->calculate(
                $rules,
                $results,
                $insurance['values'],
                $data['dependent_count'],
                $deductions['pre_tax'],
            );

            return $insurance['values'] + $tax['values'] + $deductions['values'];
        };
        $steps = $engine->execute($plans, $values, $resolve);
        if (!$tax || in_array('error', array_column($steps, 'status'), true)) {
            return $steps;
        }
        $trace = [
            'policy' => $data['policies']['Tax']['id'], 'payment_date' => $data['payment_date'],
            'policies' => $data['policies'], 'conditions' => $data['conditions'],
            'profile_id' => $data['profile']['id'], 'confirmation_id' => $data['confirmation_id'],
            'contract_type' => $data['profile']['contract_type'],
            'contract_status' => $data['profile']['contract_status'],
            'method' => $rules['method'], 'precision' => $rules['precision'], 'income' => $tax['income'],
            'bands' => $tax['bands'], 'insurance' => $insurance['details'], 'deductions' => $deductions['lines'],
        ];
        $groups = [
            $rules['gross'] => 'Thu nhập', $rules['total'] => 'Tổng khấu trừ', $rules['net'] => 'Lương thực lĩnh',
        ] + array_fill_keys(array_keys($rules['income']), 'Thu nhập');
        foreach ($steps as &$step) {
            $step['group'] = $groups[$step['code']] ?? 'Phần tử khác';
            if ($step['code'] === $rules['total']) {
                $step['evidence'] = $trace;
            }
        }
        unset($step);
        $registry = new PayrollFormulaRegistry();
        $outputs = $insurance['values'] + $tax['values'] + $deductions['values'];
        foreach ($outputs as $code => $value) {
            $meta = $registry->variable($code);
            $group = match (true) {
                str_starts_with($code, 'Emp') && $code !== 'EmployerInsuranceTotal' => 'Bảo hiểm nhân viên',
                str_starts_with($code, 'Com') || $code === 'EmployerInsuranceTotal' => 'Bảo hiểm doanh nghiệp',
                $meta['group'] === 'Khấu trừ' => 'Khấu trừ khác',
                $meta['group'] === 'Bảo hiểm' => 'Căn cứ bảo hiểm',
                default => 'Giảm trừ và thuế TNCN',
            };
            $steps[] = [
                'code' => $code, 'name' => $meta['label'], 'type' => 'Number', 'formula' => $meta['source'],
                'save' => false, 'order_no' => null, 'inputs' => [], 'result' => $value, 'status' => 'ok',
                'group' => $group,
            ];
        }

        return $steps;
    }

    /** Check the parser's typed tree, not a second interpretation of formula text. */
    private function checkGraph(array $rules, array $plans, array $context): array
    {
        $gross = $rules['gross'];
        $total = $rules['total'];
        $net = $rules['net'];
        foreach ([$gross, $total, $net, ...array_keys($rules['income'])] as $code) {
            if (!isset($plans[$code]['compiled']) || $plans[$code]['type'] !== 'Number') {
                throw new InvalidArgumentException("$code: Thiếu phần tử số trong bộ công thức áp dụng.");
            }
        }
        $this->checkSum($plans[$gross]['compiled']['tree'], array_keys($rules['income']), $gross);
        $this->checkSum($plans[$total]['compiled']['tree'], PayrollPolicyRules::TOTAL_INPUTS, $total);
        $tree = $plans[$net]['compiled']['tree'];
        if (
            $tree['op'] !== '-' || array_column($tree['args'], 'op') !== ['variable', 'variable']
            || array_column($tree['args'], 'value') !== [$gross, $total]
        ) {
            throw new InvalidArgumentException("$net: Cần lấy tổng thu nhập trừ tổng khấu trừ đúng một lần.");
        }
        $sources = [];
        $ancestors = [];
        foreach ($plans as $code => $plan) {
            $ancestors[$code] = [];
            foreach ($plan['dependencies'] as $dependency) {
                $sources[$code] = ($sources[$code] ?? []) + $sources[$dependency];
                $ancestors[$code] += [$dependency => true] + $ancestors[$dependency];
            }
            foreach ($plan['inputs'] as $input) {
                $sources[$code][$input['name']] = $input['availability'];
                if (
                    $input['availability'] === 'service'
                    && $plan['row']['order_no'] <= $plans[$gross]['row']['order_no']
                ) {
                    throw new InvalidArgumentException("$code: Phụ thuộc vòng giữa thu nhập và khấu trừ.");
                }
            }
            $sources[$code] ??= [];
        }
        $seen = [];
        foreach (array_keys($rules['income']) as $code) {
            if (array_intersect_key($ancestors[$code], $rules['income'])) {
                throw new InvalidArgumentException("$code: Khoản thu nhập đã bao gồm phần tử thu nhập khác.");
            }
            foreach ($sources[$code] as $name => $type) {
                if ($type === 'service' || isset($seen[$name])) {
                    throw new InvalidArgumentException("$code: Trùng nguồn thu nhập hoặc phụ thuộc $name.");
                }
                if (
                    str_starts_with($name, 'UnusualAllowance_')
                    && isset($rules['deductions'][substr($name, strlen('UnusualAllowance_'))])
                ) {
                    throw new InvalidArgumentException("$code: Khoản khấu trừ đã được đưa vào thu nhập.");
                }
                if (
                    isset($context['variable_sources'][$name]['currency_id'])
                    && (int)$context['variable_sources'][$name]['currency_id'] !== $rules['currency_id']
                ) {
                    throw new InvalidArgumentException("$code: Nguồn thu nhập khác tiền tệ.");
                }
                $meta = $context['variable_sources'][$name] ?? [];
                if (($meta['group'] ?? '') === 'Năng suất' && ($meta['unit'] ?? '') === 'tiền') {
                    $seen[$name] = true;
                }
                if (str_contains($name, 'Allowance_')) {
                    $seen[$name] = true;
                    $this->checkAllowanceTax($context, $name, $rules['income'][$code]);
                }
            }
        }

        return $sources[$gross];
    }

    /** Preserve existing PIT configuration and refuse contradictory or unverified classifications. */
    private function checkAllowanceTax(array $context, string $name, mixed $classification): void
    {
        foreach ($context['allowance_periods'] as $rows) {
            foreach ($rows as $row) {
                if ($row['element'] !== $name) {
                    continue;
                }
                $charge = $row['is_charge_pit'] ?? null;
                if (
                    trim((string)($row['formula_pit'] ?? '')) !== ''
                    || ($charge !== null && (bool)$charge !== ($classification !== 'exempt'))
                ) {
                    throw new InvalidArgumentException("$name: Cần đối soát cấu hình TNCN của phụ cấp.");
                }
            }
        }
    }

    /** Require a sum of exactly the configured components, with each component used only once. */
    private function checkSum(array $node, array $expected, string $code): void
    {
        $pending = [$node];
        $actual = [];
        while ($pending) {
            $node = array_pop($pending);
            if ($node['op'] === '+') {
                array_push($pending, ...$node['args']);
            } else {
                $actual[] = $node['op'] === 'variable' ? $node['value'] : null;
            }
        }
        sort($expected);
        sort($actual);
        if ($actual !== $expected) {
            throw new InvalidArgumentException("$code: Cần cộng đúng một lần từng khoản đã cấu hình.");
        }
    }

    /** Resolve explicitly authorized positive events once. Employer costs never reduce take-home pay. */
    private function deductions(array $context, array $rules, array $plans, array $incomeSources): array
    {
        $refs = $context['policy_data']['references'];
        $values = ['SalaryAdvance' => '0', 'OtherDeductions' => '0'];
        $preTax = '0';
        $lines = [];
        $used = [];
        foreach ($plans as $plan) {
            foreach ($plan['inputs'] as $input) {
                $used[$input['name']] = true;
            }
        }
        foreach ($context['allowance_periods']['unusual'] as $row) {
            $kind = $rules['deductions'][$row['allowance_code']] ?? null;
            $id = (int)$row['id'];
            if ($kind === null) {
                if (in_array($id, $refs, true) || !isset($incomeSources[$row['element']])) {
                    throw new InvalidArgumentException("Khoản phát sinh #$id chưa được phân loại trong kỳ.");
                }
                continue;
            }
            if (
                !in_array($id, $refs, true) || isset($used[$row['element']]) || $row['requires_rule']
                || $row['date_start'] < $context['date_from'] || $row['date_end'] > $context['date_to']
                || (int)$row['amount_currency_id'] !== $rules['currency_id']
            ) {
                throw new InvalidArgumentException("Khoản khấu trừ #$id thiếu xác nhận, trùng hoặc sai kỳ/tiền tệ.");
            }
            $amount = PayrollPolicyRules::amount($row['amount']);
            $lines[$id] = ['code' => $row['allowance_code'], 'kind' => $kind, 'amount' => $amount];
            if ($kind !== 'employer') {
                $key = $kind === 'advance' ? 'SalaryAdvance' : 'OtherDeductions';
                $values[$key] = bcadd($values[$key], $amount, 4);
            }
            if ($kind === 'pre_tax') {
                $preTax = bcadd($preTax, $amount, 4);
            }
        }
        if (array_diff($refs, array_keys($lines)) || ($context['invalid_allowances'] ?? [])) {
            throw new InvalidArgumentException('Thiếu hoặc sai dữ liệu khoản phát sinh đã xác nhận.');
        }

        return [
            'values' => array_map(PayrollDecimal::normalize(...), $values), 'pre_tax' => $preTax, 'lines' => $lines,
        ];
    }
}
