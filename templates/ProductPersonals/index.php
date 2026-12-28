<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductPersonals',
    'scriptName' => 'product-personals',
    'searchPlaceholder' => 'Tìm mã, tên nhân viên hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['code', 'Mã ghi nhận', 130, 'text'],
        ['employee_code', 'Mã nhân viên', 130, 'text'],
        ['employee_name', 'Họ tên', 170, 'text'],
        ['work_date', 'Ngày làm việc', 125, 'day'],
        ['org_structure_name', 'Đơn vị hiện tại', 150, 'text'],
        ['org_structure_id_label', 'Đơn vị thực hiện', 150, 'text'],
        ['work_history_id', 'Lịch sử công tác', 145, 'text'],
        ['product_id_label', 'Công việc', 180, 'text'],
        ['revision_no', 'Phiên bản đơn giá', 160, 'text'],
        ['quantity', 'Khối lượng công việc', 175, 'decimal'],
        ['amount1', 'Tiền theo khối lượng', 175, 'decimal'],
    ],
]);
