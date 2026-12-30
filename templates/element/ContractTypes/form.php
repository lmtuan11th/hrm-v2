<section id="ContractTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="ContractType-code">Mã <span class="text-danger">*</span></label>
            <input id="ContractType-code" name="code" class="crud-input" type="text"
                   aria-describedby="ContractType-code-error" maxlength="32" required>
            <small id="ContractType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-contract_type_name">Tên loại hợp đồng <span class="text-danger">*</span></label>
            <input id="ContractType-contract_type_name" name="contract_type_name" class="crud-input" type="text"
                   aria-describedby="ContractType-contract_type_name-error" maxlength="100" required>
            <small id="ContractType-contract_type_name-error" class="text-danger" data-field-error="contract_type_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-contract_type">Mã phân loại hợp đồng</label>
            <input id="ContractType-contract_type" name="contract_type" class="crud-input" type="text"
                   aria-describedby="ContractType-contract_type-error" maxlength="32">
            <small id="ContractType-contract_type-error" class="text-danger" data-field-error="contract_type" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-duration_month">Thời hạn (tháng)</label>
            <input id="ContractType-duration_month" name="duration_month" class="crud-input" type="text" inputmode="decimal"
                   aria-describedby="ContractType-duration_month-error">
            <small id="ContractType-duration_month-error" class="text-danger" data-field-error="duration_month" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-is_social_ins">Áp dụng bảo hiểm xã hội</label>
            <select id="ContractType-is_social_ins" name="is_social_ins" class="crud-input" aria-describedby="ContractType-is_social_ins-error">
                <option value="">Chưa thiết lập</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="ContractType-is_social_ins-error" class="text-danger" data-field-error="is_social_ins" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-is_health_ins">Áp dụng bảo hiểm y tế</label>
            <select id="ContractType-is_health_ins" name="is_health_ins" class="crud-input" aria-describedby="ContractType-is_health_ins-error">
                <option value="">Chưa thiết lập</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="ContractType-is_health_ins-error" class="text-danger" data-field-error="is_health_ins" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-is_un_employ_ins">Áp dụng bảo hiểm thất nghiệp</label>
            <select id="ContractType-is_un_employ_ins" name="is_un_employ_ins" class="crud-input" aria-describedby="ContractType-is_un_employ_ins-error">
                <option value="">Chưa thiết lập</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="ContractType-is_un_employ_ins-error" class="text-danger" data-field-error="is_un_employ_ins" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label id="ContractType-next_contract_id-label" for="ContractType-next_contract_id">Loại hợp đồng kế tiếp</label>
            <div id="ContractType-next_contract_id" data-field="next_contract_id" data-control="jqx-dropdown" aria-labelledby="ContractType-next_contract_id-label" aria-describedby="ContractType-next_contract_id-error"></div>
            <small id="ContractType-next_contract_id-error" class="text-danger" data-field-error="next_contract_id" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-day_expire_warning">Số ngày cảnh báo hết hạn</label>
            <input id="ContractType-day_expire_warning" name="day_expire_warning" class="crud-input" type="text" inputmode="numeric"
                   aria-describedby="ContractType-day_expire_warning-error">
            <small id="ContractType-day_expire_warning-error" class="text-danger" data-field-error="day_expire_warning" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ContractType-export_id">ID cấu hình biểu mẫu</label>
            <input id="ContractType-export_id" name="export_id" class="crud-input" type="text" data-read-only disabled
                   aria-describedby="ContractType-export_id-error">
            <small id="ContractType-export_id-error" class="text-danger" data-field-error="export_id" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="ContractType-print_template_key-label">Mẫu in hợp đồng</label>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="flex-grow-1">
                    <div id="ContractType-print_template_key" data-control="jqx-dropdown"
                         <?= $printConfigured ? 'data-field="print_template_key"' : '' ?>
                         aria-labelledby="ContractType-print_template_key-label" aria-describedby="ContractType-print_template_key-error"></div>
                </div>
                <button type="button" id="previewContractTemplate" class="crud-btn crud-btn-outline" disabled>
                    <i class="feather icon-eye" aria-hidden="true"></i> Xem mẫu
                </button>
            </div>
            <?php if (!$printConfigured): ?>
                <small class="text-muted">Cần bổ sung cột print_template_key để lưu cấu hình. Bạn vẫn có thể xem mẫu.</small>
            <?php endif; ?>
            <small id="ContractType-print_template_key-error" class="text-danger" data-field-error="print_template_key" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="ContractType-description">Ghi chú</label>
            <textarea id="ContractType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="ContractType-description-error"></textarea>
            <small id="ContractType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
