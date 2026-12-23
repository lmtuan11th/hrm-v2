<?php
declare(strict_types=1);

?>
<div class="modal fade crud-modal" id="lbDetail" tabindex="-1" aria-labelledby="lbDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="lbDetailTitle">Chi tiết quỹ phép</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p id="lbDetailStatus" role="status"></p>
                <form id="lbCarry" class="crud-form-section mb-3" autocomplete="off">
                    <h6>Phép tồn năm trước</h6>
                    <div class="row g-3">
                        <div class="col-12 col-md-3 crud-field">
                            <label for="lbCarryAmount">Số ngày phép</label>
                            <input class="crud-input" id="lbCarryAmount" type="number" name="addin_last_year"
                                   min="0" max="99999999.9999" step="0.0001" placeholder="Chưa xác định" required>
                        </div>
                        <div class="col-12 col-md-3 crud-field">
                            <label id="lbExpiry-label">Hạn sử dụng</label>
                            <div id="lbExpiry" data-control="jqx-date" data-field="expire_last_year"
                                 aria-labelledby="lbExpiry-label"></div>
                        </div>
                        <div class="col-12 col-md-6 crud-field">
                            <label for="lbNote">Ghi chú</label>
                            <input class="crud-input" id="lbNote" name="description" maxlength="100">
                        </div>
                    </div>
                    <?php if ($canEdit && $writesEnabled) : ?>
                        <button class="crud-btn crud-btn-primary" type="submit">
                            <i class="feather icon-save" aria-hidden="true"></i> Lưu phép tồn
                        </button>
                    <?php endif; ?>
                </form>
                <section class="crud-form-section" aria-labelledby="lbMonthsTitle">
                    <h6 id="lbMonthsTitle">Chi tiết phép 12 tháng</h6>
                    <p class="crud-form-note mb-2">
                        Chỉ “Nghỉ trong tháng” là số riêng tháng. Các cột còn lại là số lũy kế cuối tháng.
                    </p>
                    <div id="gridLeaveBudgetMonths" class="crud-grid"></div>
                </section>
            </div>
        </div>
    </div>
</div>
