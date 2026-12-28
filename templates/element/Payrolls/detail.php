<?php
declare(strict_types=1);

?>
<div class="modal fade crud-modal" id="payrollDetail" tabindex="-1" aria-labelledby="detailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="detailTitle" class="modal-title">Chi tiết bảng lương</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div data-person></div>
                <div class="my-2" data-notices role="status"></div>
                <div id="payrollSteps"></div>
                <div data-policy-trace class="mt-3" hidden></div>
            </div>
        </div>
    </div>
</div>
