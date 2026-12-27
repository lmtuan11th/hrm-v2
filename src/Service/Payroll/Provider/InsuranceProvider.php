<?php
declare(strict_types=1);

namespace App\Service\Payroll\Provider;

/** Read the insurance portion of the shared salary history snapshot. */
final class InsuranceProvider
{
    /** Preserve changes within the month and expose the last effective amount and raw rate. */
    public function populate(array &$context, array $periods): void
    {
        $context['insurance_periods'] = [];
        foreach ($periods as $period) {
            $row = $period['insurance_salary'];
            $id = $row['id'] ?? null;
            $last = array_key_last($context['insurance_periods']);
            if ($last !== null && $context['insurance_periods'][$last]['id'] === $id) {
                $context['insurance_periods'][$last]['to'] = $period['to'];
                continue;
            }
            $context['insurance_periods'][] = [
                'id' => $id, 'from' => $period['from'], 'to' => $period['to'],
                'amount' => $row['insurance_salary'] ?? null, 'rate' => $row['insurance_rate'] ?? null,
                'currency_id' => $row['ins_sal_currency_id'] ?? null,
            ];
        }
        $latest = $periods[array_key_last($periods)]['insurance_salary'];
        if ($latest === null) {
            $context['warnings'][] = 'Chưa cấu hình mức lương bảo hiểm cuối kỳ.';

            return;
        }
        $context['variables']['SalaryInsurance'] = $latest['insurance_salary'];
        $context['variables']['InsuranceRate'] = $latest['insurance_rate'];
        $context['currency_ids']['SalaryInsurance'] = $latest['ins_sal_currency_id'];
    }
}
