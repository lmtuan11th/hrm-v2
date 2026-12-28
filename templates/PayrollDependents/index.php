<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollDependents',
    'scriptName' => 'payroll-dependents',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên nhân viên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Họ tên', 175, 'text'],
        ['org_structure_name', 'Đơn vị', 175, 'text'],
        ['date_effective', 'Hiệu lực từ', 120, 'day'],
        ['date_expiry', 'Đến ngày', 120, 'day'],
        ['status', 'Trạng thái', 120, 'text'],
        ['confirmed_at', 'Xác nhận', 155, 'datetime'],
    ],
]);
