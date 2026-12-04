<div class="row">
    <div class="col-12 col-sm-4 crud-field">
        <label for="attendanceCode">Mã bảng công</label>
        <input id="attendanceCode" name="code" class="crud-input" maxlength="32">
    </div>
    <div class="col-12 col-sm-4 crud-field">
        <label for="attendanceMonth">Tháng công</label>
        <input id="attendanceMonth" name="attendance_month" class="crud-input" type="month" required>
    </div>
    <div class="col-12 col-sm-4 crud-field">
        <label id="attendanceEmployee-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', [
            'id' => 'attendanceEmployee', 'field' => 'employee_id', 'required' => true,
        ]) ?>
    </div>
    <?php foreach (['std_work_day' => 'Công chuẩn', 'real_work_day' => 'Công thực tế', 'paid_work_day' => 'Công hưởng lương'] as $field => $label): ?>
        <div class="col-12 col-sm-4 crud-field">
            <label for="attendance-<?= h($field) ?>"><?= h($label) ?></label>
            <input id="attendance-<?= h($field) ?>" name="<?= h($field) ?>" inputmode="decimal"
                   class="crud-input" maxlength="11">
        </div>
    <?php endforeach; ?>
    <div class="col-12 crud-field">
        <label for="attendanceDescription">Ghi chú</label>
        <textarea id="attendanceDescription" class="crud-input h-auto" name="description" maxlength="100" rows="2"></textarea>
    </div>
</div>
