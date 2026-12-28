<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollPolicies',
    'scriptName' => 'payroll-policies',
    'searchPlaceholder' => 'Tìm theo phạm vi hoặc căn cứ…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => false,
    'columns' => [
        ['payroll_group_id_label', 'Nhóm lương', 160, 'text'],
        ['policy_kind', 'Loại', 100, 'text'],
        ['scope_code', 'Phạm vi', 130, 'text'],
        ['date_effective', 'Hiệu lực từ', 120, 'day'],
        ['date_expiry', 'Đến ngày', 120, 'day'],
        ['status', 'Trạng thái', 120, 'text'],
        ['legal_reference', 'Căn cứ', 260, 'text'],
    ],
]);
