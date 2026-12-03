<div class="row">
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="RewardFilter-employee_id-label">Nhân viên</label>
        <?= $this->element('common/employee_lookup', ['id' => 'RewardFilter-employee_id', 'required' => false]) ?>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="RewardFilter-reward_type_id-label">Loại khen thưởng</label>
        <div id="RewardFilter-reward_type_id" data-field="reward_type_id" data-control="jqx-dropdown"
             data-catalog="reward_types" data-placeholder="-- Tất cả --" aria-labelledby="RewardFilter-reward_type_id-label"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="RewardFilter-date_from-label">Ngày quyết định từ</label>
        <div id="RewardFilter-date_from" data-field="date_from" data-control="jqx-date" aria-labelledby="RewardFilter-date_from-label"></div>
    </div>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="RewardFilter-date_to-label">Ngày quyết định đến</label>
        <div id="RewardFilter-date_to" data-field="date_to" data-control="jqx-date" aria-labelledby="RewardFilter-date_to-label"></div>
    </div>
</div>
