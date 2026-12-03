<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeBankAccountFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'EmployeeBankAccountFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeBankAccountFilter-bank_id_1-label">Ngân hàng 1</label>
        <div id="EmployeeBankAccountFilter-bank_id_1" data-field="bank_id_1" data-control="jqx-dropdown"
             data-catalog="banks" aria-labelledby="EmployeeBankAccountFilter-bank_id_1-label"
             data-placeholder="-- Tất cả --"></div>
    </div>
</div>
