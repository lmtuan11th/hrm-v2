
<?php

return [
    [
        'label' => 'TỔNG QUAN',
        'items' => [
            [
                'title' => 'Dashboard',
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
        'label' => 'DANH MỤC',
        'items' => [
            [
                'title' => 'Danh mục mẫu',
                'icon' => 'feather icon-list',
                'url' => [
                    'controller' => 'DemoCategories',
                    'action' => 'index',
                ],
                'permission' => 'demo_categories.view',
            ],
        ],
    ],

    [
        'label' => 'QUẢN TRỊ HỆ THỐNG',
        'items' => [
            [
                'title' => 'Quản lý tài khoản',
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
