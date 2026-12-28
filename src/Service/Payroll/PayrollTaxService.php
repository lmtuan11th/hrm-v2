<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Compute employee withholding from classified earnings and independently confirmed deductions. */
final class PayrollTaxService
{
    /** Return a trace of the exact bands used and the employee-only insurance reduction. */
    public function calculate(array $rules, array $earnings, array $insurance, int $dependants, string $other): array
    {
        if ($dependants < 0) {
            throw new InvalidArgumentException('Số người phụ thuộc không hợp lệ.');
        }
        $taxable = $exempt = $deductible = '0';
        $income = [];
        foreach ($rules['income'] as $code => $classification) {
            $amount = PayrollPolicyRules::amount($earnings[$code] ?? null);
            $free = match ($classification) {
                'exempt' => $amount,
                'taxable' => '0',
                default => bccomp($amount, $classification['limit'], 4) < 0 ? $amount : $classification['limit'],
            };
            $income[$code] = ['amount' => $amount, 'exempt' => $free];
            $exempt = bcadd($exempt, $free, 4);
            $taxable = bcadd($taxable, bcsub($amount, $free, 4), 4);
        }
        foreach ($rules['eligible_insurance'] as $kind) {
            $code = PayrollInsuranceService::ELEMENTS[$kind][0];
            $deductible = bcadd($deductible, PayrollPolicyRules::amount($insurance[$code] ?? null), 4);
        }
        $personal = $rules['personal'];
        $dependent = bcmul($rules['dependent'], (string)$dependants, 4);
        $base = $taxable;
        foreach ([$personal, $dependent, $deductible, PayrollPolicyRules::amount($other)] as $reduction) {
            $base = bcsub($base, $reduction, 4);
        }
        if (bccomp($base, '0', 4) <= 0) {
            $base = '0';
        }
        $bands = [];
        $tax = '0';
        if ($rules['method'] !== 'None' && bccomp($base, $rules['threshold'], 4) >= 0) {
            $brackets = $rules['method'] === 'Flat'
                ? [['upper' => null, 'rate' => $rules['rate']]] : $rules['brackets'];
            $lower = '0';
            foreach ($brackets as $band) {
                if (bccomp($base, $lower, 4) <= 0) {
                    break;
                }
                $upper = $band['upper'];
                $end = $upper === null || bccomp($base, $upper, 4) < 0 ? $base : $upper;
                $portion = bcsub($end, $lower, 4);
                $value = bcdiv(bcmul($portion, $band['rate'], 12), '100', 12);
                $bands[] = [
                    'lower' => $lower, 'upper' => $upper, 'rate' => $band['rate'],
                    'amount' => PayrollDecimal::normalize($portion), 'tax' => PayrollDecimal::normalize($value),
                ];
                $tax = bcadd($tax, $value, 12);
                $lower = $end;
            }
        }
        $values = [
            'TaxableIncome' => $taxable, 'TaxExemptIncome' => $exempt, 'PersonalDeduction' => $personal,
            'DependantCount' => (string)$dependants, 'DependentDeduction' => $dependent,
            'TaxDeductibleInsurance' => $deductible, 'OtherTaxDeductions' => $other,
            'TaxableAssessableIncome' => $base,
            'PersonalIncomeTax' => PayrollDecimal::round($tax, (string)$rules['precision']),
        ];

        return ['values' => array_map(PayrollDecimal::normalize(...), $values), 'income' => $income, 'bands' => $bands];
    }
}
