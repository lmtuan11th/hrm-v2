<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

final class AttendanceLegacyFormula
{
    public const FUNCTIONS = [
        'IF' => 3,
        'MIN' => null,
        'MAX' => null,
        'ROUND' => 2,
        'CEIL' => 1,
        'FLOOR' => 1,
        'ABS' => 1,
    ];

    private const MAX_TOKENS = 512;
    private const MAX_DEPTH = 32;
    private array $tokens = [];
    private int $position = 0;
    private array $variables = [];
    private array $used = [];

    /** Use the arithmetic subset for the annual leave consumer. */
    public function __construct(private readonly bool $arithmeticOnly = false)
    {
    }

    /** Evaluate the expression against the supplied numeric context. */
    public function evaluate(string $expression, array $variables): float
    {
        return $this->parse($expression, $variables, true);
    }

    /** Collect references from every branch without requiring sample values. */
    public function validate(string $expression, array $variables): array
    {
        $this->parse($expression, $variables, false);

        return array_keys($this->used);
    }

    /** Tokenize and consume one complete expression. */
    private function parse(string $expression, array $variables, bool $run): float
    {
        if (strlen($expression) > 1000) {
            throw new RuntimeException('Công thức vượt quá 1.000 ký tự.');
        }
        $expression = trim($expression);
        if ($expression === '') {
            throw new RuntimeException('Chưa nhập công thức.');
        }
        $this->variables = $variables;
        $this->position = 0;
        $this->used = [];
        $pattern = '/\G\s*(\d+(?:\.\d+)?|\[?[A-Za-z_][A-Za-z_0-9]*\]?|>=|<=|==|!=|[(),+\-*\/<>])/';
        $this->tokens = [];
        $offset = 0;
        $length = strlen($expression);
        while ($offset < $length) {
            if (!preg_match($pattern, $expression, $match, 0, $offset)) {
                throw new RuntimeException('Ký tự không hợp lệ tại vị trí ' . ($offset + 1) . '.');
            }
            $this->tokens[] = $match[1];
            $offset += strlen($match[0]);
            if (count($this->tokens) > self::MAX_TOKENS) {
                throw new RuntimeException('Công thức vượt quá 512 thành phần.');
            }
        }
        $result = $this->expression($run, 0);
        if ($this->peek() !== null) {
            throw new RuntimeException('Thành phần không hợp lệ: ' . $this->peek() . '.');
        }

        return $result;
    }

    /** OR has the lowest precedence and skips evaluation after the first true operand. */
    private function expression(bool $run, int $depth): float
    {
        if ($depth > self::MAX_DEPTH) {
            throw new RuntimeException('Công thức lồng quá 32 cấp.');
        }
        $value = $this->conjunction($run, $depth);
        while (!$this->arithmeticOnly && strtoupper($this->peek() ?? '') === 'OR') {
            $this->position++;
            $right = $this->conjunction($run && !$value, $depth);
            $value = (float)($value || $right);
        }

        return $value;
    }

    /** AND short-circuits on the first false operand. */
    private function conjunction(bool $run, int $depth): float
    {
        $value = $this->condition($run, $depth);
        while (!$this->arithmeticOnly && strtoupper($this->peek() ?? '') === 'AND') {
            $this->position++;
            $right = $this->condition($run && (bool)$value, $depth);
            $value = (float)($value && $right);
        }

        return $value;
    }

    /** NOT binds to a comparison. Comparisons return numeric flags. */
    private function condition(bool $run, int $depth): float
    {
        if ($depth > self::MAX_DEPTH) {
            throw new RuntimeException('Công thức lồng quá 32 cấp.');
        }
        if (!$this->arithmeticOnly && strtoupper($this->peek() ?? '') === 'NOT') {
            $this->position++;

            return (float)!$this->condition($run, $depth + 1);
        }
        $left = $this->sum($run, $depth);
        $operator = $this->peek();
        if ($this->arithmeticOnly || !in_array($operator, ['>', '<', '>=', '<=', '==', '!='], true)) {
            return $left;
        }
        $this->position++;
        $right = $this->sum($run, $depth);

        return (float)match ($operator) {
            '>' => $left > $right,
            '<' => $left < $right,
            '>=' => $left >= $right,
            '<=' => $left <= $right,
            '==' => $left === $right,
            '!=' => $left !== $right,
        };
    }

    /** Parse additions and subtractions from left to right. */
    private function sum(bool $run, int $depth): float
    {
        $value = $this->term($run, $depth);
        while (in_array($this->peek(), ['+', '-'], true)) {
            $operator = $this->tokens[$this->position++];
            $right = $this->term($run, $depth);
            $value = $this->finite($operator === '+' ? $value + $right : $value - $right);
        }

        return $value;
    }

    /** Apply multiplication and division before addition. */
    private function term(bool $run, int $depth): float
    {
        $value = $this->factor($run, $depth);
        while (in_array($this->peek(), ['*', '/'], true)) {
            $operator = $this->tokens[$this->position++];
            $right = $this->factor($run, $depth);
            if (!$run) {
                continue;
            }
            if ($operator === '/' && $right === 0.0) {
                throw new RuntimeException('Không thể thực hiện phép chia cho 0.');
            }
            $value = $this->finite($operator === '*' ? $value * $right : $value / $right);
        }

        return $value;
    }

    /** Read a unary operator, nested expression, number, variable or function. */
    private function factor(bool $run, int $depth): float
    {
        if ($depth > self::MAX_DEPTH) {
            throw new RuntimeException('Công thức lồng quá 32 cấp.');
        }
        $token = $this->tokens[$this->position++] ?? '';
        if ($token === '+' || $token === '-') {
            $value = $this->factor($run, $depth + 1);

            return $token === '-' ? -$value : $value;
        }
        if ($token === '(') {
            $value = $this->expression($run, $depth + 1);
            $this->close();

            return $value;
        }
        if (is_numeric($token)) {
            return $run ? $this->finite((float)$token) : 0.0;
        }
        if (!preg_match('/^(?:[A-Za-z_]\w*|\[[A-Za-z_]\w*\])$/D', $token)) {
            throw new RuntimeException('Thiếu số, biến hoặc biểu thức hợp lệ.');
        }
        if ($this->peek() === '(') {
            return $this->call(strtoupper($token), $run, $depth + 1);
        }
        $name = trim($token, '[]');
        if (!array_key_exists($name, $this->variables)) {
            throw new RuntimeException("Biến $name không được hỗ trợ trong công thức này.");
        }
        $this->used[$name] = true;
        if (!$run) {
            return 0.0;
        }
        $value = $this->variables[$name];
        if (!is_bool($value) && !is_numeric($value)) {
            throw new RuntimeException("Biến $name thiếu giá trị hoặc không phải số.");
        }

        return $this->finite((float)$value);
    }

    /** Check the whitelist and arity before returning a function result. */
    private function call(string $name, bool $run, int $depth): float
    {
        if ($this->arithmeticOnly || !array_key_exists($name, self::FUNCTIONS)) {
            throw new RuntimeException("Hàm $name không được hỗ trợ trong công thức này.");
        }
        $this->position++;
        $args = [];
        if ($this->peek() !== ')') {
            do {
                $active = $run;
                if ($name === 'IF' && $args !== []) {
                    $active = $run && ((count($args) === 1) === (bool)$args[0]);
                }
                $args[] = $this->expression($active, $depth);
                if ($this->peek() !== ',') {
                    break;
                }
                $this->position++;
            } while (true);
        }
        $this->close();
        $arity = self::FUNCTIONS[$name];
        if ($arity === null && count($args) < 2) {
            throw new RuntimeException("Hàm $name yêu cầu ít nhất 2 tham số.");
        }
        if ($arity !== null && count($args) !== $arity) {
            throw new RuntimeException("Hàm $name yêu cầu đúng $arity tham số.");
        }
        if (!$run) {
            return 0.0;
        }
        if ($name === 'ROUND' && (abs($args[1]) > 15 || floor($args[1]) !== $args[1])) {
            throw new RuntimeException('Độ chính xác ROUND phải là số nguyên từ -15 đến 15.');
        }

        return $this->finite(match ($name) {
            'IF' => $args[0] ? $args[1] : $args[2],
            'MIN' => min($args),
            'MAX' => max($args),
            'ROUND' => round($args[0], (int)$args[1]),
            'CEIL' => ceil($args[0]),
            'FLOOR' => floor($args[0]),
            'ABS' => abs($args[0]),
        });
    }

    /** Reject numeric overflow before it can affect a comparison. */
    private function finite(float $value): float
    {
        if (!is_finite($value)) {
            throw new RuntimeException('Kết quả công thức vượt phạm vi số hữu hạn.');
        }

        return $value;
    }

    /** Require a matching closing parenthesis. */
    private function close(): void
    {
        if ($this->peek() !== ')') {
            throw new RuntimeException('Công thức thiếu dấu đóng ngoặc.');
        }
        $this->position++;
    }

    /** Read the next token without advancing. */
    private function peek(): ?string
    {
        return $this->tokens[$this->position] ?? null;
    }
}
