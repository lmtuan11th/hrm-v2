<section class="crud-form-section">
    <h6>Thông tin chung</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-code-label" for="EmployeeBankAccount-code">Mã hồ sơ</label>
            <input id="EmployeeBankAccount-code" name="code" type="text" maxlength="32" class="crud-input"
                   aria-describedby="EmployeeBankAccount-code-error">
            <small id="EmployeeBankAccount-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeBankAccount-employee_id-label">Nhân viên <span class="crud-required" aria-hidden="true">*</span></label>
            <?= $this->element('common/employee_lookup', ['id' => 'EmployeeBankAccount-employee_id', 'required' => true]) ?>
            <small id="EmployeeBankAccount-employee_id-error" class="text-danger" data-field-error="employee_id" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-is_transfer-label" for="EmployeeBankAccount-is_transfer">Chuyển khoản</label>
            <select id="EmployeeBankAccount-is_transfer" name="is_transfer" class="crud-input" aria-describedby="EmployeeBankAccount-is_transfer-error">
                <option value="">Chưa xác định</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="EmployeeBankAccount-is_transfer-error" class="text-danger" data-field-error="is_transfer" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-is_cash-label" for="EmployeeBankAccount-is_cash">Tiền mặt</label>
            <select id="EmployeeBankAccount-is_cash" name="is_cash" class="crud-input" aria-describedby="EmployeeBankAccount-is_cash-error">
                <option value="">Chưa xác định</option>
                <option value="1">Có</option>
                <option value="0">Không</option>
            </select>
            <small id="EmployeeBankAccount-is_cash-error" class="text-danger" data-field-error="is_cash" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label id="EmployeeBankAccount-description-label" for="EmployeeBankAccount-description">Ghi chú</label>
            <textarea id="EmployeeBankAccount-description" name="description" class="crud-input h-auto" rows="2" maxlength="100"
                      aria-describedby="EmployeeBankAccount-description-error"></textarea>
            <small id="EmployeeBankAccount-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
<section class="crud-form-section">
    <h6>Tài khoản thứ nhất</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-bank_id_1-label">Ngân hàng 1</label>
            <div id="EmployeeBankAccount-bank_id_1" data-field="bank_id_1" data-control="jqx-dropdown"
                 data-catalog="banks" aria-labelledby="EmployeeBankAccount-bank_id_1-label"
                 data-placeholder="-- Chọn ngân hàng 1 --"></div>
            <small id="EmployeeBankAccount-bank_id_1-error" class="text-danger" data-field-error="bank_id_1" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-bank_branch_1-label" for="EmployeeBankAccount-bank_branch_1">Chi nhánh</label>
            <input id="EmployeeBankAccount-bank_branch_1" name="bank_branch_1" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-bank_branch_1-error">
            <small id="EmployeeBankAccount-bank_branch_1-error" class="text-danger" data-field-error="bank_branch_1" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-account_name-label" for="EmployeeBankAccount-account_name">Chủ tài khoản</label>
            <input id="EmployeeBankAccount-account_name" name="account_name" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-account_name-error">
            <small id="EmployeeBankAccount-account_name-error" class="text-danger" data-field-error="account_name" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-account_no-label" for="EmployeeBankAccount-account_no">Số tài khoản</label>
            <input id="EmployeeBankAccount-account_no" name="account_no" type="text" maxlength="100" class="crud-input" autocomplete="off"
                   aria-describedby="EmployeeBankAccount-account_no-error">
            <small id="EmployeeBankAccount-account_no-error" class="text-danger" data-field-error="account_no" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-iban-label" for="EmployeeBankAccount-iban">IBAN</label>
            <input id="EmployeeBankAccount-iban" name="iban" type="text" maxlength="100" class="crud-input" autocomplete="off"
                   aria-describedby="EmployeeBankAccount-iban-error">
            <small id="EmployeeBankAccount-iban-error" class="text-danger" data-field-error="iban" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-swift_code-label" for="EmployeeBankAccount-swift_code">SWIFT</label>
            <input id="EmployeeBankAccount-swift_code" name="swift_code" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-swift_code-error">
            <small id="EmployeeBankAccount-swift_code-error" class="text-danger" data-field-error="swift_code" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-sort_code-label" for="EmployeeBankAccount-sort_code">Sort code</label>
            <input id="EmployeeBankAccount-sort_code" name="sort_code" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-sort_code-error">
            <small id="EmployeeBankAccount-sort_code-error" class="text-danger" data-field-error="sort_code" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeBankAccount-date_expiry_1-label">Ngày hết hạn</label>
            <div id="EmployeeBankAccount-date_expiry_1" data-field="date_expiry_1" data-control="jqx-date" data-format="datetime"
                 aria-labelledby="EmployeeBankAccount-date_expiry_1-label" aria-describedby="EmployeeBankAccount-date_expiry_1-error"></div>
            <small id="EmployeeBankAccount-date_expiry_1-error" class="text-danger" data-field-error="date_expiry_1" hidden></small>
        </div>
    </div>
</section>
<section class="crud-form-section">
    <h6>Tài khoản thứ hai</h6>
    <div class="row">
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-bank_id_2-label">Ngân hàng 2</label>
            <div id="EmployeeBankAccount-bank_id_2" data-field="bank_id_2" data-control="jqx-dropdown"
                 data-catalog="banks" aria-labelledby="EmployeeBankAccount-bank_id_2-label"
                 data-placeholder="-- Chọn ngân hàng 2 --"></div>
            <small id="EmployeeBankAccount-bank_id_2-error" class="text-danger" data-field-error="bank_id_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-bank_branch_2-label" for="EmployeeBankAccount-bank_branch_2">Chi nhánh</label>
            <input id="EmployeeBankAccount-bank_branch_2" name="bank_branch_2" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-bank_branch_2-error">
            <small id="EmployeeBankAccount-bank_branch_2-error" class="text-danger" data-field-error="bank_branch_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-account_name_2-label" for="EmployeeBankAccount-account_name_2">Chủ tài khoản</label>
            <input id="EmployeeBankAccount-account_name_2" name="account_name_2" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-account_name_2-error">
            <small id="EmployeeBankAccount-account_name_2-error" class="text-danger" data-field-error="account_name_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-account_no_2-label" for="EmployeeBankAccount-account_no_2">Số tài khoản</label>
            <input id="EmployeeBankAccount-account_no_2" name="account_no_2" type="text" maxlength="100" class="crud-input" autocomplete="off"
                   aria-describedby="EmployeeBankAccount-account_no_2-error">
            <small id="EmployeeBankAccount-account_no_2-error" class="text-danger" data-field-error="account_no_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-iban_2-label" for="EmployeeBankAccount-iban_2">IBAN</label>
            <input id="EmployeeBankAccount-iban_2" name="iban_2" type="text" maxlength="100" class="crud-input" autocomplete="off"
                   aria-describedby="EmployeeBankAccount-iban_2-error">
            <small id="EmployeeBankAccount-iban_2-error" class="text-danger" data-field-error="iban_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-swift_code_2-label" for="EmployeeBankAccount-swift_code_2">SWIFT</label>
            <input id="EmployeeBankAccount-swift_code_2" name="swift_code_2" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-swift_code_2-error">
            <small id="EmployeeBankAccount-swift_code_2-error" class="text-danger" data-field-error="swift_code_2" hidden></small>
        </div>
        <div class="col-sm-6 col-lg-4 crud-field">
            <label id="EmployeeBankAccount-sort_code_2-label" for="EmployeeBankAccount-sort_code_2">Sort code</label>
            <input id="EmployeeBankAccount-sort_code_2" name="sort_code_2" type="text" maxlength="100" class="crud-input"
                   aria-describedby="EmployeeBankAccount-sort_code_2-error">
            <small id="EmployeeBankAccount-sort_code_2-error" class="text-danger" data-field-error="sort_code_2" hidden></small>
        </div>
        <div class="col-sm-6 crud-field">
            <label id="EmployeeBankAccount-date_expiry_2-label">Ngày hết hạn</label>
            <div id="EmployeeBankAccount-date_expiry_2" data-field="date_expiry_2" data-control="jqx-date" data-format="datetime"
                 aria-labelledby="EmployeeBankAccount-date_expiry_2-label" aria-describedby="EmployeeBankAccount-date_expiry_2-error"></div>
            <small id="EmployeeBankAccount-date_expiry_2-error" class="text-danger" data-field-error="date_expiry_2" hidden></small>
        </div>
    </div>
</section>
