<?php
declare(strict_types=1);

$references = [
    'employee_type_id' => ['Loại nhân viên', 'types'],
    'employee_group_id' => ['Nhóm nhân viên', 'groups'],
    'position_id' => ['Chức vụ', 'positions'],
    'job_title_id' => ['Chức danh', 'job_titles'],
    'location_id' => ['Nơi làm việc', 'locations'],
    'shift_id' => ['Ca làm việc', 'shifts'],
];
$selectors = [
    'violation_type' => ['Loại vi phạm', $violations],
    'minute_basis' => ['Căn cứ số phút', $bases],
    'band' => ['Phân loại tổng phút', ['' => 'Tất cả'] + $bands],
    'status' => ['Nguồn ngày công', ['' => 'Tất cả', 'Machine' => 'Máy', 'Manual' => 'Chỉnh sửa thủ công']],
];
?>
<form id="leSearch" autocomplete="off">
    <div class="row g-3">
        <?php foreach (['date_from' => 'Từ ngày', 'date_to' => 'Đến ngày'] as $field => $caption) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="le-<?= h($field) ?>-label"><?= h($caption) ?> <span class="crud-required">*</span></label>
                <div id="le-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
                     aria-labelledby="le-<?= h($field) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="leOrg-label">Bộ phận theo ngày công</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'leOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="leEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'leEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
        <?php foreach ($selectors as $field => [$caption, $options]) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label for="le-<?= h($field) ?>"><?= h($caption) ?></label>
                <select id="le-<?= h($field) ?>" name="<?= h($field) ?>" class="form-select">
                    <?php foreach ($options as $value => $text) : ?>
                        <option value="<?= h($value) ?>"><?= h($text) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="crud-advanced" hidden>
        <div class="row g-3">
            <?php foreach ($references as $field => [$caption, $source]) : ?>
                <div class="col-12 col-sm-6 col-xl-4 crud-field">
                    <label id="le-<?= h($source) ?>-label"><?= h($caption) ?></label>
                    <div id="le-<?= h($source) ?>" data-control="jqx-dropdown" data-field="<?= h($field) ?>"
                         data-options="<?= h($source) ?>" aria-labelledby="le-<?= h($source) ?>-label"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-3 mt-3 align-items-center">
        <button type="button" class="crud-btn crud-btn-outline" data-crud-action="filters" aria-expanded="false">
            Lọc thêm <span data-crud-filter-count hidden></span>
        </button>
        <small class="text-muted me-auto">Tối đa 31 ngày</small>
        <button type="submit" class="crud-btn crud-btn-primary" disabled>Tìm kiếm</button>
        <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search" disabled>Làm mới</button>
    </div>
</form>
