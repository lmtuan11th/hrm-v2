<section id="EmployeeTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="EmployeeType-code">Mã <span class="text-danger">*</span></label>
            <input id="EmployeeType-code" name="code" class="crud-input" type="text"
                   aria-describedby="EmployeeType-code-error" maxlength="32" required>
            <small id="EmployeeType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeType-employee_type_name">Tên loại nhân viên <span class="text-danger">*</span></label>
            <input id="EmployeeType-employee_type_name" name="employee_type_name" class="crud-input" type="text"
                   aria-describedby="EmployeeType-employee_type_name-error" maxlength="50" required>
            <small id="EmployeeType-employee_type_name-error" class="text-danger" data-field-error="employee_type_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeType-bonus_rate">Tỷ lệ thưởng</label>
            <input id="EmployeeType-bonus_rate" name="bonus_rate" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="EmployeeType-bonus_rate-error">
            <small id="EmployeeType-bonus_rate-error" class="text-danger" data-field-error="bonus_rate" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="EmployeeType-description">Ghi chú</label>
            <textarea id="EmployeeType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="EmployeeType-description-error"></textarea>
            <small id="EmployeeType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
