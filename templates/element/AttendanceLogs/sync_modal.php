<div class="modal fade crud-modal" id="logSyncModal" tabindex="-1" aria-labelledby="logSyncTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="logSyncForm" class="modal-content" autocomplete="off">
            <div class="modal-header">
                <h5 id="logSyncTitle" class="modal-title">Tải log từ máy chấm công</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p>Chọn tối đa 31 ngày. Để trống nhân viên, đơn vị và máy để tải tất cả trong khoảng ngày.</p>
                <?= $this->element('AttendanceLogs/filters', ['prefix' => 'LogSync', 'sync' => true]) ?>
                <p role="status" class="mb-2" data-sync-status></p>
                <dl class="row mb-0" data-sync-counts></dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="crud-btn crud-btn-primary">Bắt đầu tải log</button>
            </div>
        </form>
    </div>
</div>
