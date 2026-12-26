<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'EmployeeUsualAllowances',
    'scriptName' => 'employee-usual-allowances',
    'searchPlaceholder' => 'Tìm theo mã, tên nhân viên hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['employee_code', 'Mã nhân viên', 135, 'text'],
        ['employee_name', 'Tên nhân viên', 200, 'text'],
        ['org_structure_name', 'Bộ phận', 175, 'text'],
        ['usual_allowance_id_label', 'Loại phụ cấp', 215, 'text'],
        ['amount', 'Số tiền', 165, 'decimal'],
        ['amount_currency_id_label', 'Tiền tệ', 125, 'text'],
        ['date_start', 'Ngày bắt đầu', 135, 'day'],
        ['date_end', 'Ngày kết thúc', 135, 'day'],
        ['status', 'Trạng thái hiệu lực', 165, 'text'],
        ['description', 'Ghi chú', 190, 'text'],
    ],
]);
