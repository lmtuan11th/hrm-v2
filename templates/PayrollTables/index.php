<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollTables',
    'scriptName' => 'payroll-tables',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => false,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['payroll_table_name', 'Tên bảng lương', 235, 'text'],
        ['export_id', 'ID cấu hình xuất', 155, 'number'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
