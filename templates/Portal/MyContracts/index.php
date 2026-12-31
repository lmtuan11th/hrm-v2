<?php
declare(strict_types=1);

$this->assign('title', 'Hợp đồng và phụ lục');
?>
<div class="personal-page">
    <h1>Hợp đồng và phụ lục</h1>
    <?php if (!$contracts) : ?>
        <p class="personal-card">Chưa có hợp đồng.</p>
    <?php endif; ?>
    <div class="personal-grid">
        <?php foreach ($contracts as $contract) : ?>
            <section class="personal-card">
                <?= $this->element('Portal/contract', compact('contract')) ?>
                <a class="personal-link" href="<?= h($this->Url->build([
                    '_name' => 'portal_contract_details', 'id' => $contract['id'],
                ])) ?>">
                    Xem chi tiết · <?= h(count($contract['appendices'])) ?> phụ lục
                    <i class="feather icon-arrow-right" aria-hidden="true"></i>
                </a>
            </section>
        <?php endforeach; ?>
    </div>
</div>
