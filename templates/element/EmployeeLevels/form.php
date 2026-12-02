<section id="EmployeeLevelFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="EmployeeLevel-code">Mã <span class="text-danger">*</span></label>
            <input id="EmployeeLevel-code" name="code" class="crud-input" type="text"
                   aria-describedby="EmployeeLevel-code-error" maxlength="32" required>
            <small id="EmployeeLevel-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeLevel-employee_level_name">Tên cấp bậc nhân viên <span class="text-danger">*</span></label>
            <input id="EmployeeLevel-employee_level_name" name="employee_level_name" class="crud-input" type="text"
                   aria-describedby="EmployeeLevel-employee_level_name-error" maxlength="50" required>
            <small id="EmployeeLevel-employee_level_name-error" class="text-danger" data-field-error="employee_level_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="EmployeeLevel-description">Ghi chú</label>
            <textarea id="EmployeeLevel-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="EmployeeLevel-description-error"></textarea>
            <small id="EmployeeLevel-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeLevel-salary_range_from">Mức lương từ</label>
            <input id="EmployeeLevel-salary_range_from" name="salary_range_from" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="EmployeeLevel-salary_range_from-error">
            <small id="EmployeeLevel-salary_range_from-error" class="text-danger" data-field-error="salary_range_from" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeLevel-salary_range_to">Mức lương đến</label>
            <input id="EmployeeLevel-salary_range_to" name="salary_range_to" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="EmployeeLevel-salary_range_to-error">
            <small id="EmployeeLevel-salary_range_to-error" class="text-danger" data-field-error="salary_range_to" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeLevel-bonus_rate">Tỷ lệ thưởng</label>
            <input id="EmployeeLevel-bonus_rate" name="bonus_rate" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="EmployeeLevel-bonus_rate-error">
            <small id="EmployeeLevel-bonus_rate-error" class="text-danger" data-field-error="bonus_rate" hidden></small>
        </div>
    </div>
</section>
