<?php
declare(strict_types=1);
?>
<?php if (isset($employeeId) && $historyPermissions['create']): ?>
    <div class="d-flex justify-content-end mb-2">
        <button type="button" class="crud-btn crud-btn-primary" data-crud-action="add">
            <i class="feather icon-plus" aria-hidden="true"></i> Thêm lịch sử công tác
        </button>
    </div>
<?php endif; ?>
<?= $this->element('common/grid_container', ['gridId' => 'workHistoryGrid']) ?>
<div class="d-flex flex-wrap gap-2 align-items-center justify-content-end p-3">
    <select id="historyPageSize" class="form-select form-select-sm w-auto" aria-label="Số dòng mỗi trang">
        <?php foreach ([20, 50, 100] as $size): ?>
            <option value="<?= $size ?>"><?= $size ?> dòng</option>
        <?php endforeach; ?>
    </select>
    <button type="button" class="crud-btn crud-btn-outline" data-history-page="-1" disabled>Trước</button>
    <span id="historyPageNumber" role="status"></span>
    <button type="button" class="crud-btn crud-btn-outline" data-history-page="1" disabled>Sau</button>
</div>
