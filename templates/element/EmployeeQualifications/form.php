<section class="crud-form-section">
    <h6>Trình độ chuyên môn</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-code-label" for="EmployeeQualification-code">Mã hồ sơ</label>
            <input id="EmployeeQualification-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="EmployeeQualification-code-error">
            <small id="EmployeeQualification-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeQualification-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', ['id' => 'EmployeeQualification-employee_id', 'required' => true]) ?>
            <small id="EmployeeQualification-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-graduation_id-label">Trình độ tốt nghiệp</label>
            <div id="EmployeeQualification-graduation_id" data-field="graduation_id" data-control="jqx-dropdown"
                 data-catalog="graduations" aria-labelledby="EmployeeQualification-graduation_id-label"
                 data-placeholder="-- Chọn trình độ tốt nghiệp --"></div>
            <small id="EmployeeQualification-graduation_id-error" class="text-danger" data-field-error="graduation_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-subject-label" for="EmployeeQualification-subject">Chuyên ngành</label>
            <input id="EmployeeQualification-subject" name="subject" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeQualification-subject-error">
            <small id="EmployeeQualification-subject-error" class="text-danger" data-field-error="subject" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-academy-label" for="EmployeeQualification-academy">Cơ sở đào tạo</label>
            <input id="EmployeeQualification-academy" name="academy" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeQualification-academy-error">
            <small id="EmployeeQualification-academy-error" class="text-danger" data-field-error="academy" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-grade-label" for="EmployeeQualification-grade">Xếp loại</label>
            <input id="EmployeeQualification-grade" name="grade" type="text" maxlength="50" class="crud-input"
                   aria-describedby="EmployeeQualification-grade-error">
            <small id="EmployeeQualification-grade-error" class="text-danger" data-field-error="grade" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeQualification-year-label" for="EmployeeQualification-year">Năm tốt nghiệp</label>
            <input id="EmployeeQualification-year" name="year" type="number" min="1" max="2147483647" step="1" class="crud-input"
                   aria-describedby="EmployeeQualification-year-error">
            <small id="EmployeeQualification-year-error" class="text-danger" data-field-error="year" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="EmployeeQualification-description-label" for="EmployeeQualification-description">Ghi chú</label>
            <textarea id="EmployeeQualification-description" name="description" class="crud-input h-auto" rows="2" maxlength="100"
                      aria-describedby="EmployeeQualification-description-error"></textarea>
            <small id="EmployeeQualification-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
