<form id="formSearchOrgStructures" autocomplete="off">
    <?= $this->element('common/crud_toolbar', ['placeholder' => 'Tìm theo mã hoặc tên đơn vị...']) ?>
</form>
<div class="d-flex flex-wrap gap-2 mb-2" aria-label="Thao tác với cây tổ chức">
    <button type="button" class="crud-btn crud-btn-outline" data-org-action="expand">Mở rộng cây</button>
    <button type="button" class="crud-btn crud-btn-outline" data-org-action="collapse">Thu gọn cây</button>
    <?php if ($canCreate): ?>
        <button type="button" class="crud-btn crud-btn-outline" data-org-action="add-child" disabled>Thêm cấp con</button>
    <?php endif; ?>
    <span class="align-self-center" data-org-selection role="status">Chưa chọn đơn vị</span>
</div>
