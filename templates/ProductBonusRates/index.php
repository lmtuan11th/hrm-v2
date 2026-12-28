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
        ['code', 'Mã đơn giá', 130, 'text'],
        ['org_structure_id_label', 'Đơn vị thực hiện', 165, 'text'],
        ['product_id_label', 'Công việc', 185, 'text'],
        ['revision_no', 'Phiên bản đơn giá', 160, 'text'],
        ['date_effective', 'Ngày hiệu lực', 135, 'day'],
        ['quantity', 'Mốc khối lượng', 140, 'decimal'],
        ['total_unit_price', 'Đơn giá / đơn vị', 145, 'decimal'],
        ['bonus_plan', 'Định mức thưởng', 155, 'decimal'],
    ],
]);
