<?php
declare(strict_types=1);

?>
<div class="modal fade crud-modal" id="contextDetail" tabindex="-1" aria-labelledby="contextTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="contextTitle">Chi tiết dữ liệu lương</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div data-person></div>
                <div data-notices role="status"></div>
                <div data-periods></div>
                <h6 class="mt-3">Phần tử đầu vào</h6>
                <div class="d-flex align-items-center flex-wrap gap-3 mb-2">
                    <input type="search" class="crud-input w-auto" data-variable-search aria-label="Tìm phần tử"
                           placeholder="Mã hoặc tên phần tử">
                    <label><input type="checkbox" data-required> Chỉ phần tử dùng trong công thức</label>
                </div>
                <div id="contextVariables"></div>
            </div>
        </div>
    </div>
</div>
