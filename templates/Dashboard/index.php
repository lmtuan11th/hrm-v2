<?php

use Cake\Core\Configure;

$this->assign('title', 'Dashboard');
?>
<section class="card">
    <div class="card-block">
        <h1 class="h4"><?= h(Configure::read('App.name', 'CakePHP Application Starter')) ?></h1>
        <p><?= h(Configure::read('App.description', 'Hệ thống quản lý')) ?></p>
        <p class="mb-0 text-muted">Phiên bản <?= h(Configure::read('App.version', '0.1.0')) ?></p>
    </div>
</section>
