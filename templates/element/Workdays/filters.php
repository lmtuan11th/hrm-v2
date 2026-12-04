<div class="px-3 pt-3">
    <div class="row">
        <div class="col-12 col-sm-6 col-lg-3 crud-field">
            <label for="Workday-month">Tháng phân tích</label>
            <input id="Workday-month" type="month" name="month" value="<?= h($currentMonth) ?>" class="crud-input" required>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Workday-employee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'Workday-employee',
                'field' => 'employee_id',
                'required' => false,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-lg-5 crud-field">
            <label id="Workday-organization-label">Đơn vị hiện tại</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'Workday-organization',
                'field' => 'org_structure_ids',
                'multiple' => true,
            ]) ?>
        </div>
    </div>
    <div class="row">
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'Workday',
            'field' => 'date_from',
            'definition' => ['Ngày công từ', 'date', null],
            'filter' => true,
        ]) ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'Workday',
            'field' => 'date_to',
            'definition' => ['Ngày công đến', 'date', null],
            'filter' => true,
        ]) ?>
    </div>
</div>
