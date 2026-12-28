<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use DateTimeImmutable;
use InvalidArgumentException;

/** Evaluate only the typed syntax tree produced by the payroll parser. */
final class PayrollFormulaEngine
{
    public const TYPES = ['Number', 'Text', 'Date', 'Boolean'];

    /** Return the inferred type and exact identifiers without reading values. */
    public function compile(string $expression, array $types, ?PayrollFormulaRegistry $registry = null): array
    {
        return (new PayrollFormulaParser($registry))->parse($expression, $types);
    }

    /** Check sample inputs and prior-period values without implicit null or numeric coercion. */
    public function input(string $type, mixed $value): string|bool
    {
        if ($type === 'Number') {
            return PayrollDecimal::input($value);
        }
        if ($type === 'Boolean' && is_bool($value)) {
            return $value;
        }
        if ($type === 'Text' && is_string($value) && mb_strlen($value) <= 1000 && mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }
        if ($type === 'Date' && is_string($value) && preg_match('/\A[1-9]\d{3}-\d\d-\d\d\z/', $value)) {
            $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($day && $day->format('Y-m-d') === $value) {
                return $value;
            }
        }

        throw new InvalidArgumentException("Giá trị không hợp lệ cho kiểu $type.");
    }

    /** Each formula publishes a DECIMAL(20,4) result or the original typed scalar. */
    public function evaluate(array $plan, array $values): string|bool
    {
        $result = $this->run($plan['tree'], $values);

        return $plan['type'] === 'Number' ? PayrollDecimal::round($result, '4') : $result;
    }

    /** Keep full precision for checking whether a fund difference is due only to rounding. */
    public function decimalResult(array $plan, array $values): string
    {
        if ($plan['type'] !== 'Number') {
            throw new InvalidArgumentException('Cần công thức trả về số.');
        }

        return $this->run($plan['tree'], $values);
    }

    /** Evaluate only the selected branch of IF, AND or OR. */
    private function run(array $node, array $values): string|bool
    {
        ['op' => $op, 'args' => $args, 'type' => $type, 'value' => $value] = $node;
        if ($op === 'literal') {
            return $value;
        }
        if ($op === 'variable') {
            if (!isset($values[$value])) {
                throw new InvalidArgumentException("Thiếu giá trị cho $value.");
            }

            return $this->input($type, $values[$value]);
        }
        $left = $this->run($args[0], $values);
        if ($op === 'IF') {
            return $this->run($args[$left ? 1 : 2], $values);
        }
        if ($op === 'AND') {
            return $left && $this->run($args[1], $values);
        }
        if ($op === 'OR') {
            return $left || $this->run($args[1], $values);
        }
        if ($op === 'NOT') {
            return !$left;
        }
        if ($op === 'MIN' || $op === 'MAX') {
            foreach (array_slice($args, 1) as $arg) {
                $item = $this->run($arg, $values);
                $cmp = bccomp($item, $left, PayrollDecimal::SCALE);
                if ($op === 'MIN' ? $cmp < 0 : $cmp > 0) {
                    $left = $item;
                }
            }

            return $left;
        }
        $right = isset($args[1]) ? $this->run($args[1], $values) : null;
        if ($type === 'Boolean') {
            $cmp = match ($args[0]['type']) {
                'Number' => bccomp($left, $right, PayrollDecimal::SCALE),
                'Boolean' => $left <=> $right,
                default => strcmp($left, $right),
            };

            return match ($op) {
                '==' => $cmp === 0, '!=' => $cmp !== 0,
                '>' => $cmp > 0, '>=' => $cmp >= 0, '<' => $cmp < 0, '<=' => $cmp <= 0,
            };
        }
        $scale = PayrollDecimal::SCALE;

        return match ($op) {
            '+' => PayrollDecimal::normalize(bcadd($left, $right, $scale)),
            '-' => PayrollDecimal::normalize(bcsub($left, $right, $scale)),
            '*' => PayrollDecimal::normalize(bcmul($left, $right, $scale)),
            '/' => $right === '0' ? throw new InvalidArgumentException('Không thể chia cho 0.')
                : PayrollDecimal::normalize(bcdiv($left, $right, $scale)),
            'u+' => $left,
            'u-' => PayrollDecimal::normalize(bcsub('0', $left, $scale)),
            'ROUND' => PayrollDecimal::round($left, $right ?? '0'),
            'ABS' => ltrim($left, '-'),
            'CEIL', 'FLOOR' => PayrollDecimal::integer($left, $op === 'CEIL'),
            default => throw new InvalidArgumentException('Phép toán không được hỗ trợ.'),
        };
    }
}
