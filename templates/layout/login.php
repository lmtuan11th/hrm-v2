<?php

/**
 * Layout dùng cho trang đăng nhập.
 *
 * @var \App\View\AppView $this
 */

use Cake\Core\Configure;
?>
<!DOCTYPE html>
<html lang="<?= h(str_replace('_', '-', (string)Configure::read('App.defaultLocale', 'vi_VN'))) ?>">

<head>
    <?= $this->Html->charset() ?>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Đăng nhập | <?= h(Configure::read('App.name', 'CakePHP Application Starter')) ?></title>

    <?= $this->Html->meta('icon', Configure::read('App.favicon', '/img/starter-favicon.svg')) ?>

    <?= $this->Html->css('login') ?>

    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
</head>

<body>

    <main class="login-page">
        <div class="login-container">

            <?= $this->Flash->render() ?>

            <?= $this->fetch('content') ?>

        </div>
    </main>

    <?= $this->fetch('script') ?>

</body>

</html>
