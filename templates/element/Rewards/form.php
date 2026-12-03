<section class="crud-form-section">
    <h6>Thông tin quyết định</h6>
    <div class="row">
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-code-label" for="Reward-code">Mã hồ sơ <span class="crud-required" aria-hidden="true">*</span></label>
            <input id="Reward-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="Reward-code-error" required>
            <small id="Reward-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-reward_no-label" for="Reward-reward_no">Số quyết định <span class="crud-required" aria-hidden="true">*</span></label>
            <input id="Reward-reward_no" name="reward_no" type="text" maxlength="32" class="crud-input"
                   aria-describedby="Reward-reward_no-error" required>
            <small id="Reward-reward_no-error" class="text-danger" data-field-error="reward_no" hidden></small>
        </div>
        <div class="col-12 col-sm-6 crud-field">
            <label id="Reward-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'Reward-employee_id', 'field' => 'employee_id', 'required' => true,
            ]) ?>
            <small id="Reward-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-reward_type_id-label">Loại khen thưởng <span class="crud-required" aria-hidden="true">*</span></label>
            <div id="Reward-reward_type_id" data-field="reward_type_id" data-control="jqx-dropdown"
                 data-catalog="reward_types" data-placeholder="-- Chọn loại khen thưởng --"
                 aria-labelledby="Reward-reward_type_id-label" aria-describedby="Reward-reward_type_id-error" aria-required="true"></div>
            <small id="Reward-reward_type_id-error" class="text-danger" data-field-error="reward_type_id" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-department_submit-label" for="Reward-department_submit">Bộ phận đề xuất</label>
            <input id="Reward-department_submit" name="department_submit" type="text" maxlength="100" class="crud-input"
                   aria-describedby="Reward-department_submit-error">
            <small id="Reward-department_submit-error" class="text-danger" data-field-error="department_submit" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-date_issued-label">Ngày quyết định</label>
            <div id="Reward-date_issued" data-field="date_issued" data-control="jqx-date"
                 aria-labelledby="Reward-date_issued-label" aria-describedby="Reward-date_issued-error"></div>
            <small id="Reward-date_issued-error" class="text-danger" data-field-error="date_issued" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-date_effective-label">Ngày hiệu lực</label>
            <div id="Reward-date_effective" data-field="date_effective" data-control="jqx-date"
                 aria-labelledby="Reward-date_effective-label" aria-describedby="Reward-date_effective-error"></div>
            <small id="Reward-date_effective-error" class="text-danger" data-field-error="date_effective" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-date_expiry-label">Ngày hết hiệu lực</label>
            <div id="Reward-date_expiry" data-field="date_expiry" data-control="jqx-date"
                 aria-labelledby="Reward-date_expiry-label" aria-describedby="Reward-date_expiry-error"></div>
            <small id="Reward-date_expiry-error" class="text-danger" data-field-error="date_expiry" hidden></small>
        </div>
        <div class="col-12 col-lg-6 crud-field">
            <label id="Reward-reward_reason-label" for="Reward-reward_reason">Lý do khen thưởng</label>
            <textarea id="Reward-reward_reason" name="reward_reason" rows="2" maxlength="200" class="crud-input h-auto"
                      aria-describedby="Reward-reward_reason-error"></textarea>
            <small id="Reward-reward_reason-error" class="text-danger" data-field-error="reward_reason" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-reward_material-label" for="Reward-reward_material">Hiện vật / hình thức</label>
            <input id="Reward-reward_material" name="reward_material" type="text" maxlength="100" class="crud-input"
                   aria-describedby="Reward-reward_material-error">
            <small id="Reward-reward_material-error" class="text-danger" data-field-error="reward_material" hidden></small>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 crud-field">
            <label id="Reward-reward_value-label" for="Reward-reward_value">Giá trị khen thưởng</label>
            <input id="Reward-reward_value" name="reward_value" type="text" maxlength="19" class="crud-input" inputmode="decimal"
                   aria-describedby="Reward-reward_value-error">
            <small id="Reward-reward_value-error" class="text-danger" data-field-error="reward_value" hidden></small>
        </div>
        <div class="col-12 col-lg-6 crud-field">
            <label id="Reward-description-label" for="Reward-description">Ghi chú</label>
            <textarea id="Reward-description" name="description" rows="2" maxlength="100" class="crud-input h-auto"
                      aria-describedby="Reward-description-error"></textarea>
            <small id="Reward-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
<section class="crud-form-section">
    <h6>Tệp đính kèm</h6>
    <div data-attachment-input class="crud-field">
        <label for="Reward-attachment">PDF, JPG, PNG hoặc DOCX, tối đa 10 MB</label>
        <input id="Reward-attachment" type="file" name="attachment" class="form-control form-control-sm"
               accept=".pdf,.jpg,.png,.docx" aria-describedby="Reward-attachment-error">
        <small id="Reward-attachment-error" class="text-danger" data-field-error="attachment" hidden></small>
    </div>
    <div data-attachment-current hidden>
        <a data-attachment-download target="_blank" rel="noopener">Tải tệp đang lưu</a>
        <div data-attachment-remove class="mt-2">
            <label><input name="remove_attachment" type="checkbox" value="1"> Gỡ tệp khi lưu</label>
        </div>
    </div>
</section>
