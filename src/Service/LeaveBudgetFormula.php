<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/** Safe numeric subset of RedCalcEngine, using the existing HRM V2 parser. */
final class LeaveBudgetFormula
{
    /** Evaluate only scalar arithmetic using the existing formula parser. */
    public function evaluate(string $expression, array $variables): float
    {
        $expression = trim($expression);
        if ($expression === '') {
            throw new RuntimeException('Chưa cấu hình công thức phép năm.');
        }
        if (strlen($expression) > 1000 || preg_match('/\bAddinLastYear\b/i', $expression)) {
            throw new RuntimeException('Công thức phép năm không hợp lệ hoặc cộng phép chuyển năm trước.');
        }
        // Legacy syntax [Budget], [MonthSeniority], etc.
        $expression = preg_replace('/\[([A-Za-z_][A-Za-z_0-9]*)\]/', '$1', $expression);
        $numeric = [];
        foreach ($variables as $name => $value) {
            if (in_array($name, ['Position', 'JobTitle'], true)) {
                continue;
            }
            if (is_bool($value)) {
                $numeric[$name] = (int)$value;
            } elseif (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
                $numeric[$name] = (float)$value;
            }
        }
        // Deliberately reject date/string functions, comparisons and IF until their
        // RedCalcEngine semantics and the actual saved expressions are confirmed.
        try {
            $result = (new AttendanceLegacyFormula(arithmeticOnly: true))->evaluate($expression, $numeric);
        } catch (RuntimeException $e) {
            throw new RuntimeException('Công thức phép năm chưa được hỗ trợ: ' . $e->getMessage(), 0, $e);
        }
        if (!is_finite($result) || $result < 0 || $result >= 100000000) {
            throw new RuntimeException('Kết quả công thức phép năm ngoài phạm vi hợp lệ.');
        }

        return $result;
    }
}
