<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeDocumentRequestFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'EmployeeDocumentRequestFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeDocumentRequestFilter-document_request_id-label">Loại giấy tờ</label>
        <div id="EmployeeDocumentRequestFilter-document_request_id" data-field="document_request_id" data-control="jqx-dropdown"
             data-catalog="document_requests" aria-labelledby="EmployeeDocumentRequestFilter-document_request_id-label"
             data-placeholder="-- Tất cả --"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label for="EmployeeDocumentRequestFilter-is_submit">Tình trạng nộp</label>
        <select id="EmployeeDocumentRequestFilter-is_submit" name="is_submit" class="crud-input">
            <option value="">-- Tất cả --</option>
            <option value="1">Đã nộp</option>
            <option value="0">Chưa nộp</option>
        </select>
    </div>
</div>
