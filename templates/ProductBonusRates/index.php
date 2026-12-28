<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductBonusRates',
    'scriptName' => 'product-bonus-rates',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã', 130, 'text'],
        ['org_structure_id_label', 'Đơn vị', 165, 'text'],
        ['product_id_label', 'Sản phẩm', 185, 'text'],
        ['revision_no', 'Phiên bản', 130, 'text'],
        ['date_effective', 'Hiệu lực', 125, 'day'],
        ['quantity', 'Mốc sản lượng', 140, 'decimal'],
        ['total_unit_price', 'Đơn giá', 145, 'decimal'],
        ['bonus_plan', 'Định mức thưởng', 155, 'decimal'],
    ],
]);
