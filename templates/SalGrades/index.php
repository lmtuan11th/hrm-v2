<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'SalGrades',
    'scriptName' => 'sal-grades',
    'searchPlaceholder' => 'Tìm theo mã, tên nhân viên hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Tên nhân viên', 200, 'text'],
        ['org_structure_name', 'Bộ phận', 175, 'text'],
        ['sal_grade_type_id_label', 'Phương thức lương', 215, 'text'],
        ['date_effective', 'Ngày hiệu lực', 125, 'day'],
        ['description', 'Ghi chú', 190, 'text'],
    ],
]);
