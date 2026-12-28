<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;

/** Use the existing registry names for both employee and employer contributions. */
final class PayrollInsuranceService
{
    public const ELEMENTS = [
        'SI' => ['EmpSocialInsAmount', 'ComSocialInsAmount', 'MaxInsSocial'],
        'HI' => ['EmpHealthInsAmount', 'ComHealthInsAmount', 'MaxInsHealth'],
        'UI' => ['EmpUnemployAmount', 'ComUnemployAmount', 'MaxInsUnemployment'],
    ];
    public const FLAGS = ['SI' => 'social_insured', 'HI' => 'health_insured', 'UI' => 'unemployment_insured'];
    public const CONTRACT_FLAGS = ['SI' => 'is_social_ins', 'HI' => 'is_health_ins', 'UI' => 'is_un_employ_ins'];

    /** Select the confirmed basis, never fall back to basic salary or the last amount after an in-month change. */
    public function calculate(array $context, array $profile, array $conditions, array $policies): array
    {
        $periods = $context['insurance_periods'];
        $days = $conditions['basis_date'];
        $start = $conditions['coverage']['from'] ?? $context['date_from'];
        $end = $conditions['coverage']['to'] ?? $context['date_to'];
        if (!isset($context['variables']['UnPaidLeaveHours']) && in_array(true, $conditions['insurance'], true)) {
            throw new InvalidArgumentException('Thiếu dữ liệu nghỉ không lương để xác định nghĩa vụ bảo hiểm.');
        }
        $special = count($periods) > 1 || $conditions['maternity'] || ($context['variables']['IsFirstMonth'] ?? 0)
            || ($context['variables']['IsTerminal'] ?? 0)
            || (isset($context['variables']['UnPaidLeaveHours'])
                && bccomp($context['variables']['UnPaidLeaveHours'], '0', 4) > 0);
        if ($special && trim($conditions['reason']) === '') {
            throw new InvalidArgumentException('Cần xác nhận lý do xử lý bảo hiểm trong kỳ đặc biệt.');
        }

        $values = ['EmployeeInsuranceTotal' => '0', 'EmployerInsuranceTotal' => '0'];
        $details = [];
        foreach (self::ELEMENTS as $kind => [$employee, $employer, $cap]) {
            $flag = $profile[self::FLAGS[$kind]] ?? null;
            if (!in_array($flag, [0, 1, '0', '1', false, true], true)) {
                throw new InvalidArgumentException("$kind: Chưa xác nhận trạng thái tham gia.");
            }
            $apply = $conditions['insurance'][$kind];
            if ($apply && !$flag) {
                throw new InvalidArgumentException("$kind: Nghĩa vụ kỳ mâu thuẫn với hồ sơ tham gia.");
            }
            if (!$apply && $flag && trim($conditions['reason']) === '') {
                throw new InvalidArgumentException("$kind: Cần lý do miễn đóng đã xác nhận.");
            }
            $values[$employee] = $values[$employer] = '0';
            $policy = $policies[$kind] ?? null;
            $rules = $policy['rules'] ?? null;
            if (isset($rules['cap'])) {
                $values[$cap] = $rules['cap'];
            }
            $basis = null;
            $day = is_array($days) ? $days[$kind] : $days;
            if ($apply) {
                if ($day !== null && ($day < $start || $day > $end)) {
                    throw new InvalidArgumentException('Ngày chọn lương bảo hiểm ngoài kỳ.');
                }
                $salary = null;
                foreach ($periods as $period) {
                    if ($day === null || ($day >= $period['from'] && $day <= $period['to'])) {
                        $salary = $period;
                    }
                }
                if (!$policy) {
                    throw new InvalidArgumentException("$kind: Thiếu chính sách bảo hiểm có hiệu lực.");
                }
                if (count($periods) > 1 && !$day) {
                    throw new InvalidArgumentException("$kind: Lương bảo hiểm thay đổi, cần chọn ngày căn cứ.");
                }
                if (!isset($salary['amount']) || (int)$salary['currency_id'] !== $rules['currency_id']) {
                    throw new InvalidArgumentException("$kind: Thiếu lương bảo hiểm hoặc sai tiền tệ.");
                }
                $basis = PayrollPolicyRules::amount($salary['amount']);
                if (isset($rules['floor']) && bccomp($basis, $rules['floor'], 4) < 0) {
                    $basis = $rules['floor'];
                }
                if (isset($rules['cap']) && bccomp($basis, $rules['cap'], 4) > 0) {
                    $basis = $rules['cap'];
                }
                foreach ([$employee => 'employee_rate', $employer => 'employer_rate'] as $code => $key) {
                    $amount = bcdiv(bcmul($basis, $rules[$key], 12), '100', 12);
                    $values[$code] = PayrollDecimal::round($amount, (string)$rules['precision']);
                }
            }
            $values['EmployeeInsuranceTotal'] = bcadd($values['EmployeeInsuranceTotal'], $values[$employee], 4);
            $values['EmployerInsuranceTotal'] = bcadd($values['EmployerInsuranceTotal'], $values[$employer], 4);
            $details[$kind] = [
                'policy' => $policy['id'] ?? null, 'basis' => $basis, 'apply' => $apply,
                'employee' => $values[$employee], 'employer' => $values[$employer],
                'rules' => $rules, 'basis_date' => $day,
            ];
        }

        return ['values' => array_map(PayrollDecimal::normalize(...), $values), 'details' => $details];
    }
}
