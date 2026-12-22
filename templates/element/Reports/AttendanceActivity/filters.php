<?php
declare(strict_types=1);

?>
<form id="arSearch" autocomplete="off">
    <div class="row g-3">
        <?php foreach (['date_from' => 'Từ ngày', 'date_to' => 'Đến ngày'] as $field => $caption) : ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="ar-<?= h($field) ?>-label"><?= h($caption) ?> <span class="crud-required">*</span></label>
                <div id="ar-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
                     aria-labelledby="ar-<?= h($field) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="arOrg-label">Bộ phận theo ngày công</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'arOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="arEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'arEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
        <?php $index = 0; ?>
        <?php foreach ($fields as $field => $caption) : ?>
            <?php if ($index++ === 2) : ?>
                </div>
                <div class="crud-advanced" hidden>
                <div class="row g-3">
            <?php endif; ?>
            <div class="col-12 col-sm-6 col-xl-3 crud-field">
                <label id="ar-<?= h($field) ?>-label"><?= h($caption) ?></label>
                <div id="ar-<?= h($field) ?>" data-control="jqx-dropdown" data-field="<?= h($field) ?>"
                     data-options="<?= h($field) ?>" aria-labelledby="ar-<?= h($field) ?>-label"></div>
            </div>
        <?php endforeach; ?>
        </div>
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
