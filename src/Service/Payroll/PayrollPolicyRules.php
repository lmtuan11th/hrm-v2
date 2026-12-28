<?php
declare(strict_types=1);

namespace App\Service\Payroll;

use InvalidArgumentException;
use JsonException;

/** The same strict contract is used for draft validation, confirmation and payroll execution. */
final class PayrollPolicyRules
{
    public const INSURANCE = ['SI', 'HI', 'UI'];
    public const METHODS = ['Progressive', 'Flat', 'None'];
    public const RESIDENCY = ['Resident', 'NonResident'];
    public const DEDUCTIONS = ['advance', 'recovery', 'other', 'pre_tax', 'employer'];
    public const TOTAL_INPUTS = ['EmployeeInsuranceTotal', 'PersonalIncomeTax', 'SalaryAdvance', 'OtherDeductions'];

    /** Decode a document without accepting floats, implicit defaults or unknown fields. */
    public static function document(string $json): array
    {
        try {
            $data = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidArgumentException('Cấu hình JSON không hợp lệ.');
        }
        if (!is_array($data) || strlen($json) > 32000) {
            throw new InvalidArgumentException('Cấu hình phải là đối tượng hoặc danh sách, tối đa 32.000 byte.');
        }

        return $data;
    }

    /** Validate policy scope and amount units before the policy can be used. */
    public static function policy(string $kind, string $json): array
    {
        $rules = self::document($json);
        if (in_array($kind, self::INSURANCE, true)) {
            self::keys($rules, ['currency_id', 'employee_rate', 'employer_rate', 'floor', 'cap', 'precision']);
            self::rate($rules['employee_rate']);
            self::rate($rules['employer_rate']);
            foreach (['floor', 'cap'] as $field) {
                if ($rules[$field] !== null) {
                    self::amount($rules[$field]);
                }
            }
            if (isset($rules['floor'], $rules['cap']) && bccomp($rules['floor'], $rules['cap'], 4) > 0) {
                throw new InvalidArgumentException('Mức sàn bảo hiểm vượt mức trần.');
            }
        } elseif ($kind === 'Tax') {
            self::tax($rules);
        } else {
            throw new InvalidArgumentException('Loại chính sách không hợp lệ.');
        }
        if (
            !is_int($rules['currency_id']) || $rules['currency_id'] < 1
            || !is_int($rules['precision']) || $rules['precision'] < 0 || $rules['precision'] > 4
        ) {
            throw new InvalidArgumentException('Cần ID tiền tệ và độ chính xác từ 0 đến 4.');
        }

        return $rules;
    }

    /** Require an explicit classification for every component of the configured gross amount. */
    private static function tax(array $rules): void
    {
        $statuses = $rules['contract_statuses'] ?? [];
        if (
            !is_array($statuses) || !array_is_list($statuses)
            || array_filter($statuses, static fn($s) => !is_string($s) || trim($s) === '' || mb_strlen($s) > 32)
        ) {
            throw new InvalidArgumentException('Danh sách trạng thái hợp đồng không hợp lệ.');
        }
        unset($rules['contract_statuses']);
        self::keys($rules, [
            'currency_id', 'precision', 'method', 'residency', 'contract_types', 'personal', 'dependent',
            'eligible_insurance', 'income', 'deductions', 'gross', 'total', 'net', 'brackets', 'rate', 'threshold',
        ]);
        if (!in_array($rules['method'], self::METHODS, true) || !in_array($rules['residency'], self::RESIDENCY, true)) {
            throw new InvalidArgumentException('Cần xác định tình trạng cư trú và phương pháp khấu trừ.');
        }
        $types = $rules['contract_types'];
        if (
            !is_array($types) || !array_is_list($types) || !$types
            || array_filter($types, static fn($id) => !is_int($id) || $id <= 0)
        ) {
            throw new InvalidArgumentException('Cần danh sách ID loại hợp đồng áp dụng.');
        }
        $eligible = $rules['eligible_insurance'];
        if (
            !is_array($eligible) || !array_is_list($eligible)
            || array_filter($eligible, static fn($item) => !in_array($item, self::INSURANCE, true))
            || count(array_unique($eligible)) !== count($eligible)
        ) {
            throw new InvalidArgumentException('Danh sách bảo hiểm được giảm trừ không hợp lệ.');
        }
        foreach (['personal', 'dependent', 'threshold'] as $key) {
            self::amount($rules[$key]);
        }
        $codes = [$rules['gross'], $rules['total'], $rules['net']];
        if (!is_array($rules['income']) || !$rules['income'] || !is_array($rules['deductions'])) {
            throw new InvalidArgumentException('Thiếu phân loại thu nhập hoặc danh sách khoản khấu trừ.');
        }
        foreach ($rules['income'] as $code => $classification) {
            $codes[] = $code;
            if ($classification === 'taxable' || $classification === 'exempt') {
                continue;
            }
            if (!is_array($classification)) {
                throw new InvalidArgumentException("Chưa phân loại thu nhập $code.");
            }
            self::keys($classification, ['limit']);
            self::amount($classification['limit']);
        }
        foreach ($codes as $code) {
            if (!is_string($code) || !preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,31}\z/', $code)) {
                throw new InvalidArgumentException('Mã phần tử thu nhập hoặc tổng hợp không hợp lệ.');
            }
        }
        if (count(array_unique(array_map('strtoupper', $codes))) !== count($codes)) {
            throw new InvalidArgumentException('Trùng mã phần tử trong cấu hình tổng hợp.');
        }
        foreach ($rules['deductions'] as $code => $kind) {
            if (!preg_match('/\A[A-Za-z0-9_]{1,32}\z/', (string)$code) || !in_array($kind, self::DEDUCTIONS, true)) {
                throw new InvalidArgumentException('Phân loại khoản khấu trừ không hợp lệ.');
            }
        }
        self::brackets($rules);
    }

    /** Each progressive band starts at the preceding upper bound. The final band is open-ended. */
    private static function brackets(array $rules): void
    {
        $bands = $rules['brackets'];
        if (!is_array($bands) || !array_is_list($bands)) {
            throw new InvalidArgumentException('Biểu thuế phải là danh sách có thứ tự.');
        }
        if ($rules['method'] !== 'Progressive') {
            if ($bands || ($rules['method'] === 'None' && $rules['rate'] !== null)) {
                throw new InvalidArgumentException('Biểu thuế hoặc tỷ lệ không phù hợp phương pháp.');
            }
            if ($rules['method'] === 'Flat') {
                self::rate($rules['rate']);
            }

            return;
        }
        if (!$bands || $rules['rate'] !== null) {
            throw new InvalidArgumentException('Cần biểu thuế lũy tiến, không dùng tỷ lệ chung.');
        }
        $lower = '0';
        foreach ($bands as $index => $band) {
            if (!is_array($band)) {
                throw new InvalidArgumentException('Bậc thuế không hợp lệ.');
            }
            self::keys($band, ['upper', 'rate']);
            self::rate($band['rate']);
            if ($index === array_key_last($bands)) {
                if ($band['upper'] !== null) {
                    throw new InvalidArgumentException('Bậc cuối phải có giới hạn trên NULL.');
                }
                continue;
            }
            $upper = self::amount($band['upper']);
            if (bccomp($upper, $lower, 4) <= 0) {
                throw new InvalidArgumentException('Giới hạn bậc thuế phải tăng dần.');
            }
            $lower = $upper;
        }
    }

    /** Confirm exceptional events and the eligible participation of each insurance type for a month. */
    public static function conditions(string $json): array
    {
        $data = self::document($json);
        self::keys($data, ['dependents_reviewed', 'maternity', 'insurance', 'basis_date', 'reason']);
        if (
            !is_bool($data['dependents_reviewed']) || !is_bool($data['maternity']) || !is_array($data['insurance'])
            || !is_string($data['reason']) || mb_strlen($data['reason']) > 500
        ) {
            throw new InvalidArgumentException('Thông tin xác nhận kỳ không hợp lệ.');
        }
        self::keys($data['insurance'], self::INSURANCE);
        foreach ($data['insurance'] as $value) {
            if (!is_bool($value)) {
                throw new InvalidArgumentException('Cần xác nhận nghĩa vụ từng loại bảo hiểm.');
            }
        }
        $days = $data['basis_date'];
        if (is_array($days)) {
            self::keys($days, self::INSURANCE);
        }
        foreach (is_array($days) ? $days : [$days] as $day) {
            if ($day !== null) {
                (new PayrollFormulaEngine())->input('Date', $day);
            }
        }

        return $data;
    }

    /** Use existing allowance events by ID, never a second entry of the same money amount. */
    public static function references(string $json): array
    {
        $ids = self::document($json);
        if (
            !array_is_list($ids) || array_filter($ids, static fn($id) => !is_int($id) || $id <= 0)
            || count(array_unique($ids)) !== count($ids)
        ) {
            throw new InvalidArgumentException('Danh sách ID khoản phát sinh không hợp lệ hoặc trùng.');
        }

        return $ids;
    }

    /** A monetary amount must be representable as DECIMAL(20,4), including zero. */
    public static function amount(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A\d{1,16}(?:\.\d{1,4})?\z/', $value)) {
            throw new InvalidArgumentException('Cần chuỗi số tiền không âm, tối đa 16 chữ số nguyên và 4 chữ số lẻ.');
        }

        return PayrollDecimal::input($value);
    }

    /** Rates are explicitly expressed as percentages, independent of insurance_salaries.insurance_rate. */
    private static function rate(mixed $rate): void
    {
        if (
            !is_string($rate) || !preg_match('/\A\d{1,3}(?:\.\d{1,6})?\z/', $rate)
            || bccomp($rate, '100', 6) > 0
        ) {
            throw new InvalidArgumentException('Tỷ lệ phần trăm phải từ 0 đến 100, tối đa 6 chữ số lẻ.');
        }
    }

    /** Prevent accidental fallback from a misspelled or missing setting. */
    private static function keys(array $data, array $fields): void
    {
        if (array_diff(array_keys($data), $fields) || array_diff($fields, array_keys($data))) {
            throw new InvalidArgumentException('Thiếu hoặc dư trường cấu hình. Cần ' . implode(', ', $fields) . '.');
        }
    }
}
