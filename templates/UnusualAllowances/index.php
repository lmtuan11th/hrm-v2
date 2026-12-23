<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'UnusualAllowances',
    'scriptName' => 'unusual-allowances',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['unusual_allowance_name', 'Tên phụ cấp không thường xuyên', 280, 'text'],
        ['allowance_type', 'Loại phụ cấp', 160, 'text'],
        ['is_add_to_hourly_rate', 'Cộng vào đơn giá giờ', 190, 'boolean'],
        ['is_charge_pit', 'Cờ PIT', 150, 'boolean'],
        ['formula_pit', 'Công thức PIT', 230, 'text'],
        ['formula', 'Công thức', 260, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
