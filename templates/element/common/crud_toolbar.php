<div class="crud-toolbar">
    <div class="crud-toolbar-left">
        <label class="crud-quick-search">
            <i class="feather icon-search" aria-hidden="true"></i>
            <input type="search" name="keyword" maxlength="255" class="crud-input" aria-label="Tìm kiếm nhanh" placeholder="<?= h($placeholder ?? 'Tìm kiếm theo mã, tên...') ?>">
        </label>
        <?php if (!empty($filterId)): ?>
            <button type="button" class="crud-btn crud-btn-outline" data-crud-action="filters" aria-expanded="false" aria-controls="<?= h($filterId) ?>">
                <i class="feather icon-sliders" aria-hidden="true"></i> Bộ lọc
                <span class="crud-filter-count" data-crud-filter-count hidden></span>
                <i class="feather icon-chevron-down crud-chevron" aria-hidden="true"></i>
            </button>
        <?php endif; ?>
    </div>
    <div class="crud-toolbar-right">
        <button type="submit" class="crud-btn crud-btn-primary">
            <i class="feather icon-search" aria-hidden="true"></i> Tìm kiếm
        </button>
        <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search" title="Xóa điều kiện và tìm kiếm lại">
            <i class="feather icon-refresh-cw" aria-hidden="true"></i> Làm mới
        </button>
    </div>
</div>
