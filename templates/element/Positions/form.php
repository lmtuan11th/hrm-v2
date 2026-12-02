<section id="PositionFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="Position-code">Mã <span class="text-danger">*</span></label>
            <input id="Position-code" name="code" class="crud-input" type="text"
                   aria-describedby="Position-code-error" maxlength="32" required>
            <small id="Position-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Position-position_name">Tên vị trí công việc <span class="text-danger">*</span></label>
            <input id="Position-position_name" name="position_name" class="crud-input" type="text"
                   aria-describedby="Position-position_name-error" maxlength="100" required>
            <small id="Position-position_name-error" class="text-danger" data-field-error="position_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Position-position_name_en">Tên vị trí tiếng Anh</label>
            <input id="Position-position_name_en" name="position_name_en" class="crud-input" type="text"
                   aria-describedby="Position-position_name_en-error" maxlength="100">
            <small id="Position-position_name_en-error" class="text-danger" data-field-error="position_name_en" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Position-position_name_ins">Tên vị trí BHXH</label>
            <input id="Position-position_name_ins" name="position_name_ins" class="crud-input" type="text"
                   aria-describedby="Position-position_name_ins-error" maxlength="100">
            <small id="Position-position_name_ins-error" class="text-danger" data-field-error="position_name_ins" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Position-annual_leave_days">Số ngày phép năm</label>
            <input id="Position-annual_leave_days" name="annual_leave_days" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="Position-annual_leave_days-error">
            <small id="Position-annual_leave_days-error" class="text-danger" data-field-error="annual_leave_days" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Position-is_sign_nda">Yêu cầu ký bảo mật (NDA)</label>
            <select id="Position-is_sign_nda" name="is_sign_nda" class="crud-input" aria-describedby="Position-is_sign_nda-error">
                <option value="">Chưa thiết lập</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="Position-is_sign_nda-error" class="text-danger" data-field-error="is_sign_nda" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="Position-att_grade_type_id-label" for="Position-att_grade_type_id">Phương thức tính công</label>
            <div id="Position-att_grade_type_id" data-field="att_grade_type_id" data-control="jqx-dropdown" aria-labelledby="Position-att_grade_type_id-label" aria-describedby="Position-att_grade_type_id-error"></div>
            <small id="Position-att_grade_type_id-error" class="text-danger" data-field-error="att_grade_type_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="Position-payroll_group_id-label" for="Position-payroll_group_id">Nhóm tính lương</label>
            <div id="Position-payroll_group_id" data-field="payroll_group_id" data-control="jqx-dropdown" aria-labelledby="Position-payroll_group_id-label" aria-describedby="Position-payroll_group_id-error"></div>
            <small id="Position-payroll_group_id-error" class="text-danger" data-field-error="payroll_group_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="Position-salary_rank_id-label" for="Position-salary_rank_id">Ngạch lương</label>
            <div id="Position-salary_rank_id" data-field="salary_rank_id" data-control="jqx-dropdown" aria-labelledby="Position-salary_rank_id-label" aria-describedby="Position-salary_rank_id-error"></div>
            <small id="Position-salary_rank_id-error" class="text-danger" data-field-error="salary_rank_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="Position-salary_rank_detail_id-label" for="Position-salary_rank_detail_id">Bậc lương</label>
            <div id="Position-salary_rank_detail_id" data-field="salary_rank_detail_id" data-control="jqx-dropdown" aria-labelledby="Position-salary_rank_detail_id-label" aria-describedby="Position-salary_rank_detail_id-error"></div>
            <small id="Position-salary_rank_detail_id-error" class="text-danger" data-field-error="salary_rank_detail_id" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="Position-description">Ghi chú</label>
            <textarea id="Position-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="Position-description-error"></textarea>
            <small id="Position-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
