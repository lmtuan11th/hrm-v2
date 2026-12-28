<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollEmployeeProfiles',
    'scriptName' => 'payroll-employee-profiles',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên nhân viên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Họ tên', 175, 'text'],
        ['org_structure_name', 'Đơn vị', 175, 'text'],
        ['contract_id', 'Hợp đồng', 110, 'text'],
        ['date_effective', 'Hiệu lực từ', 120, 'day'],
        ['date_expiry', 'Đến ngày', 120, 'day'],
        ['social_insured', 'BHXH', 90, 'boolean'],
        ['health_insured', 'BHYT', 90, 'boolean'],
        ['unemployment_insured', 'BHTN', 90, 'boolean'],
        ['residency', 'Cư trú', 120, 'text'],
        ['withholding_method', 'Khấu trừ', 120, 'text'],
        ['confirmed_at', 'Xác nhận', 155, 'datetime'],
    ],
]);
