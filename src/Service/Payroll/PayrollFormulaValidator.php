<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Validate a final, single-group set before saving or evaluating any formula. */
final class PayrollFormulaValidator
{
    /** Use the same type system and registry for validation and sample execution. */
    public function __construct(
        private readonly PayrollFormulaRegistry $registry,
        private readonly PayrollFormulaEngine $engine = new PayrollFormulaEngine(),
    ) {
    }

    /** Return ordered execution plans keyed by the exact configured code. */
    public function validate(array $rows): array
    {
        $types = [];
        $seen = [];
        $plans = [];
        foreach ($rows as $row) {
            $code = $row['code'] ?? '';
            $type = $row['formula_type'] ?? '';
            if (!is_string($code) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,31}\z/', $code)) {
                throw new InvalidArgumentException('Mã công thức phải là định danh hợp lệ, tối đa 32 ký tự.');
            }
            if (isset($seen[strtoupper($code)])) {
                throw new InvalidArgumentException("Trùng mã công thức $code trong phạm vi áp dụng.");
            }
            if ($this->registry->reserved($code)) {
                throw new InvalidArgumentException("Mã $code trùng biến đầu vào, hàm hoặc từ khóa.");
            }
            if (!in_array($type, PayrollFormulaEngine::TYPES, true)) {
                throw new InvalidArgumentException("$code: Kiểu kết quả không được hỗ trợ.");
            }
            if (
                filter_var($row['order_no'] ?? null, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 0, 'max_range' => 2147483647],
                ]) === false
            ) {
                throw new InvalidArgumentException("$code: Thứ tự tính không hợp lệ.");
            }
            $types[$code] = $type;
            $seen[strtoupper($code)] = true;
            $plans[$code] = ['row' => $row, 'type' => $type, 'dependencies' => [], 'inputs' => []];
        }
        foreach ($plans as $code => $plan) {
            $row = $plan['row'];
            try {
                if (!empty($row['is_get_back'])) {
                    $plans[$code]['inputs'] = [$this->previous($row, $plans)];
                    continue;
                }
                if (($row['month_get_back'] ?? null) !== null) {
                    throw new InvalidArgumentException('Chỉ nhập số tháng khi lấy dữ liệu kỳ trước.');
                }
                $compiled = $this->engine->compile($row['formula'] ?? '', $types, $this->registry);
                if ($compiled['type'] !== $plan['type']) {
                    throw new InvalidArgumentException("Biểu thức trả {$compiled['type']}, cần {$plan['type']}.");
                }
                $plans[$code]['compiled'] = $compiled;
                foreach ($compiled['variables'] as $name) {
                    if (isset($types[$name])) {
                        if ((bool)($row['is_bonus'] ?? false) !== (bool)($plans[$name]['row']['is_bonus'] ?? false)) {
                            throw new InvalidArgumentException('Không tham chiếu chéo giữa công thức thưởng và lương tháng.');
                        }
                        $plans[$code]['dependencies'][] = $name;
                    } else {
                        if (!empty($row['is_bonus']) && $name === 'ProductBonus') {
                            throw new InvalidArgumentException('Công thức thưởng không được tham chiếu lại thưởng đã lưu.');
                        }
                        $plans[$code]['inputs'][] = $this->registry->variable($name);
                    }
                }
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException("$code: " . $e->getMessage(), previous: $e);
            }
        }
        $visited = [];
        foreach (array_keys($plans) as $code) {
            $this->visit($code, $plans, $visited, []);
        }
        foreach ($plans as $code => $plan) {
            foreach ($plan['dependencies'] as $dependency) {
                if ((int)$plans[$dependency]['row']['order_no'] >= (int)$plan['row']['order_no']) {
                    throw new InvalidArgumentException("$code: $dependency phải có thứ tự tính nhỏ hơn.");
                }
            }
        }
        uasort($plans, static function (array $a, array $b): int {
            $order = (int)$a['row']['order_no'] <=> (int)$b['row']['order_no'];

            return $order ?: strcmp($a['row']['code'], $b['row']['code']);
        });

        $this->checkProductAmounts($plans);

        return $plans;
    }

    /** Resolve aliases in the typed expression tree to prevent adding the same monetary source twice. */
    private function checkProductAmounts(array $plans): void
    {
        $sources = [];
        foreach ($plans as $code => $plan) {
            foreach ($plan['inputs'] as $input) {
                if ($input['group'] === 'Năng suất' && $input['unit'] === 'tiền') {
                    $sources[$input['name']] = [$input['name'] => true];
                }
            }
            if (isset($plan['compiled'])) {
                $sources[$code] = $this->productAmounts($plan['compiled']['tree'], $sources, $code);
            }
        }
    }

    /** Conditional branches are alternatives. Only additive operands must represent distinct receipts. */
    private function productAmounts(array $node, array $sources, string $code): array
    {
        if ($node['op'] === 'variable') {
            return $sources[$node['value']] ?? [];
        }
        if (!in_array($node['op'], ['+', 'IF', 'ROUND'], true)) {
            return [];
        }
        $args = $node['op'] === 'IF' ? array_slice($node['args'], 1) : $node['args'];
        $amounts = [];
        foreach ($args as $arg) {
            $child = $this->productAmounts($arg, $sources, $code);
            if ($node['op'] === '+' && array_intersect_key($amounts, $child)) {
                throw new InvalidArgumentException("$code: Cộng trùng nguồn tiền sản phẩm hoặc thưởng.");
            }
            $amounts += $child;
        }

        return $amounts;
    }

    /** A prior-period reference is a whole saved code, including underscores, not a current-period edge. */
    private function previous(array $row, array $plans): array
    {
        $months = $row['month_get_back'] ?? null;
        if (!filter_var($months, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])) {
            throw new InvalidArgumentException('Số tháng lùi phải là số nguyên dương.');
        }
        $expression = trim($row['formula'] ?? '');
        if (!preg_match('/\A(?:([A-Za-z_]\w*)|\[([A-Za-z_]\w*)\])\z/', $expression, $match)) {
            throw new InvalidArgumentException('Chỉ nhập một mã phần tử cần lấy từ kỳ trước.');
        }
        $target = $match[2] ?? $match[1];
        if (empty($plans[$target]['row']['is_save_payroll'])) {
            throw new InvalidArgumentException("Mã $target phải thuộc phạm vi áp dụng và được bật lưu kết quả.");
        }
        if ($plans[$target]['type'] !== $row['formula_type']) {
            throw new InvalidArgumentException("Kiểu kết quả phải trùng với $target.");
        }

        return [
            'name' => "previous:$months:$target",
            'label' => "$target trước $months tháng",
            'type' => $row['formula_type'],
            'source' => 'Kỳ trước giả lập',
            'availability' => 'sample',
            'description' => 'Giá trị đã lưu ở kỳ trước, nhập riêng cho lần chạy thử.',
            'example' => null,
            'unit' => '',
            'group' => 'Kỳ trước',
        ];
    }

    /** Report the actual loop before checking execution order. */
    private function visit(string $code, array $plans, array &$visited, array $path): void
    {
        if (($visited[$code] ?? null) === 'done') {
            return;
        }
        if (($visited[$code] ?? null) === 'visiting') {
            $loop = array_slice($path, array_search($code, $path, true));
            $loop[] = $code;
            throw new InvalidArgumentException('Phụ thuộc vòng: ' . implode(' -> ', $loop) . '.');
        }
        $visited[$code] = 'visiting';
        $path[] = $code;
        foreach ($plans[$code]['dependencies'] as $dependency) {
            $this->visit($dependency, $plans, $visited, $path);
        }
        $visited[$code] = 'done';
    }
}
