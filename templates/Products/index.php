<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'Products',
    'scriptName' => 'products',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['product_name', 'Tên sản phẩm', 250, 'text'],
        ['product_type', 'Loại sản phẩm', 190, 'text'],
        ['product_style', 'Kiểu sản phẩm', 190, 'text'],
        ['design_style', 'Kiểu thiết kế', 190, 'text'],
        ['ranges', 'Phạm vi (ranges)', 180, 'text'],
        ['unit_price', 'Đơn giá/cấu hình giá', 245, 'text'],
        ['currency_id_label', 'Tiền tệ', 160, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
