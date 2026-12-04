<div class="modal fade" id="modalAttendanceCalculation" tabindex="-1" aria-labelledby="attendanceCalculationTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" id="formAttendanceCalculation" autocomplete="off">
            <div class="modal-header">
                <h2 class="modal-title h5" id="attendanceCalculationTitle">Tính công theo tháng</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12 col-sm-5 crud-field">
                        <label for="calculateAttendanceMonth">Tháng tính công</label>
                        <input id="calculateAttendanceMonth" class="crud-input" type="month" name="month"
                               value="<?= h($currentMonth) ?>" required>
                    </div>
                    <div class="col-12 col-sm-7 crud-field">
                        <label for="calculateAttendanceScope">Phạm vi</label>
                        <select id="calculateAttendanceScope" class="crud-input" name="scope" required>
                            <option value="selected">Nhân viên đã chọn</option>
                            <option value="organization">Đơn vị hiện tại</option>
                            <option value="all">Tất cả nhân viên trong kỳ</option>
                        </select>
                    </div>
                </div>
                <div class="crud-field" data-attendance-scope="selected">
                    <label id="calculateAttendanceEmployee-label">Chọn nhân viên</label>
                    <?= $this->element('common/employee_lookup', [
                        'id' => 'calculateAttendanceEmployee', 'field' => 'employee_id', 'required' => false,
                    ]) ?>
                    <button class="crud-btn crud-btn-outline mt-2" type="button" data-attendance-employee-add>Thêm vào phạm vi</button>
                    <ul class="list-unstyled d-flex gap-2 flex-wrap mb-0 mt-2" data-attendance-employees aria-label="Nhân viên đã chọn"></ul>
                </div>
                <div class="crud-field" data-attendance-scope="organization" hidden>
                    <label id="calculateAttendanceOrganization-label">Chọn đơn vị hiện tại</label>
                    <?= $this->element('Employees/organization_picker', [
                        'id' => 'calculateAttendanceOrganization', 'field' => 'org_structure_ids', 'multiple' => true,
                    ]) ?>
                </div>
                <p class="mb-2" data-attendance-calc-status role="status" aria-live="polite"></p>
                <ul class="list-group list-group-flush" data-attendance-calc-results></ul>
            </div>
            <div class="modal-footer">
                <button type="submit" class="crud-btn crud-btn-outline" data-attendance-calculate="preview">Xem trước</button>
                <?php if ($writeEnabled): ?>
                    <button type="button" class="crud-btn crud-btn-primary" data-attendance-calculate="save" disabled>Lưu kết quả</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
