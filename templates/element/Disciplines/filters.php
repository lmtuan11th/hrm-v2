<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="DisciplineFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'DisciplineFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="DisciplineFilter-discipline_type_id-label">Loại kỷ luật</label>
        <div id="DisciplineFilter-discipline_type_id" data-field="discipline_type_id" data-control="jqx-dropdown"
             data-catalog="discipline_types" data-placeholder="-- Tất cả --" aria-labelledby="DisciplineFilter-discipline_type_id-label"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="DisciplineFilter-date_from-label">Ngày quyết định từ</label>
        <div id="DisciplineFilter-date_from" data-field="date_from" data-control="jqx-date" aria-labelledby="DisciplineFilter-date_from-label"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="DisciplineFilter-date_to-label">Ngày quyết định đến</label>
        <div id="DisciplineFilter-date_to" data-field="date_to" data-control="jqx-date" aria-labelledby="DisciplineFilter-date_to-label"></div>
    </div>
</div>
