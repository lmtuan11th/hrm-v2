<?php
declare(strict_types=1);

?>
<div class="modal fade crud-modal" id="payrollCalculation" tabindex="-1" aria-labelledby="calculationTitle"
     aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calculationTitle">Tính lương</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div data-scope></div>
                <div class="my-2" data-progress role="status"></div>
                <div id="previewGrid"></div>
                <div class="mt-3" data-preview-detail hidden>
                    <div data-person></div>
                    <div data-notices></div>
                    <div id="previewSteps"></div>
                    <div data-policy-trace class="mt-3" hidden></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="crud-btn crud-btn-outline" data-preview>Xem trước</button>
                <?php if ($canCalculate || $canRecalculate) : ?>
                    <button type="button" class="crud-btn crud-btn-primary" data-save disabled>
                        Lưu kết quả lô này
                    </button>
                <?php endif; ?>
                <button type="button" class="crud-btn crud-btn-outline" data-next disabled>Lô tiếp theo</button>
                <button type="button" class="crud-btn crud-btn-outline" data-bs-dismiss="modal">Dừng sau lô này</button>
            </div>
        </div>
    </div>
</div>
