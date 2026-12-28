<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductGroups',
    'scriptName' => 'product-groups',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã nhóm', 130, 'text'],
        ['org_structure_id_label', 'Đơn vị', 170, 'text'],
        ['month_year', 'Tháng lương', 130, 'day'],
        ['product_group_type_id_label', 'Loại nhóm', 170, 'text'],
        ['salary_budget', 'Quỹ 1', 140, 'decimal'],
        ['salary_budget2', 'Quỹ 2', 140, 'decimal'],
        ['member_count', 'Thành viên', 130, 'text'],
        ['allocated', 'Phân bổ 1', 140, 'decimal'],
        ['remaining', 'Chênh lệch 1', 140, 'decimal'],
        ['allocated2', 'Phân bổ 2', 140, 'decimal'],
        ['remaining2', 'Chênh lệch 2', 140, 'decimal'],
        ['month_transfer', 'Kỳ chuyển', 120, 'day'],
    ],
]);
echo $this->element('ProductGroups/members');
