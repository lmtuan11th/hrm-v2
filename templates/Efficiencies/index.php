<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'Efficiencies',
    'scriptName' => 'efficiencies',
    'searchPlaceholder' => 'Tìm mã định mức hoặc ghi chú…',
    'hasFilters' => true,
    'hasReferences' => false,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã định mức', 130, 'text'],
        ['efficiency_year', 'Năm áp dụng', 130, 'text'],
        ['seniority_month', 'Thâm niên (tháng)', 155, 'text'],
        ['date_from', 'Hiệu lực từ ngày', 145, 'day'],
        ['date_to', 'Hiệu lực đến ngày', 155, 'day'],
        ['month1', 'Vào làm tháng 1', 145, 'decimal'],
        ['month2', 'Vào làm tháng 2', 145, 'decimal'],
        ['month3', 'Vào làm tháng 3', 145, 'decimal'],
        ['month4', 'Vào làm tháng 4', 145, 'decimal'],
        ['month5', 'Vào làm tháng 5', 145, 'decimal'],
        ['month6', 'Vào làm tháng 6', 145, 'decimal'],
        ['month7', 'Vào làm tháng 7', 145, 'decimal'],
        ['month8', 'Vào làm tháng 8', 145, 'decimal'],
        ['month9', 'Vào làm tháng 9', 145, 'decimal'],
        ['month10', 'Vào làm tháng 10', 145, 'decimal'],
        ['month11', 'Vào làm tháng 11', 145, 'decimal'],
        ['month12', 'Vào làm tháng 12', 145, 'decimal'],
    ],
]);
