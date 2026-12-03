<?php
$widget = $multiple ? 'tree-dropdown-multi' : 'tree-dropdown';
?>
<div id="<?= h($id) ?>" class="<?= h($multiple ? 'tree-dropdown-multi' : 'tree-dropdown-single') ?>"
     data-field="<?= h($field) ?>" data-control="<?= h($widget) ?>" aria-labelledby="<?= h($id) ?>-label"
     <?php if (!$multiple): ?>aria-describedby="<?= h($id) ?>-error"<?php endif; ?>>
    <div class="tree-dropdown-panel">
        <input id="<?= h($id) ?>-search" type="search" class="form-control form-control-sm mb-2"
               aria-label="Tìm đơn vị" placeholder="Tìm đơn vị">
        <div class="d-flex flex-wrap gap-1 mb-2">
            <?php if ($multiple): ?>
                <button id="<?= h($id) ?>-check-all" type="button" class="btn btn-outline-secondary btn-sm">Chọn tất cả</button>
            <?php endif; ?>
            <button id="<?= h($id) ?>-clear" type="button" class="btn btn-outline-secondary btn-sm">Bỏ chọn</button>
            <button id="<?= h($id) ?>-expand" type="button" class="btn btn-outline-secondary btn-sm">Mở rộng</button>
            <button id="<?= h($id) ?>-collapse" type="button" class="btn btn-outline-secondary btn-sm">Thu gọn</button>
        </div>
        <p id="<?= h($id) ?>-status" role="status" hidden></p>
        <div id="<?= h($id) ?>-tree"></div>
    </div>
</div>
