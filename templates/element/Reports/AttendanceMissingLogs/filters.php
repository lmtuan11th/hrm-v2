<?php
declare(strict_types=1);

$references = [
    'employee_type_id' => ['Loại nhân viên', 'types'],
    'employee_group_id' => ['Nhóm nhân viên', 'groups'],
    'position_id' => ['Chức vụ', 'positions'],
    'job_title_id' => ['Chức danh', 'job_titles'],
    'location_id' => ['Nơi làm việc', 'locations'],
];
$selectors = [
    'review' => ['Đối soát', ['' => 'Tất cả', '1' => 'Cần đối soát', '0' => 'Không cần đối soát']],
    'adjustment' => ['Nguồn ngày công', ['' => 'Tất cả', 'Machine' => 'Máy', 'Manual' => 'Chỉnh sửa thủ công']],
];
$flags = [
    'include_not_analyzed' => 'Ngày chưa phân tích',
    'include_pending' => 'Ca chưa đến giờ kiểm tra',
    'include_not_required' => 'Ngày miễn chấm công',
];
?>
<form id="mlSearch" autocomplete="off">
    <div class="row g-3">
        <?php foreach (['date_from' => 'Từ ngày', 'date_to' => 'Đến ngày'] as $field => $caption) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="ml-<?= h($field) ?>-label"><?= h($caption) ?> <span class="crud-required">*</span></label>
                <div id="ml-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
                     aria-labelledby="ml-<?= h($field) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="mlOrg-label">Bộ phận theo ngày công</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'mlOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="mlEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'mlEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="ml-status">Loại thiếu chấm công</label>
            <select id="ml-status" name="status" class="form-select">
                <option value="">Thiếu và bất thường</option>
                <option value="all">Tất cả trạng thái</option>
                <?php foreach ($statuses as $status) : ?>
                    <option value="<?= h($status->value) ?>"><?= h($status->label()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="ml-shifts-label">Ca làm việc</label>
            <div id="ml-shifts" data-control="jqx-dropdown" data-field="shift_id"
                 data-options="shifts" aria-labelledby="ml-shifts-label"></div>
        </div>
    </div>
    <div class="crud-advanced" hidden>
        <div class="row g-3">
            <?php foreach ($references as $field => [$caption, $source]) : ?>
                <div class="col-12 col-sm-6 col-xl-3 crud-field">
                    <label id="ml-<?= h($source) ?>-label"><?= h($caption) ?></label>
                    <div id="ml-<?= h($source) ?>" data-control="jqx-dropdown" data-field="<?= h($field) ?>"
                         data-options="<?= h($source) ?>" aria-labelledby="ml-<?= h($source) ?>-label"></div>
                </div>
            <?php endforeach; ?>
            <?php foreach ($selectors as $field => [$caption, $options]) : ?>
                <div class="col-12 col-sm-6 col-xl-3 crud-field">
                    <label for="ml-<?= h($field) ?>"><?= h($caption) ?></label>
                    <select id="ml-<?= h($field) ?>" name="<?= h($field) ?>" class="form-select">
                        <?php foreach ($options as $value => $text) : ?>
                            <option value="<?= h($value) ?>"><?= h($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
        <fieldset class="mt-3 d-flex flex-wrap gap-3">
            <legend class="fs-6 mb-0">Hiện thêm khi chọn “Thiếu và bất thường”</legend>
            <?php foreach ($flags as $field => $caption) : ?>
                <label><input type="checkbox" name="<?= h($field) ?>" value="1"> <?= h($caption) ?></label>
            <?php endforeach; ?>
        </fieldset>
    </div>
    <div class="d-flex flex-wrap gap-3 mt-3 align-items-center">
        <button type="button" class="crud-btn crud-btn-outline" data-crud-action="filters" aria-expanded="false">
            Lọc thêm
        </button>
        <small class="text-muted me-auto">Tối đa <?= h($maxDays) ?> ngày</small>
        <button type="submit" class="crud-btn crud-btn-primary" disabled>Tìm kiếm</button>
        <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search" disabled>Làm mới</button>
    </div>
</form>
