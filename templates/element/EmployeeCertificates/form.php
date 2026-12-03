<section class="crud-form-section">
    <h6>Chứng chỉ nhân viên</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeCertificate-code-label" for="EmployeeCertificate-code">Mã hồ sơ</label>
            <input id="EmployeeCertificate-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="EmployeeCertificate-code-error">
            <small id="EmployeeCertificate-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeCertificate-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', ['id' => 'EmployeeCertificate-employee_id', 'required' => true]) ?>
            <small id="EmployeeCertificate-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeCertificate-speciality-label" for="EmployeeCertificate-speciality">Chuyên môn / Chuyên khoa</label>
            <input id="EmployeeCertificate-speciality" name="speciality" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeCertificate-speciality-error">
            <small id="EmployeeCertificate-speciality-error" class="text-danger" data-field-error="speciality" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeCertificate-place_issue-label" for="EmployeeCertificate-place_issue">Nơi cấp</label>
            <textarea id="EmployeeCertificate-place_issue" name="place_issue" class="crud-input h-auto" rows="2" maxlength="500"
                      aria-describedby="EmployeeCertificate-place_issue-error"></textarea>
            <small id="EmployeeCertificate-place_issue-error" class="text-danger" data-field-error="place_issue" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeCertificate-date_issue-label">Ngày cấp</label>
            <div id="EmployeeCertificate-date_issue" data-field="date_issue" data-control="jqx-date" data-format="datetime"
                 aria-labelledby="EmployeeCertificate-date_issue-label" aria-describedby="EmployeeCertificate-date_issue-error"></div>
            <small id="EmployeeCertificate-date_issue-error" class="text-danger" data-field-error="date_issue" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeCertificate-date_expired-label">Ngày hết hạn</label>
            <div id="EmployeeCertificate-date_expired" data-field="date_expired" data-control="jqx-date" data-format="datetime"
                 aria-labelledby="EmployeeCertificate-date_expired-label" aria-describedby="EmployeeCertificate-date_expired-error"></div>
            <small id="EmployeeCertificate-date_expired-error" class="text-danger" data-field-error="date_expired" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeCertificate-is_practicing-label" for="EmployeeCertificate-is_practicing">Chứng chỉ hành nghề</label>
            <select id="EmployeeCertificate-is_practicing" name="is_practicing" class="crud-input" aria-describedby="EmployeeCertificate-is_practicing-error">
                <option value="">Chưa xác định</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="EmployeeCertificate-is_practicing-error" class="text-danger" data-field-error="is_practicing" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="EmployeeCertificate-description-label" for="EmployeeCertificate-description">Ghi chú</label>
            <textarea id="EmployeeCertificate-description" name="description" class="crud-input h-auto" rows="2" maxlength="100"
                      aria-describedby="EmployeeCertificate-description-error"></textarea>
            <small id="EmployeeCertificate-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
