<?php

use Cake\Core\Configure;

$appName = (string)Configure::read('App.name', 'CakePHP Application Starter');
$logo = (string)Configure::read('App.logo', 'starter-logo.svg');
?>
<div class="login-card">

    <div class="login-header">
        <?php if ($logo !== ''): ?>
            <div class="login-logo"><?= $this->Html->image($logo, ['alt' => '']) ?></div>
        <?php endif; ?>
        <h2>Đăng nhập hệ thống</h2>
        <p><?= h($appName) ?></p>
    </div>

    <?= $this->Form->create(null, [
        'class' => 'login-form'
    ]) ?>

    <div class="form-group">
        <?= $this->Form->control('username', [
            'label' => 'Tên đăng nhập',
            'placeholder' => 'Nhập tên đăng nhập',
            'required' => true,
            'autocomplete' => 'username'
        ]) ?>
    </div>

    <div class="form-group">
        <?= $this->Form->control('password', [
            'label' => 'Mật khẩu',
            'type' => 'password',
            'placeholder' => 'Nhập mật khẩu',
            'required' => true,
            'autocomplete' => 'current-password'
        ]) ?>
    </div>

    <?= $this->Form->button('Đăng nhập', [
        'class' => 'btn-login'
    ]) ?>

    <?= $this->Form->end() ?>

    <div class="login-footer">
        © <?= date('Y') ?> <?= h($appName) ?>
    </div>

</div>
