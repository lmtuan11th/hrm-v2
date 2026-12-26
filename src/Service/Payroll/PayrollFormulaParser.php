<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Parse a bounded expression into a typed tree without evaluating either branch. */
final class PayrollFormulaParser
{
    private const PRECEDENCE = [
        'OR' => 1, 'AND' => 2,
        '==' => 3, '!=' => 3, '<' => 3, '<=' => 3, '>' => 3, '>=' => 3,
        '+' => 4, '-' => 4, '*' => 5, '/' => 5,
    ];
    private const ARITY = [
        'IF' => [3, 3], 'ROUND' => [1, 2], 'MIN' => [2, 32], 'MAX' => [2, 32],
        'ABS' => [1, 1], 'CEIL' => [1, 1], 'FLOOR' => [1, 1],
    ];
    private const TOKEN = '/\G\s*(\d+(?:\.\d+)?|\[[A-Za-z_][A-Za-z0-9_]*\]|[A-Za-z_][A-Za-z0-9_]*'
        . '|"(?:[^"]|"")*"|\'(?:[^\']|\'\')*\'|>=|<=|==|!=|[(),+\-*\/<>])/u';

    private array $tokens = [];
    private int $position = 0;
    private array $used = [];

    /** Resolve indexed names on demand, without scanning or replacing expression substrings. */
    public function __construct(private readonly ?PayrollFormulaRegistry $registry = null)
    {
    }

    /** Return the reserved names for the configuration validator. */
    public static function reserved(string $name): bool
    {
        $name = strtoupper($name);

        return isset(self::ARITY[$name]) || in_array($name, ['AND', 'OR', 'NOT', 'TRUE', 'FALSE', 'NULL'], true);
    }

    /** Parse a single expression with exact, case-sensitive variable names. */
    public function parse(string $expression, array $types): array
    {
        $expression = trim($expression);
        if ($expression === '' || mb_strlen($expression) > 1000 || !mb_check_encoding($expression, 'UTF-8')) {
            throw new InvalidArgumentException('Công thức phải có từ 1 đến 1.000 ký tự hợp lệ.');
        }
        $this->position = 0;
        $this->used = [];
        $this->tokens = [];
        $length = strlen($expression);
        for ($offset = 0; $offset < $length; $offset += strlen($match[0])) {
            if (!preg_match(self::TOKEN, $expression, $match, 0, $offset)) {
                throw new InvalidArgumentException('Ký tự không hợp lệ tại vị trí ' . ($offset + 1) . '.');
            }
            $this->tokens[] = $match[1];
            if (count($this->tokens) > 512) {
                throw new InvalidArgumentException('Công thức vượt quá 512 thành phần.');
            }
        }
        $tree = $this->expression($types, 1, 1);
        if ($this->peek() !== null) {
            throw new InvalidArgumentException('Thành phần dư tại vị trí ' . ($this->position + 1) . '.');
        }

        return ['tree' => $tree, 'type' => $tree['type'], 'variables' => array_keys($this->used)];
    }

    /** Parse left-associative binary operators by precedence. */
    private function expression(array $types, int $minimum, int $depth): array
    {
        if ($depth > 32) {
            throw new InvalidArgumentException('Công thức vượt quá độ sâu 32.');
        }
        $left = $this->operand($types, $depth);
        while (($priority = self::PRECEDENCE[strtoupper($this->peek() ?? '')] ?? 0) >= $minimum) {
            $op = strtoupper($this->tokens[$this->position++]);
            $right = $this->expression($types, $priority + 1, $depth + 1);
            $type = match ($priority) {
                1, 2 => 'Boolean',
                3 => $left['type'],
                default => 'Number',
            };
            if (
                $left['type'] !== $type || $right['type'] !== $type
                || ($priority === 3 && $type === 'Boolean' && !in_array($op, ['==', '!='], true))
            ) {
                throw new InvalidArgumentException("Toán tử $op không phù hợp với kiểu dữ liệu của hai vế.");
            }
            $left = $this->node($op, $priority <= 3 ? 'Boolean' : 'Number', [$left, $right]);
        }

        return $left;
    }

    /** Recognize literals, identifiers, grouped expressions, unary operations and calls. */
    private function operand(array $types, int $depth): array
    {
        $token = $this->tokens[$this->position++] ?? '';
        $upper = strtoupper($token);
        if ($token === '(') {
            $node = $this->expression($types, 1, $depth + 1);
            $this->close();

            return $node;
        }
        if (in_array($upper, ['+', '-', 'NOT'], true)) {
            $arg = $this->expression($types, 6, $depth + 1);
            $expected = $upper === 'NOT' ? 'Boolean' : 'Number';
            if ($arg['type'] !== $expected) {
                throw new InvalidArgumentException("Toán tử $upper yêu cầu kiểu $expected.");
            }

            return $this->node($upper === 'NOT' ? 'NOT' : 'u' . $upper, $expected, [$arg]);
        }
        if (in_array($upper, ['TRUE', 'FALSE'], true)) {
            return $this->node('literal', 'Boolean', [], $upper === 'TRUE');
        }
        if ($token !== '' && ctype_digit($token[0])) {
            return $this->node('literal', 'Number', [], PayrollDecimal::input($token));
        }
        if (str_starts_with($token, '"') || str_starts_with($token, "'")) {
            $text = str_replace($token[0] . $token[0], $token[0], substr($token, 1, -1));

            return $this->node('literal', 'Text', [], $text);
        }
        if (!preg_match('/\A(?:[A-Za-z_][A-Za-z0-9_]*|\[[A-Za-z_][A-Za-z0-9_]*\])\z/', $token)) {
            throw new InvalidArgumentException('Thiếu giá trị hoặc biến tại vị trí ' . $this->position . '.');
        }
        if ($this->peek() === '(' && $token[0] !== '[') {
            return $this->call($upper, $types, $depth);
        }
        $name = trim($token, '[]');
        $type = $types[$name] ?? $this->registry?->variable($name)['type'] ?? null;
        if ($type === null || self::reserved($name)) {
            throw new InvalidArgumentException("Biến hoặc mã công thức không tồn tại: $name.");
        }
        $this->used[$name] = true;

        return $this->node('variable', $type, [], $name);
    }

    /** Validate all arguments, including both branches of IF. */
    private function call(string $name, array $types, int $depth): array
    {
        if (!isset(self::ARITY[$name])) {
            throw new InvalidArgumentException("Hàm $name chưa được hỗ trợ.");
        }
        $this->position++;
        $args = [];
        if ($this->peek() !== ')') {
            do {
                $args[] = $this->expression($types, 1, $depth + 1);
                if ($this->peek() !== ',') {
                    break;
                }
                $this->position++;
            } while (true);
        }
        $this->close();
        [$min, $max] = self::ARITY[$name];
        if (count($args) < $min || count($args) > $max) {
            throw new InvalidArgumentException("Số đối số của hàm $name không hợp lệ.");
        }
        if ($name === 'IF') {
            if ($args[0]['type'] !== 'Boolean' || $args[1]['type'] !== $args[2]['type']) {
                throw new InvalidArgumentException('IF cần điều kiện Boolean và hai nhánh cùng kiểu.');
            }

            return $this->node($name, $args[1]['type'], $args);
        }
        foreach ($args as $arg) {
            if ($arg['type'] !== 'Number') {
                throw new InvalidArgumentException("Hàm $name chỉ nhận đối số kiểu Number.");
            }
        }

        return $this->node($name, 'Number', $args);
    }

    /** Bound the tree as well as the parser stack, including long chains of operators. */
    private function node(string $op, string $type, array $args = [], mixed $value = null): array
    {
        $depth = $args ? max(array_column($args, 'depth')) + 1 : 1;
        if ($depth > 32) {
            throw new InvalidArgumentException('Công thức vượt quá độ sâu 32.');
        }

        return compact('op', 'type', 'args', 'value', 'depth');
    }

    /** Consume a closing parenthesis. */
    private function close(): void
    {
        if ($this->peek() !== ')') {
            throw new InvalidArgumentException('Thiếu dấu đóng ngoặc.');
        }
        $this->position++;
    }

    /** Look ahead without consuming the token. */
    private function peek(): ?string
    {
        return $this->tokens[$this->position] ?? null;
    }
}
