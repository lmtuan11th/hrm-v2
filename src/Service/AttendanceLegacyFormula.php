<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/**
 * Biểu thức số học AN TOÀN cho StdWorkDay:
 * - toán tử + - * /, ngoặc, số thực, CountDay/CountHoliday/CountSat/CountSun.
 * - không eval(), không thực thi PHP, không đoán hàm RedCalcEngine chưa có source.
 */
final class AttendanceLegacyFormula
{
    private array $tokens = [];
    private int $position = 0;
    private array $variables = [];

    public function evaluate(string $expression, array $variables): float
    {
        $expression = trim($expression);
        if ($expression === '') {
            throw new RuntimeException('Thiếu biểu thức StdWorkDay.');
        }
        $this->tokens = [];
        $this->position = 0;
        $this->variables = $variables;
        preg_match_all('/\G\s*(\d+(?:\.\d+)?|[A-Za-z_][A-Za-z_0-9]*|[()+\-*\/])/', $expression, $found, PREG_OFFSET_CAPTURE);
        $length = 0;
        foreach ($found[0] as $index => $part) {
            if ($part[1] !== $length) {
                throw new RuntimeException('Biểu thức StdWorkDay có cú pháp hoặc hàm chưa hỗ trợ.');
            }
            $length += strlen($part[0]);
            $this->tokens[] = $found[1][$index][0];
        }
        if (trim(substr($expression, $length)) !== '') {
            throw new RuntimeException('Biểu thức StdWorkDay chứa ký tự hoặc hàm chưa hỗ trợ.');
        }
        $value = $this->parseExpression();
        if ($this->position !== count($this->tokens) || !is_finite($value)) {
            throw new RuntimeException('Biểu thức StdWorkDay không hợp lệ.');
        }
        return $value;
    }

    private function parseExpression(): float
    {
        $value = $this->parseTerm();
        while (in_array($this->peek(), ['+', '-'], true)) {
            $operator = $this->next();
            $rhs = $this->parseTerm();
            $value = $operator === '+' ? $value + $rhs : $value - $rhs;
        }
        return $value;
    }

    private function parseTerm(): float
    {
        $value = $this->parseFactor();
        while (in_array($this->peek(), ['*', '/'], true)) {
            $operator = $this->next();
            $rhs = $this->parseFactor();
            if ($operator === '/' && $rhs == 0.0) {
                throw new RuntimeException('StdWorkDay chia cho 0.');
            }
            $value = $operator === '*' ? $value * $rhs : $value / $rhs;
        }
        return $value;
    }

    private function parseFactor(): float
    {
        $token = $this->next();
        if ($token === '+') {
            return $this->parseFactor();
        }
        if ($token === '-') {
            return -$this->parseFactor();
        }
        if ($token === '(') {
            $result = $this->parseExpression();
            if ($this->next() !== ')') {
                throw new RuntimeException('StdWorkDay thiếu dấu đóng ngoặc.');
            }
            return $result;
        }
        if ($token !== null && is_numeric($token)) {
            return (float)$token;
        }
        if ($token !== null && array_key_exists($token, $this->variables)) {
            return (float)$this->variables[$token];
        }
        throw new RuntimeException('Biến/hàm StdWorkDay chưa hỗ trợ: ' . ($token ?? '[trống]'));
    }

    private function peek(): ?string
    {
        return $this->tokens[$this->position] ?? null;
    }

    private function next(): ?string
    {
        return $this->tokens[$this->position++] ?? null;
    }
}
