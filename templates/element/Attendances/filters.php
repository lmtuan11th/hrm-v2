<div class="px-3 pt-3">
    <div class="row">
        <div class="col-12 col-sm-6 col-xl-2 crud-field">
            <label id="attendanceFilterMonth-label">Tháng công</label>
            <div id="attendanceFilterMonth" data-field="month_date" data-control="jqx-date"
                 aria-labelledby="attendanceFilterMonth-label"></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-2 crud-field">
            <label for="attendanceFilterCode">Mã bảng công</label>
            <input id="attendanceFilterCode" name="code" class="crud-input" type="search" maxlength="32"
                   placeholder="Tìm theo mã">
        </div>
        <div class="col-12 col-sm-6 col-xl-4 crud-field">
            <label id="attendanceFilterEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'attendanceFilterEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-4 crud-field">
            <label id="attendanceFilterOrganization-label">Đơn vị theo kỳ</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'attendanceFilterOrganization', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
    </div>
</div>
