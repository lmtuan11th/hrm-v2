<section id="AppContractTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="AppContractType-code">Mã <span class="text-danger">*</span></label>
            <input id="AppContractType-code" name="code" class="crud-input" type="text"
                   aria-describedby="AppContractType-code-error" maxlength="32" required>
            <small id="AppContractType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="AppContractType-app_contract_type_name">Tên loại phụ lục hợp đồng <span class="text-danger">*</span></label>
            <input id="AppContractType-app_contract_type_name" name="app_contract_type_name" class="crud-input" type="text"
                   aria-describedby="AppContractType-app_contract_type_name-error" maxlength="100" required>
            <small id="AppContractType-app_contract_type_name-error" class="text-danger" data-field-error="app_contract_type_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="AppContractType-export_id">ID cấu hình biểu mẫu</label>
            <input id="AppContractType-export_id" name="export_id" class="crud-input" type="text" data-read-only disabled
                   aria-describedby="AppContractType-export_id-error">
            <small id="AppContractType-export_id-error" class="text-danger" data-field-error="export_id" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="AppContractType-description">Ghi chú</label>
            <textarea id="AppContractType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="AppContractType-description-error"></textarea>
            <small id="AppContractType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
