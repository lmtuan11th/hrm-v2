<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductGroupTypes',
    'scriptName' => 'product-group-types',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['product_group_type_name', 'Tên loại nhóm sản phẩm', 250, 'text'],
        ['product_group_type', 'Phân loại', 155, 'text'],
        ['formula_work_day', 'Công thức công', 255, 'text'],
        ['formula_amount', 'Công thức tiền 1', 255, 'text'],
        ['formula_amount2', 'Công thức tiền 2', 255, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
