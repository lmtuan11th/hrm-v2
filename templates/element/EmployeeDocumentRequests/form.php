<section class="crud-form-section">
    <h6>Thông tin yêu cầu</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeDocumentRequest-code-label" for="EmployeeDocumentRequest-code">Mã hồ sơ</label>
            <input id="EmployeeDocumentRequest-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="EmployeeDocumentRequest-code-error">
            <small id="EmployeeDocumentRequest-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeDocumentRequest-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', ['id' => 'EmployeeDocumentRequest-employee_id', 'required' => true]) ?>
            <small id="EmployeeDocumentRequest-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeDocumentRequest-document_request_id-label">Loại giấy tờ <span class="crud-required" aria-hidden="true">*</span></label>
            <div id="EmployeeDocumentRequest-document_request_id" data-field="document_request_id" data-control="jqx-dropdown"
                 data-catalog="document_requests" aria-labelledby="EmployeeDocumentRequest-document_request_id-label"
                 data-placeholder="-- Chọn loại giấy tờ --" aria-required="true"></div>
            <small id="EmployeeDocumentRequest-document_request_id-error" class="text-danger" data-field-error="document_request_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeDocumentRequest-is_submit-label" for="EmployeeDocumentRequest-is_submit">Tình trạng nộp</label>
            <select id="EmployeeDocumentRequest-is_submit" name="is_submit" class="crud-input" aria-describedby="EmployeeDocumentRequest-is_submit-error">
                <option value="">Chưa xác định</option>
                <option value="1">Đã nộp</option>
                <option value="0">Chưa nộp</option>
            </select>
            <small id="EmployeeDocumentRequest-is_submit-error" class="text-danger" data-field-error="is_submit" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="EmployeeDocumentRequest-description-label" for="EmployeeDocumentRequest-description">Ghi chú</label>
            <textarea id="EmployeeDocumentRequest-description" name="description" class="crud-input h-auto" rows="2" maxlength="100"
                      aria-describedby="EmployeeDocumentRequest-description-error"></textarea>
            <small id="EmployeeDocumentRequest-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
