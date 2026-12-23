<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'SalaryRanks',
    'scriptName' => 'salary-ranks',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => false,
    'hasReferences' => false,
    'columns' => [
        ['code', 'Mã ngạch', 130, 'text'],
        ['salary_rank_name', 'Tên ngạch lương', 250, 'text'],
        ['increase_year', 'Chu kỳ tăng lương (năm)', 190, 'number'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
