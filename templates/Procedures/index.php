<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'Procedures',
    'scriptName' => 'procedures',
    'searchPlaceholder' => 'Tìm theo mã hoặc mô tả…',
    'hasFilters' => true,
    'hasReferences' => true,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['product_id_label', 'Sản phẩm', 225, 'text'],
        ['operation_id', 'ID công đoạn', 150, 'number'],
        ['unit_price', 'Đơn giá', 175, 'decimal'],
        ['unit_price_currency_id_label', 'Tiền tệ', 170, 'text'],
        ['bonus_plan', 'Giá trị định mức thưởng', 210, 'decimal'],
        ['formula_price', 'Công thức giá', 240, 'text'],
        ['formula_amount1', 'Công thức tiền', 240, 'text'],
        ['date_effective', 'Ngày hiệu lực', 205, 'datetime'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
