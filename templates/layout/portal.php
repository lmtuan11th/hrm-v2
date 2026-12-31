<?php
declare(strict_types=1);

use Cake\Core\Configure;

$name = trim((string)$employee['employee_name']);
$initial = mb_strtoupper(mb_substr($name, 0, 1));
$logo = Configure::read('App.logo', 'hrm-logo.svg');
$title = $this->fetch('title');
?>
<!doctype html>
<html lang="vi">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?= $this->Html->meta('csrfToken', $this->request->getAttribute('csrfToken')) ?>
    <?= $this->Html->meta('icon', Configure::read('App.favicon', '/img/hrm-favicon.svg')) ?>
    <title><?= h($title) ?> | Cổng nhân viên</title>
    <link href="https://fonts.googleapis.com/css?family=Open+Sans:400,600,800" rel="stylesheet">
    <?= $this->Html->css([
        '/assets/admin/css/bootstrap.min.css',
        '/assets/admin/icon/feather/css/feather.css',
        'pnotify/pnotify.css',
        'common/http-progress',
        'portal/portal',
    ]) ?>
</head>
<body class="portal">
    <div id="http-progress" aria-hidden="true"></div>
    <header class="navbar portal-header">
        <button class="btn portal-toggle d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#portalNav"
                aria-label="Mở menu" aria-controls="portalNav" type="button">
            <i class="feather icon-menu" aria-hidden="true"></i>
        </button>
        <a class="portal-brand" href="<?= h($this->Url->build(['_name' => 'portal_home'])) ?>">
            <?php if ($logo) : ?>
                <?= $this->Html->image($logo, ['alt' => '', 'width' => 32, 'height' => 32]) ?>
            <?php endif; ?>
            Cổng nhân viên
        </a>
        <span class="portal-title d-none d-lg-block"><?= h($title) ?></span>
        <div class="dropdown ms-auto">
            <button class="btn portal-account" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="Tài khoản <?= h($name) ?>">
                <span class="portal-avatar" aria-hidden="true">
                    <?php if ($employee['avatar']) : ?>
                        <?= $this->Html->image('/' . $employee['avatar'], ['alt' => '']) ?>
                    <?php else : ?>
                        <?= h($initial) ?>
                    <?php endif; ?>
                </span>
                <span class="d-none d-md-block text-truncate"><?= h($name) ?></span>
                <i class="feather icon-chevron-down" aria-hidden="true"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <strong class="d-block px-3 py-2"><?= h($name) ?></strong>
                <?php if ($canAdmin) : ?>
                    <a class="dropdown-item" href="<?= h($this->Url->build(['_name' => 'dashboard'])) ?>">
                        <i class="feather icon-grid" aria-hidden="true"></i> HRM Administration
                    </a>
                <?php endif; ?>
                <?= $this->Form->postLink(
                    '<i class="feather icon-log-out" aria-hidden="true"></i> Đăng xuất',
                    ['_name' => 'logout'],
                    ['class' => 'dropdown-item', 'escape' => false],
                ) ?>
            </div>
        </div>
    </header>
    <div class="portal-shell">
        <aside class="offcanvas offcanvas-start portal-sidebar" id="portalNav" tabindex="-1" aria-label="Cổng nhân viên">
            <div class="offcanvas-header d-lg-none">
                <strong>Cổng nhân viên</strong>
                <button class="btn-close" type="button" data-bs-dismiss="offcanvas" aria-label="Đóng menu"></button>
            </div>
            <nav aria-label="Điều hướng cá nhân">
                <?php $controller = $this->request->getParam('controller'); ?>
                <?php foreach ($menu as $item) : ?>
                    <?php
                    $group = $item['group'] ?? (isset($item['action']) ? 'Hồ sơ cá nhân' : null);
                    $current = $controller === $item['controller']
                        && (!isset($item['page']) || $item['page'] === $this->request->getParam('action'));
                    ?>
                    <?php if ($group && $group !== ($headingShown ?? null)) : ?>
                        <span class="portal-menu-title"><?= h($group) ?></span>
                        <?php $headingShown = $group; ?>
                    <?php endif; ?>
                    <a href="<?= h($this->Url->build($item['url'])) ?>"
                       <?= $current ? 'aria-current="page"' : '' ?>>
                        <i class="<?= h($item['icon']) ?>" aria-hidden="true"></i> <?= h($item['title']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>
        <main class="portal-main">
            <?= $this->Flash->render() ?>
            <?= $this->fetch('content') ?>
        </main>
    </div>
    <?= $this->Html->script([
        '/assets/admin/js/jquery-3.7.1.min.js',
        '/assets/admin/js/popper.min.js',
        '/assets/admin/js/bootstrap.min.js',
        '/assets/moment/moment.js',
        '/assets/axios/axios.min.js',
        'common/http-progress',
        'common/axios-config',
        'pnotify/pnotify.js',
        'common/notify-common',
    ]) ?>
    <?= $this->fetch('script') ?>
</body>
</html>
