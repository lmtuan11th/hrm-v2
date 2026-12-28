<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Payroll;

use App\Exception\ApiProblemException;
use App\Service\Payroll\PayrollResultService;
use PHPUnit\Framework\TestCase;

final class PayrollResultServiceTest extends TestCase
{
    public function testMixedValuesAreLosslessAndOnlyMarkedResultsReachTheHeader(): void
    {
        $values = ['A' => '9999999999999999.9999', 'B' => '0', 'C' => false, 'D' => '', 'E' => '2026-12-31'];
        $steps = [];
        foreach ($values as $code => $value) {
            $steps[] = ['code' => $code, 'result' => $value, 'save' => $code !== 'E'];
        }
        $projected = PayrollResultService::project($steps);
        $values['C'] = '0';
        self::assertSame($values, array_column($projected['items'], 'value', 'element'));
        self::assertSame(array_slice($values, 0, 4), $projected['master']);
    }

    public function testRejectsNullAndOverflowBeforeAnyWrite(): void
    {
        foreach ([null, str_repeat('đ', 101)] as $value) {
            try {
                PayrollResultService::project([['code' => 'A', 'result' => $value, 'save' => false]]);
                self::fail('Expected storage validation.');
            } catch (ApiProblemException $error) {
                self::assertStringContainsString('A:', $error->getMessage());
            }
        }
        $this->expectException(ApiProblemException::class);
        PayrollResultService::project([['code' => str_repeat('A', 51), 'result' => '0', 'save' => true]]);
    }

    public function testMasterLimitDoesNotLimitDetail(): void
    {
        $steps = [];
        foreach (range(1, 201) as $i) {
            $steps[] = ['code' => "N$i", 'result' => '0', 'save' => $i <= 30];
        }
        $projected = PayrollResultService::project($steps);
        self::assertCount(30, $projected['master']);
        self::assertCount(201, $projected['items']);
        $steps[30]['save'] = true;
        $this->expectException(ApiProblemException::class);
        $this->expectExceptionMessage('30');
        PayrollResultService::project($steps);
    }
}
