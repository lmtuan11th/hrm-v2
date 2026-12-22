<?php
declare(strict_types=1);

?>
<div class="modal fade" id="lbDetail" tabindex="-1" aria-labelledby="lbDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="lbDetailTitle">Chi tiết quỹ phép</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p id="lbDetailStatus" role="status"></p>
                <?php if ($canEdit) : ?>
                    <form id="lbCarry" class="crud-card p-3 mb-3" autocomplete="off">
                        <h6>Phép tồn năm trước</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-3 crud-field">
                                <label for="lbCarryAmount">Số ngày phép</label>
                                <input class="crud-input" id="lbCarryAmount" type="number" name="addin_last_year"
                                    min="0" max="99999999.9999" step="0.0001" required>
                            </div>
                            <div class="col-12 col-md-3 crud-field">
                                <label for="lbExpiry">Hạn sử dụng</label>
                                <input class="crud-input" id="lbExpiry" type="date" name="expire_last_year">
                            </div>
                            <div class="col-12 col-md-6 crud-field">
                                <label for="lbNote">Ghi chú</label>
                                <input class="crud-input" id="lbNote" name="description" maxlength="100">
                            </div>
                        </div>
                        <?php if ($writesEnabled) : ?>
                            <button class="crud-btn crud-btn-primary mt-3" type="submit">Lưu phép tồn</button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
                <p class="text-muted">
                    Chỉ “Nghỉ trong tháng” là số riêng tháng. Các cột còn lại là số lũy kế cuối tháng.
                </p>
                <div class="lb-scroll">
                    <table class="lb-table">
                        <thead><tr>
                            <?php foreach ($months as $label) : ?>
                                <th scope="col"><?= h($label) ?></th>
                            <?php endforeach; ?>
                        </tr></thead>
                        <tbody id="lbMonthRows"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
