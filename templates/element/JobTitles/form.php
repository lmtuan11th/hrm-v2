<section id="JobTitleFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="JobTitle-code">Mã <span class="text-danger">*</span></label>
            <input id="JobTitle-code" name="code" class="crud-input" type="text"
                   aria-describedby="JobTitle-code-error" maxlength="32" required>
            <small id="JobTitle-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-job_title_name">Tên chức danh công việc <span class="text-danger">*</span></label>
            <input id="JobTitle-job_title_name" name="job_title_name" class="crud-input" type="text"
                   aria-describedby="JobTitle-job_title_name-error" maxlength="100" required>
            <small id="JobTitle-job_title_name-error" class="text-danger" data-field-error="job_title_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-job_title_name_en">Tên chức danh tiếng Anh</label>
            <input id="JobTitle-job_title_name_en" name="job_title_name_en" class="crud-input" type="text"
                   aria-describedby="JobTitle-job_title_name_en-error" maxlength="100">
            <small id="JobTitle-job_title_name_en-error" class="text-danger" data-field-error="job_title_name_en" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-job_title_name_ins">Tên chức danh BHXH</label>
            <input id="JobTitle-job_title_name_ins" name="job_title_name_ins" class="crud-input" type="text"
                   aria-describedby="JobTitle-job_title_name_ins-error" maxlength="100">
            <small id="JobTitle-job_title_name_ins-error" class="text-danger" data-field-error="job_title_name_ins" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-position_id-label" for="JobTitle-position_id">Vị trí công việc</label>
            <div id="JobTitle-position_id" data-field="position_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-position_id-label" aria-describedby="JobTitle-position_id-error"></div>
            <small id="JobTitle-position_id-error" class="text-danger" data-field-error="position_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-employee_type_id-label" for="JobTitle-employee_type_id">Loại nhân viên</label>
            <div id="JobTitle-employee_type_id" data-field="employee_type_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-employee_type_id-label" aria-describedby="JobTitle-employee_type_id-error"></div>
            <small id="JobTitle-employee_type_id-error" class="text-danger" data-field-error="employee_type_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-employee_group_id-label" for="JobTitle-employee_group_id">Nhóm nhân viên</label>
            <div id="JobTitle-employee_group_id" data-field="employee_group_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-employee_group_id-label" aria-describedby="JobTitle-employee_group_id-error"></div>
            <small id="JobTitle-employee_group_id-error" class="text-danger" data-field-error="employee_group_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-employee_level_id-label" for="JobTitle-employee_level_id">Cấp bậc nhân viên</label>
            <div id="JobTitle-employee_level_id" data-field="employee_level_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-employee_level_id-label" aria-describedby="JobTitle-employee_level_id-error"></div>
            <small id="JobTitle-employee_level_id-error" class="text-danger" data-field-error="employee_level_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-labor_form_id-label" for="JobTitle-labor_form_id">Hình thức lao động</label>
            <div id="JobTitle-labor_form_id" data-field="labor_form_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-labor_form_id-label" aria-describedby="JobTitle-labor_form_id-error"></div>
            <small id="JobTitle-labor_form_id-error" class="text-danger" data-field-error="labor_form_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-labor_type_id-label" for="JobTitle-labor_type_id">Loại lao động</label>
            <div id="JobTitle-labor_type_id" data-field="labor_type_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-labor_type_id-label" aria-describedby="JobTitle-labor_type_id-error"></div>
            <small id="JobTitle-labor_type_id-error" class="text-danger" data-field-error="labor_type_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-payroll_table_id-label" for="JobTitle-payroll_table_id">Bảng lương</label>
            <div id="JobTitle-payroll_table_id" data-field="payroll_table_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-payroll_table_id-label" aria-describedby="JobTitle-payroll_table_id-error"></div>
            <small id="JobTitle-payroll_table_id-error" class="text-danger" data-field-error="payroll_table_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-payroll_group_id-label" for="JobTitle-payroll_group_id">Nhóm tính lương</label>
            <div id="JobTitle-payroll_group_id" data-field="payroll_group_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-payroll_group_id-label" aria-describedby="JobTitle-payroll_group_id-error"></div>
            <small id="JobTitle-payroll_group_id-error" class="text-danger" data-field-error="payroll_group_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-cost_center_id-label" for="JobTitle-cost_center_id">Trung tâm chi phí</label>
            <div id="JobTitle-cost_center_id" data-field="cost_center_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-cost_center_id-label" aria-describedby="JobTitle-cost_center_id-error"></div>
            <small id="JobTitle-cost_center_id-error" class="text-danger" data-field-error="cost_center_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="JobTitle-att_grade_type_id-label" for="JobTitle-att_grade_type_id">Phương thức tính công</label>
            <div id="JobTitle-att_grade_type_id" data-field="att_grade_type_id" data-control="jqx-dropdown" aria-labelledby="JobTitle-att_grade_type_id-label" aria-describedby="JobTitle-att_grade_type_id-error"></div>
            <small id="JobTitle-att_grade_type_id-error" class="text-danger" data-field-error="att_grade_type_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-annual_leave_days">Số ngày phép năm</label>
            <input id="JobTitle-annual_leave_days" name="annual_leave_days" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="JobTitle-annual_leave_days-error">
            <small id="JobTitle-annual_leave_days-error" class="text-danger" data-field-error="annual_leave_days" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-bonus_rate">Tỷ lệ thưởng</label>
            <input id="JobTitle-bonus_rate" name="bonus_rate" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="JobTitle-bonus_rate-error">
            <small id="JobTitle-bonus_rate-error" class="text-danger" data-field-error="bonus_rate" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-max_ins_accident">Mức bảo hiểm tai nạn tối đa</label>
            <input id="JobTitle-max_ins_accident" name="max_ins_accident" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="JobTitle-max_ins_accident-error">
            <small id="JobTitle-max_ins_accident-error" class="text-danger" data-field-error="max_ins_accident" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-color_type">Kiểu màu</label>
            <input id="JobTitle-color_type" name="color_type" class="crud-input" type="text"
                   aria-describedby="JobTitle-color_type-error" maxlength="32">
            <small id="JobTitle-color_type-error" class="text-danger" data-field-error="color_type" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-style">Kiểu hiển thị</label>
            <input id="JobTitle-style" name="style" class="crud-input" type="text"
                   aria-describedby="JobTitle-style-error" maxlength="32">
            <small id="JobTitle-style-error" class="text-danger" data-field-error="style" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-is_assign_uniform">Cấp đồng phục</label>
            <select id="JobTitle-is_assign_uniform" name="is_assign_uniform" class="crud-input" aria-describedby="JobTitle-is_assign_uniform-error">
                <option value="">Chưa thiết lập</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="JobTitle-is_assign_uniform-error" class="text-danger" data-field-error="is_assign_uniform" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-probation_days">Số ngày thử việc</label>
            <input id="JobTitle-probation_days" name="probation_days" class="crud-input" type="text" inputmode="numeric"
                   aria-describedby="JobTitle-probation_days-error">
            <small id="JobTitle-probation_days-error" class="text-danger" data-field-error="probation_days" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="JobTitle-headcount">Biên chế</label>
            <input id="JobTitle-headcount" name="headcount" class="crud-input" type="text" inputmode="numeric"
                   aria-describedby="JobTitle-headcount-error">
            <small id="JobTitle-headcount-error" class="text-danger" data-field-error="headcount" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="JobTitle-description">Ghi chú</label>
            <textarea id="JobTitle-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="JobTitle-description-error"></textarea>
            <small id="JobTitle-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
