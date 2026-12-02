
<?php

return [
    [
        'label' => 'TỔNG QUAN',
        'items' => [
            [
                'title' => 'Tổng quan',
                'icon' => 'feather icon-home',
                'url' => [
                    'controller' => 'Dashboard',
                    'action' => 'index',
                ],
                'permission' => null,
            ],
        ],
    ],

    [
        'label' => 'DANH MỤC NHÂN SỰ',
        'items' => [
            [
                'title' => 'Dân tộc',
                'icon' => 'feather icon-list',
                'url' => [
                    'controller' => 'Ethnics',
                    'action' => 'index',
                ],
                'permission' => 'ethnics.view',
            ],
        ],
    ],

    [
        'label' => 'MẪU PHÁT TRIỂN',
        'items' => [
            [
                'title' => 'Danh mục mẫu (DemoCategories)',
                'icon' => 'feather icon-list',
                'url' => [
                    'controller' => 'DemoCategories',
                    'action' => 'index',
                ],
                'permission' => 'demo_categories.view',
                'requiresTable' => 'DemoCategories',
            ],
        ],
    ],

    [
        'label' => 'QUẢN TRỊ HỆ THỐNG',
        'items' => [
            [
                'title' => 'Tài khoản',
                'icon' => 'feather icon-settings',
                'children' => [
                    [
                        'title' => 'Người dùng',
                        'url' => [
                            'controller' => 'Users',
                            'action' => 'index',
                        ],
                        'permission' => 'users.view',
                    ],
                    [
                        'title' => 'Vai trò',
                        'url' => [
                            'controller' => 'Roles',
                            'action' => 'index',
                        ],
                        'permission' => 'roles.view',
                    ],
                    [
                        'title' => 'Phân quyền',
                        'url' => [
                            'controller' => 'Permissions',
                            'action' => 'index',
                        ],
                        'permission' => 'permissions.view',
                    ],
                ],
            ],
        ],
    ],
];
