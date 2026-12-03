<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeQualificationFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'EmployeeQualificationFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="EmployeeQualificationFilter-graduation_id-label">Trình độ tốt nghiệp</label>
        <div id="EmployeeQualificationFilter-graduation_id" data-field="graduation_id" data-control="jqx-dropdown"
             data-catalog="graduations" aria-labelledby="EmployeeQualificationFilter-graduation_id-label"
             data-placeholder="-- Tất cả --"></div>
    </div>
</div>
