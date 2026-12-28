<?php
declare(strict_types=1);

// Dùng cùng tên màn hình cho menu, tiêu đề và đường dẫn điều hướng.
return [
    'title' => 'Lương theo kết quả',
    'icon' => 'feather icon-bar-chart-2',
    'children' => [
        'Efficiencies' => [
            'title' => 'Định mức hiệu suất',
            'entityLabel' => 'định mức hiệu suất',
            'url' => ['controller' => 'Efficiencies', 'action' => 'index'],
            'permission' => 'efficiencies.view',
        ],
        'ProductBonusRates' => [
            'title' => 'Đơn giá và hệ số thưởng',
            'entityLabel' => 'đơn giá và hệ số thưởng',
            'url' => ['controller' => 'ProductBonusRates', 'action' => 'index'],
            'permission' => 'product_bonus_rates.view',
        ],
        'ProductPersonals' => [
            'title' => 'Ghi nhận khối lượng công việc',
            'entityLabel' => 'bản ghi khối lượng công việc',
            'url' => ['controller' => 'ProductPersonals', 'action' => 'index'],
            'permission' => 'product_personals.view',
        ],
        'ProductAnalyses' => [
            'title' => 'Phân tích kết quả công việc',
            'entityLabel' => 'kết quả phân tích',
            'url' => ['controller' => 'ProductAnalyses', 'action' => 'index'],
            'permission' => 'product_analyses.view',
        ],
        'ProductGroups' => [
            'title' => 'Phân bổ lương thưởng nhóm',
            'entityLabel' => 'nhóm phân bổ',
            'url' => ['controller' => 'ProductGroups', 'action' => 'index'],
            'permission' => 'product_groups.view',
        ],
        'PayrollBonuses' => [
            'title' => 'Bảng thưởng nhân viên',
            'entityLabel' => 'bảng thưởng',
            'url' => ['controller' => 'PayrollBonuses', 'action' => 'index'],
            'permission' => 'payroll_bonuses.view',
        ],
    ],
];
