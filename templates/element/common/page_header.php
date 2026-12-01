<?php
/** @var string $title @var string $description @var array $breadcrumbs */
?>
<header class="crud-page-header">
    <div class="crud-heading">
        <nav class="crud-breadcrumb" aria-label="Đường dẫn">
            <?php foreach (($breadcrumbs ?? []) as $i => $crumb): ?>
                <?php if ($i > 0): ?><span aria-hidden="true">›</span><?php endif; ?>
                <?php if (!empty($crumb['url'])): ?>
                    <a href="<?= h($this->Url->build($crumb['url'])) ?>"><?= h($crumb['title']) ?></a>
                <?php else: ?>
                    <span><?= h($crumb['title']) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <h1><?= h($title) ?> <span class="crud-count" data-crud-count aria-live="polite">—</span></h1>
        <p><?= h($description ?? '') ?></p>
    </div>
    <?php if (!empty($canCreate)): ?>
        <button type="button" class="crud-btn crud-btn-primary" data-crud-action="add">
            <i class="feather icon-plus" aria-hidden="true"></i> Thêm mới
        </button>
    <?php endif; ?>
</header>
