<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'SalGradeTypes',
    'scriptName' => 'sal-grade-types',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => false,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã', 135, 'text'],
        ['sal_grade_type_name', 'Tên phương thức tính lương', 270, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
