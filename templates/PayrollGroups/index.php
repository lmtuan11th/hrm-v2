<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'PayrollGroups',
    'scriptName' => 'payroll-groups',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => false,
    'hasReferences' => false,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã nhóm lương', 140, 'text'],
        ['payroll_group_name', 'Tên nhóm lương', 240, 'text'],
        ['description', 'Ghi chú', 190, 'text'],
    ],
]);
