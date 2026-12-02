<section id="LaborFormFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="LaborForm-code">Mã <span class="text-danger">*</span></label>
            <input id="LaborForm-code" name="code" class="crud-input" type="text"
                   aria-describedby="LaborForm-code-error" maxlength="32" required>
            <small id="LaborForm-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="LaborForm-labor_form_name">Tên hình thức lao động <span class="text-danger">*</span></label>
            <input id="LaborForm-labor_form_name" name="labor_form_name" class="crud-input" type="text"
                   aria-describedby="LaborForm-labor_form_name-error" maxlength="50" required>
            <small id="LaborForm-labor_form_name-error" class="text-danger" data-field-error="labor_form_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="LaborForm-job_title_id">Chức danh công việc</label>
            <select id="LaborForm-job_title_id" name="job_title_id" class="crud-input" aria-describedby="LaborForm-job_title_id-error">
                <option value="">Chưa chọn</option>
            </select>
            <small id="LaborForm-job_title_id-error" class="text-danger" data-field-error="job_title_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="LaborForm-bonus_rate">Tỷ lệ thưởng</label>
            <input id="LaborForm-bonus_rate" name="bonus_rate" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="LaborForm-bonus_rate-error">
            <small id="LaborForm-bonus_rate-error" class="text-danger" data-field-error="bonus_rate" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="LaborForm-description">Ghi chú</label>
            <textarea id="LaborForm-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="LaborForm-description-error"></textarea>
            <small id="LaborForm-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
