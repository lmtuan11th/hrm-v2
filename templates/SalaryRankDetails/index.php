<?php
declare(strict_types=1);

echo $this->element('PayrollCatalogs/page', [
    'module' => 'SalaryRankDetails',
    'scriptName' => 'salary-rank-details',
    'searchPlaceholder' => 'Tìm theo mã hoặc tên…',
    'hasFilters' => true,
    'hasReferences' => true,
    'columns' => [
        ['code', 'Mã bậc', 130, 'text'],
        ['salary_rank_id_label', 'Ngạch lương', 200, 'text'],
        ['salary_rank_detail_name', 'Tên chi tiết/bậc lương', 245, 'text'],
        ['amount', 'Mức tiền 1', 160, 'decimal'],
        ['amount2', 'Mức tiền 2', 160, 'decimal'],
        ['amount_ins', 'Mức tiền bảo hiểm', 180, 'decimal'],
        ['rate_amount', 'Hệ số/tỷ lệ tiền', 155, 'number'],
        ['rate_amount_ins', 'Hệ số/tỷ lệ bảo hiểm', 190, 'number'],
        ['rank_type', 'Loại bậc', 160, 'text'],
        ['description', 'Mô tả', 230, 'text'],
    ],
]);
