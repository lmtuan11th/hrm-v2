<?php
declare(strict_types=1);

$references = [
    'position_id' => ['Chức vụ', 'positions'],
    'job_title_id' => ['Chức danh', 'job_titles'],
    'location_id' => ['Nơi làm việc', 'locations'],
];
?>
<form id="ioSearch" autocomplete="off">
    <div class="row g-3">
        <?php foreach (['date_from' => 'Từ ngày', 'date_to' => 'Đến ngày'] as $field => $caption) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="io-<?= h($field) ?>-label"><?= h($caption) ?> <span class="crud-required">*</span></label>
                <div id="io-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
                     aria-labelledby="io-<?= h($field) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="ioOrg-label">Bộ phận theo ngày công</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'ioOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="ioEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'ioEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
        <?php foreach ($references as $field => [$caption, $source]) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="io-<?= h($source) ?>-label"><?= h($caption) ?></label>
                <div id="io-<?= h($source) ?>" data-control="jqx-dropdown" data-field="<?= h($field) ?>"
                     data-options="<?= h($source) ?>" aria-labelledby="io-<?= h($source) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="ioState">Trạng thái chấm công</label>
            <select id="ioState" name="attendance_status" class="form-select">
                <option value="">Tất cả</option>
                <?php foreach ($statuses as $value => $caption) : ?>
                    <option value="<?= h($value) ?>"><?= h($caption) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-3 mt-3 align-items-center">
        <label class="d-flex gap-2 align-items-center mb-0">
            <input type="checkbox" name="attended_only" value="1"> Chỉ có điểm danh thực tế (vào hoặc ra)
        </label>
        <small class="text-muted me-auto">Tối đa 31 ngày</small>
        <button type="submit" class="crud-btn crud-btn-primary" disabled>Tìm kiếm</button>
        <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search" disabled>Làm mới</button>
    </div>
</form>
