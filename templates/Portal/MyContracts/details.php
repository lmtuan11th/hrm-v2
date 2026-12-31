<?php
declare(strict_types=1);

$this->assign('title', 'Chi tiết hợp đồng');
?>
<div class="personal-page">
    <a class="personal-link" href="<?= h($this->Url->build(['_name' => 'portal_contracts'])) ?>">
        <i class="feather icon-arrow-left" aria-hidden="true"></i> Hợp đồng và phụ lục
    </a>
    <h1>Chi tiết hợp đồng</h1>
    <section class="personal-card">
        <?= $this->element('Portal/contract', compact('contract')) ?>
    </section>
    <h2>Phụ lục hợp đồng</h2>
    <?php if (!$contract['appendices']) : ?>
        <p>Chưa có phụ lục.</p>
    <?php endif; ?>
    <div class="personal-grid">
        <?php foreach ($contract['appendices'] as $appendix) : ?>
            <section class="personal-card">
                <h2><i class="feather icon-paperclip purple" aria-hidden="true"></i><?= h($appendix['code'] ?: '—') ?></h2>
                <?= $this->element('Portal/status', ['status' => $appendix['status']]) ?>
                <?= $this->element('Portal/fields', [
                    'values' => $appendix,
                    'labels' => [
                        'type_name' => 'Loại phụ lục', 'type' => 'Phân loại', 'date_signed' => 'Ngày ký',
                        'date_effect' => 'Ngày hiệu lực', 'date_end' => 'Ngày kết thúc',
                    ],
                ]) ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>
