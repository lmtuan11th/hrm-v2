<section id="EmployeeGroupFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="EmployeeGroup-code">Mã <span class="text-danger">*</span></label>
            <input id="EmployeeGroup-code" name="code" class="crud-input" type="text"
                   aria-describedby="EmployeeGroup-code-error" maxlength="32" required>
            <small id="EmployeeGroup-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="EmployeeGroup-employee_group_name">Tên nhóm nhân viên <span class="text-danger">*</span></label>
            <input id="EmployeeGroup-employee_group_name" name="employee_group_name" class="crud-input" type="text"
                   aria-describedby="EmployeeGroup-employee_group_name-error" maxlength="50" required>
            <small id="EmployeeGroup-employee_group_name-error" class="text-danger" data-field-error="employee_group_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="EmployeeGroup-description">Ghi chú</label>
            <textarea id="EmployeeGroup-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="EmployeeGroup-description-error"></textarea>
            <small id="EmployeeGroup-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
