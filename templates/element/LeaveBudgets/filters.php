<?php
declare(strict_types=1);

?>
<form id="lbSearch" autocomplete="off">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="lbYear">Năm phép</label>
            <input class="crud-input" id="lbYear" name="year" type="number" min="1900" max="9998"
                   value="<?= h($defaults['year']) ?>" required>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="lbMonth">Tháng xem số dư</label>
            <select class="form-select" id="lbMonth" name="month" required>
                <?php for ($month = 1; $month <= 12; $month++) : ?>
                    <option value="<?= $month ?>" <?= $month === $defaults['month'] ? 'selected' : '' ?>>
                        Tháng <?= $month ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="lbOrg-label">Đơn vị theo lịch sử</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'lbOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="lbEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'lbEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
    </div>
    <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
        <button type="submit" class="crud-btn crud-btn-primary" disabled>Tìm kiếm</button>
        <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search" disabled>Làm mới</button>
    </div>
</form>
