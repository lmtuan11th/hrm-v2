<?php
declare(strict_types=1);

$employee = ['employee_id' => ['Nhân viên', 'employee', null, true]];
$period = [
    'date_effective' => ['Ngày hiệu lực', 'date', null, true],
    'date_expiry' => ['Ngày hết hiệu lực', 'date', null],
];
$fields = match ($module) {
    'PayrollPolicies' => [
        'payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id', true],
        'policy_kind' => ['Loại', 'enum', ['SI' => 'BHXH', 'HI' => 'BHYT', 'UI' => 'BHTN', 'Tax' => 'TNCN'], true],
        'scope_code' => ['Phạm vi áp dụng', 'text', 64, true],
        ...$period,
        'legal_reference' => ['Căn cứ đã đối chiếu', 'text', 500, true],
        'rules_json' => ['Quy tắc áp dụng (JSON)', 'textarea', 32000, true],
    ],
    'PayrollEmployeeProfiles' => [
        ...$employee,
        'contract_id' => ['ID hợp đồng', 'integer', null, true],
        ...$period,
        'social_insured' => ['Tham gia BHXH', 'boolean', null, true],
        'health_insured' => ['Tham gia BHYT', 'boolean', null, true],
        'unemployment_insured' => ['Tham gia BHTN', 'boolean', null, true],
        'insurance_scope' => ['Phạm vi bảo hiểm', 'text', 64, true],
        'tax_scope' => ['Phạm vi thuế', 'text', 64, true],
        'residency' => ['Cư trú', 'enum', ['Resident' => 'Cư trú', 'NonResident' => 'Không cư trú'], true],
        'withholding_method' => ['Khấu trừ', 'enum', [
            'Progressive' => 'Lũy tiến từng phần', 'Flat' => 'Theo tỷ lệ', 'None' => 'Không khấu trừ',
        ], true],
    ],
    'PayrollDependents' => [
        ...$employee,
        'dependent_key' => ['Mã định danh đăng ký (64 ký tự hex)', 'text', 64, true],
        ...$period,
    ],
    'PayrollPeriodConfirmations' => [
        ...$employee,
        'payroll_month' => ['Ngày đầu tháng lương', 'date', null, true],
        'payment_date' => ['Ngày chi trả', 'date', null, true],
        'conditions_json' => ['Điều kiện bảo hiểm và người phụ thuộc (JSON)', 'textarea', 32000, true],
        'deduction_refs_json' => ['Danh sách ID khoản bất thường được khấu trừ (JSON)', 'textarea', 32000, true],
    ],
};
?>
<div class="row g-3">
    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => $module, 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
<?php if ($module === 'PayrollPolicies') : ?>
    <details class="mb-3">
        <summary>Trường cấu hình bắt buộc</summary>
        <p>Tiền và tỷ lệ (%) dùng chuỗi thập phân. Số chữ số lẻ và ID dùng số nguyên.</p>
        <p>BHXH, BHYT, BHTN gồm currency_id, employee_rate, employer_rate, floor, cap, precision.
            Sàn và trần có thể là null khi đã xác nhận không áp dụng.</p>
        <p>TNCN gồm currency_id, precision, method, residency, contract_types, personal, dependent,
            eligible_insurance, income, deductions, gross, total, net, brackets, rate, threshold.
            Thêm contract_statuses nếu hợp đồng có trạng thái.</p>
    </details>
<?php elseif ($module === 'PayrollPeriodConfirmations') : ?>
    <p>Điều kiện gồm dependents_reviewed, maternity, insurance (SI, HI, UI), basis_date và reason.
        Dùng [] khi đã xác nhận không có khoản khấu trừ khác.</p>
<?php endif; ?>
<div class="d-flex align-items-center gap-3" data-payroll-confirmation>
    <span data-confirm-status></span>
    <button class="crud-btn crud-btn-primary" data-confirm-record type="button" hidden>Xác nhận áp dụng</button>
    <?php if (isset($fields['date_expiry'])) : ?>
        <button class="crud-btn crud-btn-outline" data-end-record type="button" hidden>Kết thúc hiệu lực</button>
    <?php endif; ?>
</div>
