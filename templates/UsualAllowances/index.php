<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'UsualAllowances',
    'scriptName' => 'usual-allowances',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['usual_allowance_name', 'Tên phụ cấp thường xuyên', 265, 'text'],
        ['allowance_type', 'Loại phụ cấp', 160, 'text'],
        ['method_payroll_type', 'Phương pháp tính lương', 205, 'text'],
        ['formula_pit', 'Công thức PIT', 240, 'text'],
        ['formula', 'Công thức', 260, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
