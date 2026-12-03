<section class="crud-form-section">
    <h6>Thông tin quyết định</h6>
    <div class="row">
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-code-label" for="Discipline-code">Mã hồ sơ <span class="crud-required" aria-hidden="true">*</span></label>
            <input id="Discipline-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="Discipline-code-error" required>
            <small id="Discipline-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-discipline_no-label" for="Discipline-discipline_no">Số quyết định <span class="crud-required" aria-hidden="true">*</span></label>
            <input id="Discipline-discipline_no" name="discipline_no" type="text" maxlength="32" class="crud-input"
                   aria-describedby="Discipline-discipline_no-error" required>
            <small id="Discipline-discipline_no-error" class="text-danger" data-field-error="discipline_no" hidden></small>
        </div>
        <div class="col-12 col-sm-6 crud-field">
            <label id="Discipline-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'Discipline-employee_id', 'field' => 'employee_id', 'required' => true,
            ]) ?>
            <small id="Discipline-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-discipline_type_id-label">Loại kỷ luật <span class="crud-required" aria-hidden="true">*</span></label>
            <div id="Discipline-discipline_type_id" data-field="discipline_type_id" data-control="jqx-dropdown"
                 data-catalog="discipline_types" data-placeholder="-- Chọn loại kỷ luật --"
                 aria-labelledby="Discipline-discipline_type_id-label" aria-describedby="Discipline-discipline_type_id-error" aria-required="true"></div>
            <small id="Discipline-discipline_type_id-error" class="text-danger" data-field-error="discipline_type_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-fault_type_id-label">Loại vi phạm</label>
            <div id="Discipline-fault_type_id" data-field="fault_type_id" data-control="jqx-dropdown"
                 data-catalog="fault_types" data-placeholder="-- Chọn loại vi phạm --"
                 aria-labelledby="Discipline-fault_type_id-label" aria-describedby="Discipline-fault_type_id-error"></div>
            <small id="Discipline-fault_type_id-error" class="text-danger" data-field-error="fault_type_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 crud-field">
            <label id="Discipline-employee_signed_id-label">Nhân viên ký quyết định</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'Discipline-employee_signed_id', 'field' => 'employee_signed_id', 'required' => false,
            ]) ?>
            <small id="Discipline-employee_signed_id-error" class="text-danger" data-field-error="employee_signed_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-discipline_level-label" for="Discipline-discipline_level">Mức độ kỷ luật</label>
            <input id="Discipline-discipline_level" name="discipline_level" type="text" maxlength="32" class="crud-input"
                   aria-describedby="Discipline-discipline_level-error">
            <small id="Discipline-discipline_level-error" class="text-danger" data-field-error="discipline_level" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-date_violation-label">Ngày vi phạm</label>
            <div id="Discipline-date_violation" data-field="date_violation" data-control="jqx-date"
                 aria-labelledby="Discipline-date_violation-label" aria-describedby="Discipline-date_violation-error"></div>
            <small id="Discipline-date_violation-error" class="text-danger" data-field-error="date_violation" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-date_review-label">Ngày xem xét</label>
            <div id="Discipline-date_review" data-field="date_review" data-control="jqx-date"
                 aria-labelledby="Discipline-date_review-label" aria-describedby="Discipline-date_review-error"></div>
            <small id="Discipline-date_review-error" class="text-danger" data-field-error="date_review" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-date_issued-label">Ngày quyết định</label>
            <div id="Discipline-date_issued" data-field="date_issued" data-control="jqx-date"
                 aria-labelledby="Discipline-date_issued-label" aria-describedby="Discipline-date_issued-error"></div>
            <small id="Discipline-date_issued-error" class="text-danger" data-field-error="date_issued" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-date_start-label">Ngày bắt đầu</label>
            <div id="Discipline-date_start" data-field="date_start" data-control="jqx-date"
                 aria-labelledby="Discipline-date_start-label" aria-describedby="Discipline-date_start-error"></div>
            <small id="Discipline-date_start-error" class="text-danger" data-field-error="date_start" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-date_end-label">Ngày kết thúc</label>
            <div id="Discipline-date_end" data-field="date_end" data-control="jqx-date"
                 aria-labelledby="Discipline-date_end-label" aria-describedby="Discipline-date_end-error"></div>
            <small id="Discipline-date_end-error" class="text-danger" data-field-error="date_end" hidden></small>
        </div>
        <div class="col-12 col-lg-6 crud-field">
            <label id="Discipline-discipline_reason-label" for="Discipline-discipline_reason">Lý do kỷ luật</label>
            <textarea id="Discipline-discipline_reason" name="discipline_reason" rows="2" maxlength="200" class="crud-input h-auto"
                      aria-describedby="Discipline-discipline_reason-error"></textarea>
            <small id="Discipline-discipline_reason-error" class="text-danger" data-field-error="discipline_reason" hidden></small>
        </div>
        <div class="col-12 col-lg-6 crud-field">
            <label id="Discipline-description_fault-label" for="Discipline-description_fault">Mô tả vi phạm</label>
            <textarea id="Discipline-description_fault" name="description_fault" rows="2" maxlength="1000" class="crud-input h-auto"
                      aria-describedby="Discipline-description_fault-error"></textarea>
            <small id="Discipline-description_fault-error" class="text-danger" data-field-error="description_fault" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Discipline-discipline_value-label" for="Discipline-discipline_value">Giá trị ghi nhận</label>
            <input id="Discipline-discipline_value" name="discipline_value" type="text" maxlength="19" class="crud-input" inputmode="decimal"
                   aria-describedby="Discipline-discipline_value-error">
            <small id="Discipline-discipline_value-error" class="text-danger" data-field-error="discipline_value" hidden></small>
        </div>
        <div class="col-12 col-lg-6 crud-field">
            <label id="Discipline-description-label" for="Discipline-description">Ghi chú</label>
            <textarea id="Discipline-description" name="description" rows="2" maxlength="100" class="crud-input h-auto"
                      aria-describedby="Discipline-description-error"></textarea>
            <small id="Discipline-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
<section class="crud-form-section">
    <h6>Tệp đính kèm</h6>
    <div data-attachment-input class="crud-field">
        <label for="Discipline-attachment">PDF, JPG, PNG hoặc DOCX, tối đa 10 MB</label>
        <input id="Discipline-attachment" type="file" name="attachment" class="form-control form-control-sm"
               accept=".pdf,.jpg,.png,.docx" aria-describedby="Discipline-attachment-error">
        <small id="Discipline-attachment-error" class="text-danger" data-field-error="attachment" hidden></small>
    </div>
    <div data-attachment-current hidden>
        <a data-attachment-download target="_blank" rel="noopener">Tải tệp đang lưu</a>
        <div data-attachment-remove class="mt-2">
            <label><input name="remove_attachment" type="checkbox" value="1"> Gỡ tệp khi lưu</label>
        </div>
    </div>
</section>
