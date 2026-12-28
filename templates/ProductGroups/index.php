<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'ProductGroups',
    'scriptName' => 'product-groups',
    'searchPlaceholder' => 'Tìm mã nhóm hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => true,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã nhóm', 130, 'text'],
        ['org_structure_id_label', 'Đơn vị', 170, 'text'],
        ['month_year', 'Tháng lương', 130, 'day'],
        ['product_group_type_id_label', 'Loại nhóm phân bổ', 170, 'text'],
        ['salary_budget', 'Quỹ lương thưởng 1', 175, 'decimal'],
        ['salary_budget2', 'Quỹ lương thưởng 2', 175, 'decimal'],
        ['member_count', 'Thành viên', 130, 'text'],
        ['allocated', 'Đã phân bổ quỹ 1', 160, 'decimal'],
        ['remaining', 'Chênh lệch quỹ 1', 160, 'decimal'],
        ['allocated2', 'Đã phân bổ quỹ 2', 160, 'decimal'],
        ['remaining2', 'Chênh lệch quỹ 2', 160, 'decimal'],
        ['month_transfer', 'Tháng chuyển quỹ', 160, 'day'],
    ],
]);
echo $this->element('ProductGroups/members');
