<?php
$textFields = [
    'code' => ['Mã nhân viên', 32],
    'employee_name' => ['Họ và tên', 100],
    'mobile_phone' => ['Điện thoại', 32],
];
$dropdowns = [
    'location_id' => ['Địa điểm làm việc', 'locations'],
    'position_id' => ['Vị trí công việc', 'positions'],
    'job_title_id' => ['Chức danh công việc', 'job_titles'],
    'status' => ['Trạng thái', 'employee_statuses'],
];
$dates = [
    'date_from' => 'Ngày vào làm từ',
    'date_to' => 'Ngày vào làm đến',
    'date_effective_from' => 'Ngày hiệu lực từ',
    'date_effective_to' => 'Ngày hiệu lực đến',
];
?>
<?php if (!empty($primary)): ?>
    <div class="employee-filters">
        <div class="crud-field">
            <label id="employeeFilter-org-label">Đơn vị tổ chức</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'employeeFilter-org', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <?php foreach ($dropdowns as $key => [$label, $source]): ?>
            <div class="crud-field">
                <label id="employeeFilter-<?= h($key) ?>-label"><?= h($label) ?></label>
                <div id="employeeFilter-<?= h($key) ?>" data-field="<?= h($key) ?>" data-control="jqx-dropdown"
                     data-option-type="<?= h($source) ?>" aria-labelledby="employeeFilter-<?= h($key) ?>-label"></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
<div class="row">
    <?php foreach ($textFields as $key => [$label, $length]): ?>
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
            <label for="employeeFilter-<?= h($key) ?>"><?= h($label) ?></label>
            <input id="employeeFilter-<?= h($key) ?>" name="<?= h($key) ?>" class="crud-input" maxlength="<?= $length ?>">
        </div>
    <?php endforeach; ?>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
        <label id="employeeFilter-employee_type_id-label">Loại nhân viên</label>
        <div id="employeeFilter-employee_type_id" data-field="employee_type_id" data-control="jqx-dropdown"
             data-option-type="employee_types" aria-labelledby="employeeFilter-employee_type_id-label"></div>
    </div>
    <?php foreach ($dates as $key => $label): ?>
        <div class="col-12 col-sm-6 col-lg-4 col-xl-3 crud-field">
            <label id="employeeFilter-<?= h($key) ?>-label"><?= h($label) ?></label>
            <div id="employeeFilter-<?= h($key) ?>" data-field="<?= h($key) ?>" data-control="jqx-date"
                 aria-labelledby="employeeFilter-<?= h($key) ?>-label"></div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
