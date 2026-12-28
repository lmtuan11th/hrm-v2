<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'Efficiencies',
    'scriptName' => 'efficiencies',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => false,
    'employeeHistory' => false,
    'columns' => [
        ['code', 'Mã', 130, 'text'],
        ['efficiency_year', 'Năm', 130, 'text'],
        ['seniority_month', 'Thâm niên (tháng)', 155, 'text'],
        ['date_from', 'Từ ngày', 125, 'day'],
        ['date_to', 'Đến ngày', 125, 'day'],
        ['month1', 'Bắt đầu tháng 1', 145, 'decimal'],
        ['month2', 'Bắt đầu tháng 2', 145, 'decimal'],
        ['month3', 'Bắt đầu tháng 3', 145, 'decimal'],
        ['month4', 'Bắt đầu tháng 4', 145, 'decimal'],
        ['month5', 'Bắt đầu tháng 5', 145, 'decimal'],
        ['month6', 'Bắt đầu tháng 6', 145, 'decimal'],
        ['month7', 'Bắt đầu tháng 7', 145, 'decimal'],
        ['month8', 'Bắt đầu tháng 8', 145, 'decimal'],
        ['month9', 'Bắt đầu tháng 9', 145, 'decimal'],
        ['month10', 'Bắt đầu tháng 10', 145, 'decimal'],
        ['month11', 'Bắt đầu tháng 11', 145, 'decimal'],
        ['month12', 'Bắt đầu tháng 12', 145, 'decimal'],
    ],
]);
