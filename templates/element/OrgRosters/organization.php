<?php $id = $prefix . '-org_structure_id'; ?>
<div class="col-12 col-sm-6 col-lg-4 crud-field">
    <label id="<?= h($id) ?>-label">
        Đơn vị tổ chức<?php if (!$filter): ?> <span class="crud-required" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <div id="<?= h($id) ?>" class="tree-dropdown-single" data-field="org_structure_id" data-control="tree-dropdown"
         aria-labelledby="<?= h($id) ?>-label"
         <?php if (!$filter): ?>aria-required="true" aria-describedby="<?= h($id) ?>-error"<?php endif; ?>>
        <div class="tree-dropdown-panel">
            <input id="<?= h($id) ?>-search" type="search" class="crud-input mb-2"
                   placeholder="Tìm đơn vị tổ chức…" aria-label="Tìm đơn vị tổ chức">
            <div class="d-flex flex-wrap gap-1 mb-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" id="<?= h($id) ?>-expand">Mở rộng</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="<?= h($id) ?>-collapse">Thu gọn</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="<?= h($id) ?>-clear">Bỏ chọn</button>
            </div>
            <p id="<?= h($id) ?>-status" role="status" hidden></p>
            <div id="<?= h($id) ?>-tree"></div>
        </div>
    </div>
    <?php if (!$filter): ?>
        <small id="<?= h($id) ?>-error" class="text-danger" data-field-error="org_structure_id" hidden></small>
    <?php endif; ?>
</div>
