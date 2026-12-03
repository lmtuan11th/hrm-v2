<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeCertificateFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'EmployeeCertificateFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label for="EmployeeCertificateFilter-is_practicing">Chứng chỉ hành nghề</label>
        <select id="EmployeeCertificateFilter-is_practicing" name="is_practicing" class="crud-input">
            <option value="">-- Tất cả --</option>
            <option value="1">Có</option>
            <option value="0">Không</option>
        </select>
    </div>
</div>
