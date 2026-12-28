<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollPeriodConfirmations',
    'scriptName' => 'payroll-period-confirmations',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên nhân viên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Họ tên', 175, 'text'],
        ['org_structure_name', 'Đơn vị', 175, 'text'],
        ['payroll_month', 'Kỳ lương', 135, 'day'],
        ['payment_date', 'Ngày chi trả', 130, 'day'],
        ['confirmed_at', 'Xác nhận', 155, 'datetime'],
    ],
]);
