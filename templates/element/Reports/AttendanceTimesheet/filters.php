<?php
declare(strict_types=1);

?>
<form id="tsSearch" class="p-3" autocomplete="off">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="tsMonth-label">Tháng công <span class="crud-required">*</span></label>
            <div id="tsMonth" data-control="jqx-date" data-field="attendance_month"
                 aria-labelledby="tsMonth-label"></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="tsKeyword">Từ khóa</label>
            <input id="tsKeyword" class="crud-input" type="search" name="keyword"
                   maxlength="100" placeholder="Mã hoặc họ tên">
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="tsOrg-label">Đơn vị theo kỳ</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'tsOrg', 'field' => 'org_structure_ids', 'multiple' => true,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="tsEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'tsEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
    </div>
    <div class="crud-advanced" hidden>
        <div class="row g-3">
            <?php foreach (
            [
                'location_ids' => ['Địa điểm', 'locations'],
                'employee_type_ids' => ['Loại nhân viên', 'types'],
                'grade_ids' => ['Phương thức tính công', 'grades'],
            ] as $field => [$label, $source]
) : ?>
                <div class="col-12 col-sm-6 col-xl-4 crud-field">
                    <label id="ts-<?= h($source) ?>-label"><?= h($label) ?></label>
                    <div id="ts-<?= h($source) ?>" data-control="jqx-multi-dropdown" data-field="<?= h($field) ?>"
                         data-options="<?= h($source) ?>" aria-labelledby="ts-<?= h($source) ?>-label"></div>
                </div>
            <?php endforeach; ?>
            <?php foreach (
            [
                'contract_status' => ['Tình trạng hợp đồng', $contracts],
                'state' => ['Dữ liệu bảng công', $states],
            ] as $field => [$label, $options]
) : ?>
                <div class="col-12 col-sm-6 col-xl-4 crud-field">
                    <label for="ts-<?= h($field) ?>"><?= h($label) ?></label>
                    <select id="ts-<?= h($field) ?>" name="<?= h($field) ?>" class="form-select">
                        <option value="">Tất cả</option>
                        <?php foreach ($options as $value => $caption) : ?>
                            <option value="<?= h($value) ?>"><?= h($caption) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2">
        <button class="crud-btn crud-btn-primary" type="submit">Tìm kiếm</button>
        <button class="crud-btn crud-btn-outline" type="button" data-action="reset-search">Làm mới</button>
        <button type="button" class="crud-btn crud-btn-outline me-auto"
                data-crud-action="filters" aria-expanded="false">
            Lọc thêm <span data-crud-filter-count hidden></span>
        </button>
        <button type="button" id="tsSymbols" class="crud-btn crud-btn-outline">Ký hiệu công</button>
        <?php if ($canExport) : ?>
            <button type="button" id="tsExcel" class="crud-btn crud-btn-primary" disabled>
                <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
            </button>
        <?php endif; ?>
    </div>
</form>
