<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Payroll;

use App\Service\Payroll\PayrollInsuranceService;
use App\Service\Payroll\PayrollPolicyRules;
use App\Service\Payroll\PayrollTaxService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** All amounts, thresholds and rates are synthetic and isolated from application configuration. */
final class PayrollPhase06ServiceTest extends TestCase
{
    private const TAX = [
        'currency_id' => 1, 'precision' => 4, 'method' => 'Progressive', 'residency' => 'Resident',
        'contract_types' => [1], 'personal' => '0', 'dependent' => '0', 'eligible_insurance' => [],
        'income' => ['E' => 'taxable'], 'deductions' => [], 'gross' => 'G', 'total' => 'D', 'net' => 'N',
        'brackets' => [['upper' => '10', 'rate' => '10'], ['upper' => '20', 'rate' => '20'],
            ['upper' => null, 'rate' => '30']],
        'rate' => null, 'threshold' => '0',
    ];
    private const SI = [
        'currency_id' => 1, 'employee_rate' => '10', 'employer_rate' => '20',
        'floor' => '100', 'cap' => '1000', 'precision' => 2,
    ];

    private function tax(string $amount, array $override = [], int $dependants = 0): array
    {
        $rules = PayrollPolicyRules::policy('Tax', json_encode($override + self::TAX));

        return (new PayrollTaxService())->calculate($rules, ['E' => $amount], [], $dependants, '0');
    }

    public function testProgressiveBandBoundariesAndRounding(): void
    {
        foreach (['0' => '0', '10' => '1', '10.001' => '1.0002', '20' => '3', '21' => '3.3'] as $income => $tax) {
            $result = $this->tax((string)$income);
            self::assertSame($tax, $result['values']['PersonalIncomeTax']);
        }
        self::assertCount(1, $this->tax('10')['bands']);
        self::assertCount(2, $this->tax('20')['bands']);
        self::assertCount(3, $this->tax('21')['bands']);
        self::assertSame('0.0001', $this->tax('0.0005')['values']['PersonalIncomeTax']);
        self::assertSame('1000000000000000', $this->tax('9999999999999999.9999', [
            'method' => 'Flat', 'rate' => '10', 'brackets' => [],
        ])['values']['PersonalIncomeTax']);
    }

    public function testFlatExemptAndNoWithholding(): void
    {
        $flat = ['method' => 'Flat', 'brackets' => [], 'threshold' => '20', 'rate' => '15'];
        self::assertSame('0', $this->tax('19', $flat)['values']['PersonalIncomeTax']);
        self::assertSame('3', $this->tax('20', $flat)['values']['PersonalIncomeTax']);
        $none = ['method' => 'None', 'brackets' => [], 'rate' => null];
        self::assertSame('0', $this->tax('100', $none)['values']['PersonalIncomeTax']);
        self::assertSame('0', $this->tax('100', ['income' => ['E' => 'exempt']])['values']['TaxableIncome']);
        $tax = $this->tax('100', ['personal' => '80', 'dependent' => '30'], 1);
        self::assertSame('0', $tax['values']['TaxableAssessableIncome']);
        self::assertSame('30', $tax['values']['DependentDeduction']);
    }

    public function testInsuranceBoundsAndExplicitNonParticipation(): void
    {
        $context = [
            'date_from' => '2026-02-01', 'date_to' => '2026-02-28', 'variables' => ['UnPaidLeaveHours' => '0'],
            'insurance_periods' => [['from' => '2026-02-01', 'to' => '2026-02-28', 'amount' => '1', 'currency_id' => 1]],
        ];
        $profile = ['social_insured' => 1, 'health_insured' => 0, 'unemployment_insured' => 0];
        $conditions = ['maternity' => false, 'reason' => '', 'basis_date' => null,
            'insurance' => ['SI' => true, 'HI' => false, 'UI' => false]];
        $service = new PayrollInsuranceService();
        $policies = ['SI' => ['id' => 1, 'rules' => self::SI]];
        $output = $service->calculate($context, $profile, $conditions, $policies);
        self::assertSame('10', $output['values']['EmployeeInsuranceTotal']);
        self::assertSame('20', $output['values']['EmployerInsuranceTotal']);
        $context['insurance_periods'][0]['amount'] = '2000';
        $output = $service->calculate($context, $profile, $conditions, $policies);
        self::assertSame('100', $output['values']['EmployeeInsuranceTotal']);
        $context['insurance_periods'] = [];
        $profile['social_insured'] = 0;
        $conditions['insurance']['SI'] = false;
        self::assertSame('0', $service->calculate($context, $profile, $conditions, [])['values']['EmployeeInsuranceTotal']);
        $profile['social_insured'] = 1;
        $conditions['insurance']['SI'] = true;
        $this->expectException(InvalidArgumentException::class);
        $service->calculate($context, $profile, $conditions, $policies);
    }

    public function testRejectsIncompleteOrAmbiguousPolicyValues(): void
    {
        foreach ([['floor' => '1001'], ['cap' => 1.5], ['employee_rate' => '101'], ['precision' => 5]] as $override) {
            try {
                PayrollPolicyRules::policy('SI', json_encode($override + self::SI));
                self::fail('Invalid insurance policy was accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertNotEmpty($error->getMessage());
            }
        }
        $this->expectException(InvalidArgumentException::class);
        $this->tax('10', ['brackets' => [['upper' => '10', 'rate' => '1'], ['upper' => '10', 'rate' => '2']]]);
    }
}
