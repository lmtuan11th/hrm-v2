<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Payroll\PayrollFormulaEngine;
use App\Service\Payroll\PayrollFormulaRegistry;
use App\Service\Payroll\PayrollFormulaService;
use App\Service\Payroll\PayrollFormulaValidator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PayrollFormulaTest extends TestCase
{
    public static function expressions(): array
    {
        return [
            ['1 + 2 * 3', '7'],
            ['(1 + 2) * 3', '9'],
            ['1.1 + 2.2 - 3.3', '0'],
            ['9999999999999999.9999 - 0.0001', '9999999999999999.9998'],
            ['ROUND(15000000 / 27 * 20, 0)', '11111111'],
            ['ROUND(-2.5, 0)', '-3'],
            ['ROUND(2.345, 2)', '2.35'],
            ['ROUND(-0.00005, 4)', '-0.0001'],
            ['ROUND(1 / 3 * 3, 4)', '1'],
            ['1 / 6', '0.1667'],
            ['IF(TRUE, IF(FALSE, 3, 5), 1/0)', '5'],
            ['IF(FALSE, 1/0, 7)', '7'],
            ['FALSE AND 1/0 > 0', false],
            ['TRUE OR 1/0 > 0', true],
            ['NOT (1 == 2) AND 3 >= 3 OR FALSE', true],
            ['MIN(1, 2, -3) + MAX(4, 5) + ABS(-1)', '3'],
            ['CEIL(-1.1) + FLOOR(-1.1)', '-3'],
            ['CEIL(1.1) + FLOOR(1.1)', '3'],
            ['"A" != "B" AND "09" < "10"', true],
            ['IF(TRUE, "NV01", "NV02")', 'NV01'],
        ];
    }

    #[DataProvider('expressions')]
    public function testTypedArithmeticAndShortCircuit(string $expression, string|bool $expected): void
    {
        $engine = new PayrollFormulaEngine();
        self::assertSame($expected, $engine->evaluate($engine->compile($expression, []), []));
    }

    public function testExactVariablesAndTypedSamples(): void
    {
        $engine = new PayrollFormulaEngine();
        $types = ['A' => 'Number', 'A2' => 'Number', 'B' => 'Boolean', 'D' => 'Date', 'S' => 'Text'];
        $plan = $engine->compile('IF(B, [A] + A2, 0)', $types);
        self::assertSame(['B', 'A', 'A2'], $plan['variables']);
        self::assertSame('7.5', $engine->evaluate($plan, ['B' => true, 'A' => '2.5', 'A2' => '5']));
        self::assertSame('0', $engine->evaluate($plan, ['B' => false]));
        self::assertSame('2028-02-29', $engine->evaluate($engine->compile('[D]', $types), ['D' => '2028-02-29']));
        self::assertSame('001', $engine->evaluate($engine->compile('[S]', $types), ['S' => '001']));
        self::assertFalse($engine->evaluate($engine->compile('B', $types), ['B' => false]));
        foreach ([['A', null], ['A', '1e3'], ['A', 1.5], ['B', 1], ['S', 0], ['D', '2027-02-29']] as [$key, $value]) {
            try {
                $engine->evaluate($engine->compile($key, $types), [$key => $value]);
                self::fail('Chấp nhận dữ liệu sai kiểu.');
            } catch (InvalidArgumentException $e) {
                self::assertNotEmpty($e->getMessage());
            }
        }
    }

    public static function invalidExpressions(): array
    {
        return array_map(static fn(string $value): array => [$value], [
            '', '1 +', '(1 + 2', '1 = 1', '1 + "3"', 'TRUE + 1', 'IF(1, 2, 3)', 'IF(TRUE, 1, "a")',
            'IF(FALSE, Unknown, 2)', 'IF(TRUE, 1, 2+)', '1/0', 'ROUND(2, -1)', 'ABS(1, 2)', 'NULL',
            '9999999999999999.9999 + 0.0001', '10000000000000000', '10 * 9999999999999999',
            'eval("a")', 'system("a")', 'file_get_contents("a")', 'SELECT * FROM a', '1; DELETE',
            '1 + [X', 'X]', 'BasicSalaryNew2', str_repeat('(', 33) . '1' . str_repeat(')', 33),
            str_repeat('1+', 300) . '1', str_repeat('1', 1001),
        ]);
    }

    #[DataProvider('invalidExpressions')]
    public function testRejectInvalidFormula(string $expression): void
    {
        $engine = new PayrollFormulaEngine();
        $this->expectException(InvalidArgumentException::class);
        $engine->evaluate($engine->compile($expression, ['BasicSalaryNew' => 'Number']), []);
    }

    private function row(string $code, string $formula, int $order, ?int $group = null): array
    {
        return [
            'code' => $code, 'formula' => $formula, 'order_no' => $order, 'formula_type' => 'Number',
            'is_all_payroll_group' => $group === null, 'payroll_group_id' => $group,
        ];
    }

    public function testScopesOrderingAndPreviousValues(): void
    {
        $service = new PayrollFormulaService(new PayrollFormulaRegistry());
        $rows = [
            $this->row('TONG', 'LUONG_CONG + [PC_DT]', 40, 1),
            $this->row('LUONG_CONG', 'IF(StdWorkDay > 0, ROUND(LUONG_CB/StdWorkDay*PaidWorkDay,0),0)', 20)
                + ['is_save_payroll' => 1],
            $this->row('LUONG_CB', '[BasicSalaryNew]', 10),
            $this->row('PC_DT', '100', 30, 1),
            $this->row('PC_DT', '200', 30, 2),
            $this->row('KY_TRUOC', '[LUONG_CONG]', 10, 1) + ['is_get_back' => 1, 'month_get_back' => 2],
            $this->row('DA_XOA', '1', 5) + ['is_deleted' => 1],
        ];
        $service->checkAll($rows);
        $inputs = ['BasicSalaryNew' => '15000000', 'StdWorkDay' => '27', 'PaidWorkDay' => '20'];
        $steps = $service->trial($rows, 1, $inputs + ['previous:2:LUONG_CONG' => '1000000']);
        self::assertSame(['KY_TRUOC', 'LUONG_CB', 'LUONG_CONG', 'PC_DT', 'TONG'], array_column($steps, 'code'));
        self::assertSame(['1000000', '15000000', '11111111', '100', '11111211'], array_column($steps, 'result'));
        self::assertSame(['LUONG_CB', 'LUONG_CONG', 'PC_DT'], array_column($service->trial($rows, 2, $inputs), 'code'));
        self::assertSame(['LUONG_CB', 'LUONG_CONG'], array_column($service->trial($rows, 1, $inputs, 'LUONG_CONG'), 'code'));
        $second = $service->trial($rows, 1, ['StdWorkDay' => '0'] + $inputs, 'TONG');
        self::assertSame('100', $second[3]['result']);
        $failed = $service->trial($rows, 1, ['StdWorkDay' => '27'], 'TONG');
        self::assertSame(['error', 'error', 'ok', 'error'], array_column($failed, 'status'));
        self::assertNull($failed[3]['result']);
        self::assertStringContainsString('LUONG_CONG', $failed[3]['error']);
        self::assertSame('error', $service->trial($rows, 1, [], 'KY_TRUOC')[0]['status']);
    }

    public function testDependencyErrors(): void
    {
        $validator = new PayrollFormulaValidator(new PayrollFormulaRegistry());
        $a = $this->row('A', '1', 10);
        $cases = [
            'A -> B -> A' => [$this->row('A', 'B', 10), $this->row('B', 'A', 20)],
            'A -> A' => [$this->row('A', 'A', 10)],
            'thứ tự' => [$a, $this->row('B', 'A', 10)],
            'nhỏ hơn' => [$a, $this->row('B', 'A', 5)],
            'không tồn tại' => [$a, $this->row('B', 'UNKNOWN', 20)],
            'Trùng mã' => [$a, $this->row('a', '2', 20, 1)],
            'trùng biến' => [$this->row('PaidWorkDay', '1', 10)],
            'từ khóa' => [$this->row('IF', '1', 10)],
            'trả Boolean' => [$this->row('A', 'TRUE', 10)],
            'bật lưu' => [$a, $this->row('B', 'A', 20) + ['is_get_back' => 1, 'month_get_back' => 1]],
            'tháng lùi' => [$a, $this->row('B', 'A', 20) + ['is_get_back' => 1, 'month_get_back' => 0]],
        ];
        foreach ($cases as $expected => $rows) {
            try {
                $validator->validate($rows);
                self::fail('Thiếu lỗi ' . $expected);
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString($expected, $e->getMessage());
            }
        }
    }

    public function testIndexedRegistryAndMetadata(): void
    {
        $registry = new PayrollFormulaRegistry();
        $service = new PayrollFormulaService($registry);
        $metadata = $registry->metadata(7);
        $variables = array_column($metadata['variables'], null, 'name');
        self::assertArrayHasKey('BasicSalary_7', $variables);
        self::assertArrayHasKey('AllowanceValue9Old', $variables);
        self::assertStringContainsString('trực', $variables['PaidWorkDay']['description']);
        self::assertSame('source', $variables['Efficiency']['availability']);
        self::assertSame('future', $variables['GSDMain']['availability']);
        foreach (['ProductSalary', 'ProductQuantity', 'ProductGroupSalary', 'ProductGroupSalary2', 'ProductBonus',
            'Efficiency', 'EfficiencyRequest', 'KPIMonthFinalResult'] as $name) {
            $meta = $variables[$name];
            self::assertSame('Number', $meta['type']);
            self::assertStringContainsString('Ví dụ', $meta['description']);
            self::assertNotEmpty($meta['source']);
            self::assertNotEmpty($meta['unit']);
        }
        self::assertSame('source', $variables['PaidWorkDay']['availability']);
        self::assertSame('sample', $variables['CountDay']['availability']);
        $rows = [$this->row('A', 'BasicSalary_27 + [WorkPaidHours_3]', 1)];
        self::assertSame('108', $service->trial($rows, null, ['BasicSalary_27' => '100', 'WorkPaidHours_3' => '8'])[0]['result']);
    }
}
