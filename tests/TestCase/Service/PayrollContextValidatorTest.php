<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Payroll\PayrollContextValidator;
use App\Service\Payroll\PayrollFormulaRegistry;
use PHPUnit\Framework\TestCase;

final class PayrollContextValidatorTest extends TestCase
{
    public function testOnlyRequiredValidTypedValuesAllowCalculation(): void
    {
        $registry = new PayrollFormulaRegistry();
        $validator = new PayrollContextValidator($registry);
        $initial = [
            'variables' => [
                'PaidWorkDay' => '0.00', 'BasicSalaryNew' => '9999999999999999.9999',
                'EmployeeCode' => '001', 'DOB' => '2026-02-29', 'Gender' => null, 'IsBirth' => false,
            ],
            'attendance' => ['id' => 1], 'warnings' => [], 'errors' => [], 'missing' => [],
            'conflicts' => [], 'currency_ids' => [], 'invalid_allowances' => [],
        ];
        $context = $initial;
        $validator->validate($context, [$registry->variable('PaidWorkDay'), $registry->variable('BasicSalaryNew')]);
        self::assertTrue($context['can_calculate']);
        self::assertSame('0', $context['variables']['PaidWorkDay']);
        self::assertSame('9999999999999999.9999', $context['variables']['BasicSalaryNew']);
        self::assertSame('001', $context['variables']['EmployeeCode']);
        self::assertFalse($context['variables']['IsBirth']);
        self::assertSame('conflict', $context['variable_sources']['DOB']['status']);
        self::assertSame('missing', $context['variable_sources']['Gender']['status']);
        self::assertArrayNotHasKey('DOB', $context['variables']);
        self::assertArrayNotHasKey('Gender', $context['variables']);
        $context = $initial;
        $validator->validate($context, [$registry->variable('DOB')]);
        self::assertFalse($context['can_calculate']);
        self::assertSame('conflict', $context['status']);
        self::assertSame(['DOB'], $context['missing_variables']);
        $context = $initial;
        $context['variables']['BasicSalaryNew'] = 1.25;
        $validator->validate($context, [$registry->variable('BasicSalaryNew')]);
        self::assertSame('conflict', $context['status']);
        self::assertArrayNotHasKey('BasicSalaryNew', $context['variables']);
    }
}
