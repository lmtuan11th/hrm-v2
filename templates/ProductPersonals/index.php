<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductPersonals',
    'scriptName' => 'product-personals',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => true,
    'columns' => [
        ['code', 'Mã giao dịch', 130, 'text'],
        ['employee_code', 'Mã NV', 130, 'text'],
        ['employee_name', 'Họ tên', 170, 'text'],
        ['work_date', 'Ngày làm việc', 125, 'day'],
        ['org_structure_name', 'Đơn vị hiện tại', 150, 'text'],
        ['org_structure_id_label', 'Đơn vị thực hiện', 150, 'text'],
        ['work_history_id', 'Lịch sử', 130, 'text'],
        ['product_id_label', 'Sản phẩm', 180, 'text'],
        ['revision_no', 'Phiên bản', 130, 'text'],
        ['quantity', 'Sản lượng', 125, 'decimal'],
        ['amount1', 'Tiền sản lượng', 145, 'decimal'],
    ],
]);
