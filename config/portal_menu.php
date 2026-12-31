<?php
declare(strict_types=1);

return [
    [
        'title' => 'Tổng quan',
        'icon' => 'feather icon-home',
        'url' => ['_name' => 'portal_home'],
        'controller' => 'Home',
        'permission' => 'portal.access',
    ],
    [
        'title' => 'Thông tin cá nhân',
        'icon' => 'feather icon-user',
        'url' => ['_name' => 'portal_profile'],
        'controller' => 'MyProfile',
        'permission' => 'portal.profile.view',
        'action' => 'view',
    ],
    [
        'title' => 'Hợp đồng và phụ lục',
        'icon' => 'feather icon-file-text',
        'url' => ['_name' => 'portal_contracts'],
        'controller' => 'MyContracts',
        'permission' => 'portal.contracts.view',
        'action' => 'contracts',
    ],
];
