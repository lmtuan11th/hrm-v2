<?php

declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AttendanceFormulaRegistry;
use App\Service\AttendanceLegacyFormula;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AttendanceFormulaTest extends TestCase
{
    public function testExpressions(): void
    {
        $parser = new AttendanceLegacyFormula();
        $values = ['CountDay' => 30, 'CountSat' => 4, 'CountSun' => 4, 'LateMin' => 25, 'Missing' => null];
        foreach ([
            'CountDay - CountSun' => 26,
            'CountDay - CountSat - CountSun' => 22,
            'LateMin / 60' => 25 / 60,
            'LateMin * 2' => 50,
            '(CountDay - CountSun) / 2' => 13,
            'IF(1 > 0, 10, 20)' => 10,
            'IF(1 < 0, 10, 20)' => 20,
            'IF(0 == 0, 1, 0)' => 1,
            'IF(1 == 1, 10, 1 / 0)' => 10,
            'IF([LateMin] > 30, 0, IF(LateMin > 5, 0.5, 1))' => 0.5,
            'MAX(0, 5 - 10)' => 0,
            'MIN(8, 10, 9)' => 8,
            'ROUND(0.9479167, 2)' => 0.95,
            'CEIL(25 / 15) * 15' => 30,
            'FLOOR(25 / 15) * 15' => 15,
            'ABS(-10)' => 10,
            '1 OR 0 AND 0' => 1,
            'NOT 2 + 3 * 4 <= 10 AND 3 != 4' => 1,
            '0 AND 1 / 0' => 0,
            '1 OR Missing' => 1,
            'IF(0, Missing, -(-2))' => 2,
        ] as $expression => $expected) {
            self::assertSame((float)$expected, $parser->evaluate($expression, $values), $expression);
        }
        self::assertSame(['LateMin', 'Missing'], $parser->validate('IF(LateMin >= 0, LateMin, Missing)', $values));
    }

    public static function invalidExpressions(): iterable
    {
        foreach ([
            '1 / 0', 'IF(1, 2, Unknown)', '0 AND BAD(2)', '1 OR IF(1, 2)', 'IF(0, 1+, 3)',
            'LateMin > 0 > 1', 'NULL', '(3', '1)', '[]', '[LateMin', 'LateMin]', 'MIN(1)', 'MAX()',
            'ABS(1,2)', 'ROUND(1,1.5)', 'ROUND(1,16)', 'IF(1,2,3,4)', '1 +', '0 OR', '1=1', '',
            'system("dir")', 'file_get_contents(1)', 'phpinfo()', '1; exit', '$GLOBALS', 'Class::method()',
            'X->value', 'include("x")', 'X[1]', '1e2', '1 /**/ 2', 'X*X',
            str_repeat('(', 33) . '1' . str_repeat(')', 33), str_repeat('-', 33) . '1',
            str_repeat('1+', 256) . '1', str_repeat('1', 1001),
        ] as $expression) {
            yield [$expression, ['X' => 1e200]];
        }
        foreach ([null, [], new \stdClass(), 'abc', INF, NAN] as $value) {
            yield ['X', ['X' => $value]];
        }
    }

    #[DataProvider('invalidExpressions')]
    public function testInvalid(string $expression, array $variables): void
    {
        $this->expectException(RuntimeException::class);
        (new AttendanceLegacyFormula())->evaluate($expression, $variables);
    }

    public function testRegistry(): void
    {
        $registry = new AttendanceFormulaRegistry();
        foreach ($registry->metadata() as $field => $group) {
            $values = array_column($group['variables'], 'example', 'name');
            foreach ($group['samples'] as $sample) {
                self::assertSame($sample['result'], $registry->evaluate($field, $sample['expression'], $values));
            }
            foreach ($group['functions'] as $function) {
                self::assertIsFloat($registry->evaluate($field, $function['example'], []));
            }
        }
        self::assertSame(0.0, $registry->test(
            'paid_work_day_formula',
            'IF(LateMin > 0 OR EarlyMin > 0, 0, BasePaidDays)',
            ['LateMin' => 25, 'EarlyMin' => 0, 'BasePaidDays' => 0.9479167]
        )['result']);
        $this->expectException(RuntimeException::class);
        $registry->validate('late_min_formular', 'IF(LateMin > 0, 1, EarlyMin)');
    }
}
