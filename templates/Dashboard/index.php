<?php

use Cake\Core\Configure;

$this->assign('title', 'Tổng quan');
?>
<section class="card">
    <div class="card-block">
        <h1 class="h4"><?= h(Configure::read('App.name', 'Human Resource Management')) ?></h1>
        <p><?= h(Configure::read('App.description', 'Hệ thống quản lý nhân sự')) ?></p>
        <p class="mb-0 text-muted">Phiên bản <?= h(Configure::read('App.version', '2.0.0-dev')) ?></p>
    </div>
</section>
