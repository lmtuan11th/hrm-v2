<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'BasicSalaries',
    'scriptName' => 'basic-salaries',
    'searchPlaceholder' => 'Tìm theo mã, tên nhân viên hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Tên nhân viên', 200, 'text'],
        ['org_structure_name', 'Bộ phận', 175, 'text'],
        ['basic_salary', 'Lương cơ bản', 170, 'decimal'],
        ['salary_currency_id_label', 'Tiền tệ', 145, 'text'],
        ['personal_rate', 'Hệ số cá nhân', 135, 'number'],
        ['date_effective', 'Ngày hiệu lực', 125, 'day'],
        ['description', 'Ghi chú', 190, 'text'],
    ],
]);
