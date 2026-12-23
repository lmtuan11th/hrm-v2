<?php
declare(strict_types=1);

?>
<div class="modal fade crud-modal" id="lbAnalysis" tabindex="-1" aria-labelledby="lbAnalysisTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="lbAnalysisForm" autocomplete="off">
            <div class="modal-header">
                <h5 class="modal-title" id="lbAnalysisTitle">Phân tích quỹ phép năm</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-3 crud-field">
                        <label for="lbAnalysisYear">Năm phép</label>
                        <input class="crud-input" id="lbAnalysisYear" type="number" name="year"
                               min="1900" max="9998" required value="<?= h($defaults['year']) ?>">
                    </div>
                    <div class="col-12 col-md-4 crud-field">
                        <label for="lbAnalysisMonth">Tháng đối chiếu đơn vị</label>
                        <select class="crud-input" id="lbAnalysisMonth" name="month">
                            <?php for ($month = 1; $month <= 12; $month++) : ?>
                                <option value="<?= $month ?>">Tháng <?= $month ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-5 crud-field">
                        <label for="lbScope">Phạm vi</label>
                        <select id="lbScope" class="crud-input" name="scope">
                            <option value="selected">Nhân viên đã chọn</option>
                            <option value="organization">Đơn vị và cấp dưới</option>
                            <option value="all">Tất cả nhân viên trong năm</option>
                        </select>
                    </div>
                </div>
                <div class="crud-field mt-3" data-lb-scope="selected">
                    <label id="lbAnalyseEmployee-label">Chọn nhân viên</label>
                    <?= $this->element('common/employee_lookup', [
                        'id' => 'lbAnalyseEmployee', 'field' => 'employee_id', 'required' => false,
                    ]) ?>
                    <button type="button" class="crud-btn crud-btn-outline mt-2" id="lbAddPerson">
                        Thêm vào phạm vi
                    </button>
                    <ul id="lbSelected" class="list-unstyled d-flex flex-wrap gap-2 mb-0 mt-2"
                        aria-label="Nhân viên đã chọn"></ul>
                </div>
                <div class="crud-field mt-3" data-lb-scope="organization" hidden>
                    <label id="lbAnalyseOrg-label">Đơn vị</label>
                    <?= $this->element('Employees/organization_picker', [
                        'id' => 'lbAnalyseOrg', 'field' => 'org_structure_ids', 'multiple' => true,
                    ]) ?>
                </div>
                <p class="text-muted mt-3 mb-1">
                    Phân tích 12 tháng theo đơn nghỉ đã duyệt, kể cả ngày tương lai trong năm.
                </p>
                <div id="lbProgress" class="progress" role="progressbar" aria-label="Tiến độ phân tích"
                     aria-valuemin="0" aria-valuenow="0" aria-valuemax="1">
                    <div class="progress-bar bg-primary" style="width: 0%"></div>
                </div>
                <p role="status" aria-live="polite" id="lbAnalysisStatus" class="my-2"></p>
                <ul id="lbAnalysisResults" class="list-group list-group-flush"></ul>
            </div>
            <div class="modal-footer">
                <button type="button" id="lbCancelBatch" class="crud-btn crud-btn-outline" disabled>
                    Dừng sau lô hiện tại
                </button>
                <button type="submit" class="crud-btn crud-btn-outline">Xem trước</button>
                <?php if ($writesEnabled) : ?>
                    <button type="button" id="lbSaveAnalysis" class="crud-btn crud-btn-primary" disabled>
                        Lưu kết quả
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
