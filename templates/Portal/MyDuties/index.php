<?php
declare(strict_types=1);

$this->assign('title', 'Lịch trực');
?>
<div class="personal-page time-page">
    <h1>Lịch trực</h1>
    <?= $this->element('Portal/period', compact('month')) ?>
    <?php if (!$duties) : ?><p class="personal-card">Chưa có lịch trực hoặc ra trực đã duyệt trong tháng.</p><?php endif; ?>
    <?php foreach ($duties as $date => $day) : ?>
        <section class="personal-card">
            <h2><i class="feather icon-moon purple"></i><?= h($date) ?></h2>
            <?= $this->element('Portal/duty', ['day' => $day, 'plansOnly' => false]) ?>
        </section>
    <?php endforeach; ?>
</div>
