<?php
declare(strict_types=1);

?>
<?php if ($workflow) : ?>
    <div class="modal fade crud-modal" id="payrollWorkflow" tabindex="-1" aria-labelledby="workflowTitle">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <form class="modal-content" id="workflowForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="workflowTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <div data-scope></div>
                    <div class="my-2" data-progress role="status"></div>
                    <div id="workflowGrid"></div>
                    <div class="crud-field mt-3" data-reason hidden>
                        <label for="workflowReason">Lý do <span class="crud-required">*</span></label>
                        <textarea id="workflowReason" class="crud-input h-auto" rows="2" maxlength="500"
                                  name="reason" placeholder="Nhập lý do thao tác"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="crud-btn crud-btn-outline" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="crud-btn crud-btn-primary" disabled data-confirm>Xác nhận</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?php if ($canAudit) : ?>
    <div class="modal fade crud-modal" id="payrollAudit" tabindex="-1" aria-labelledby="auditTitle">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="auditTitle">Lịch sử thao tác</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body">
                    <div data-person class="mb-2"></div>
                    <div id="auditGrid"></div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
