<?php

/**
 * Sidebar menu động cho - Pcoded.
 *
 * Hỗ trợ:
 * - Phân quyền theo Role.
 * - Phân quyền riêng theo User.
 * - Menu nhiều cấp.
 * - Ẩn menu không có quyền.
 * - Active menu theo Controller / Action.
 *
 * @var \App\View\AppView $this
 */

use App\Service\PermissionService;
use Cake\Datasource\FactoryLocator;

$menuGroups = require CONFIG . 'menu.php';

$currentController = strtolower(
    (string)$this->getRequest()->getParam('controller')
);

$currentReport = $this->getRequest()->getParam('report');
$currentAction = strtolower(
    (string)$this->getRequest()->getParam('action')
);

/**
 * Lấy ID tài khoản đăng nhập.
 */
$identity = $this->getRequest()->getAttribute('identity');

$userId = $identity !== null
    ? (int)$identity->getIdentifier()
    : 0;

/**
 * Khởi tạo PermissionService.
 */
$permissionService = new PermissionService();

/**
 * Cache kết quả kiểm tra quyền trong cùng request.
 *
 * Tránh truy vấn database nhiều lần nếu nhiều menu
 * sử dụng chung một permission.
 */
$permissionCache = [];

/**
 * Kiểm tra quyền truy cập menu.
 *
 * Menu không khai báo permission được phép hiển thị.
 */
$canAccess = static function (?string $permission) use (
    $userId,
    $permissionService,
    &$permissionCache
): bool {
    if ($permission === null || trim($permission) === '') {
        return true;
    }

    if ($userId <= 0) {
        return false;
    }

    if (!array_key_exists($permission, $permissionCache)) {
        $permissionCache[$permission] = $permissionService->hasPermission(
            $userId,
            $permission
        );
    }

    return $permissionCache[$permission];
};

/**
 * Kiểm tra URL đang được chọn.
 */
$isActive = static function (array $item) use (
    $currentController,
    $currentAction,
    $currentReport
): bool {
    if (!isset($item['url']) || !is_array($item['url'])) {
        return false;
    }

    $controller = strtolower(
        (string)($item['url']['controller'] ?? '')
    );

    $action = strtolower(
        (string)($item['url']['action'] ?? 'index')
    );

    return $controller === $currentController
        && $action === $currentAction
        && (!isset($item['url']['report']) || $item['url']['report'] === $currentReport);
};

/**
 * Lọc menu theo quyền, hỗ trợ nhiều cấp.
 *
 * Menu cha có quyền riêng phải được cấp quyền.
 * Menu cha có children chỉ hiển thị nếu còn menu con hợp lệ.
 */
$filterMenuItems = function (array $items) use (
    &$filterMenuItems,
    $canAccess
): array {
    $result = [];

    foreach ($items as $item) {
        $permission = $item['permission'] ?? null;

        if (!$canAccess($permission)) {
            continue;
        }

        if (isset($item['requiresTable'])) {
            $tables = FactoryLocator::get('Table');
            // ADMIN may pass the policy even when a sample module has no registered permission.
            if (!$tables->get('Permissions')->exists(['code' => $permission])) {
                continue;
            }

            $table = $tables->get($item['requiresTable']);
            $availableTables = $table->getConnection()->getSchemaCollection()->listTablesWithoutViews();
            if (!in_array($table->getTable(), $availableTables, true)) {
                continue;
            }
        }

        $hasOriginalChildren = !empty($item['children']);

        if ($hasOriginalChildren) {
            $item['children'] = $filterMenuItems(
                $item['children']
            );

            if (empty($item['children'])) {
                continue;
            }
        }

        $result[] = $item;
    }

    return $result;
};

/**
 * Kiểm tra menu cha có menu con đang active.
 */
$hasActiveChild = function (array $item) use (
    &$hasActiveChild,
    $isActive
): bool {
    if ($isActive($item)) {
        return true;
    }

    foreach ($item['children'] ?? [] as $child) {
        if ($hasActiveChild($child)) {
            return true;
        }
    }

    return false;
};

/**
 * Render menu nhiều cấp.
 *
 * Danh sách truyền vào đã được lọc quyền.
 */
$renderItems = function (
    array $items,
    bool $isSubmenu = false
) use (
    &$renderItems,
    $isActive,
    $hasActiveChild
): string {
    $html = '';

    foreach ($items as $item) {
        $children = $item['children'] ?? [];

        $hasChildren = !empty($children);

        $active = $isActive($item);

        $activeParent = $hasActiveChild($item);

        $classes = [];

        if ($hasChildren) {
            $classes[] = 'pcoded-hasmenu';
        }

        if ($active || $activeParent) {
            $classes[] = 'active';

            if ($hasChildren) {
                $classes[] = 'pcoded-trigger';
            }
        }

        $html .= '<li class="' . implode(' ', $classes) . '">';

        if ($hasChildren) {
            $url = 'javascript:void(0)';
        } else {
            $url = isset($item['url'])
                ? $this->Url->build($item['url'])
                : '#!';
        }

        $html .= '<a href="' . h($url) . '">';

        if (!$isSubmenu) {
            $icon = $item['icon'] ?? 'feather icon-circle';

            $html .= '<span class="pcoded-micon">';
            $html .= '<i class="' . h($icon) . '"></i>';
            $html .= '</span>';
        }

        $html .= '<span class="pcoded-mtext">';
        $html .= h($item['title'] ?? '');
        $html .= '</span>';

        $html .= '</a>';

        if ($hasChildren) {
            $html .= '<ul class="pcoded-submenu">';

            $html .= $renderItems(
                $children,
                true
            );

            $html .= '</ul>';
        }

        $html .= '</li>';
    }

    return $html;
};

?>

<nav class="pcoded-navbar" pcoded-header-position="relative">
    <div class="pcoded-inner-navbar main-menu">

        <?php foreach ($menuGroups as $group): ?>

            <?php
            $items = $filterMenuItems(
                $group['items'] ?? []
            );

            if (empty($items)) {
                continue;
            }

            $itemsHtml = $renderItems($items);
            ?>

            <div class="pcoded-navigatio-lavel">
                <?= h($group['label'] ?? '') ?>
            </div>

            <ul class="pcoded-item pcoded-left-item">
                <?= $itemsHtml ?>
            </ul>

        <?php endforeach; ?>

    </div>
</nav>
