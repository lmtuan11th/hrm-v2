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
        <div class="col-12 crud-field">
            <label for="AppContractType-app_contract_type">Phân loại phụ lục hợp đồng</label>
            <div class="d-flex align-items-center gap-2">
                <select id="AppContractType-app_contract_type" class="crud-input"
                        <?= $hasClassification ? 'name="app_contract_type"' : '' ?>
                        aria-describedby="AppContractType-app_contract_type-error">
                    <option value="">Chưa phân loại</option>
                    <?php foreach ($appContractTypes as $id => $label): ?>
                        <option value="<?= h($id) ?>" data-preview="<?= h($this->Url->build([
                            'action' => 'previewTemplate', 'appContractType' => $id,
                        ])) ?>"><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="previewAppContractTemplate" class="crud-btn crud-btn-outline">
                    <i class="feather icon-eye" aria-hidden="true"></i> Xem mẫu
                </button>
            </div>
            <?php if (!$hasClassification): ?>
                <small class="text-muted">Cần bổ sung cột app_contract_type để lưu phân loại. Bạn vẫn có thể xem mẫu.</small>
            <?php endif; ?>
            <small id="AppContractType-app_contract_type-error" class="text-danger" data-field-error="app_contract_type" hidden></small>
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
