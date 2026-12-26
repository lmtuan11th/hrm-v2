<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'InsuranceSalaries',
    'scriptName' => 'insurance-salaries',
    'searchPlaceholder' => 'Tìm theo mã, tên nhân viên hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Tên nhân viên', 200, 'text'],
        ['org_structure_name', 'Bộ phận', 175, 'text'],
        ['insurance_salary', 'Lương bảo hiểm', 170, 'decimal'],
        ['insurance_rate', 'Hệ số/tỷ lệ', 140, 'number'],
        ['ins_sal_currency_id_label', 'Tiền tệ', 140, 'text'],
        ['date_effective', 'Ngày hiệu lực', 125, 'day'],
        ['description', 'Ghi chú', 190, 'text'],
    ],
]);
