<?php
declare(strict_types=1);

$monthly ??= false;
?>
<form id="contextSearch" class="p-3" autocomplete="off">
    <div class="row g-3">
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="contextMonth-label">Tháng lương <span class="crud-required">*</span></label>
            <div id="contextMonth" data-control="jqx-date" data-field="payroll_month"
                 aria-labelledby="contextMonth-label"></div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label for="contextKeyword">Từ khóa</label>
            <input id="contextKeyword" class="crud-input" type="search" name="keyword"
                   maxlength="100" placeholder="Mã hoặc họ tên">
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="contextOrg-label">Bộ phận theo kỳ</label>
            <?= $this->element('Employees/organization_picker', [
                'id' => 'contextOrg', 'field' => 'org_structure_id', 'multiple' => false,
            ]) ?>
        </div>
        <div class="col-12 col-sm-6 col-xl-3 crud-field">
            <label id="contextEmployee-label">Nhân viên</label>
            <?= $this->element('common/employee_lookup', [
                'id' => 'contextEmployee', 'field' => 'employee_id', 'required' => false,
            ]) ?>
        </div>
    </div>
    <div class="crud-advanced" hidden>
        <div class="row">
            <?php
            $fields = ['payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id']];
            if ($monthly) {
                $fields['payroll_status'] = ['Trạng thái bảng lương', 'enum', $states];
            } else {
                $fields['payroll_table_id'] = ['Mẫu bảng lương', 'reference', 'payroll_table_id'];
                $fields['status'] = ['Trạng thái dữ liệu', 'enum', $states];
            }
            foreach ($fields as $field => $definition) : ?>
                <?= $this->element('AttendanceConfiguration/field', [
                    'prefix' => 'ContextFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
                ]) ?>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-2">
        <button class="crud-btn crud-btn-primary" type="submit"><?= $monthly ? 'Tìm kiếm' : 'Kiểm tra dữ liệu' ?></button>
        <button class="crud-btn crud-btn-outline" type="button" data-action="reset-search">Làm mới</button>
        <button class="crud-btn crud-btn-outline me-auto" type="button"
                data-crud-action="filters" aria-expanded="false">
            Lọc thêm <span data-crud-filter-count hidden></span>
        </button>
        <?php if ($monthly && $canPreview) : ?>
            <button class="crud-btn crud-btn-primary" type="button" data-calculate>
                <?= $canCalculate ? 'Tính lương' : 'Xem trước' ?>
            </button>
            <?php if ($canRecalculate) : ?>
                <button class="crud-btn crud-btn-outline" type="button" data-recalculate>Tính lại</button>
            <?php endif; ?>
        <?php elseif (!$monthly && $canExport) : ?>
            <button class="crud-btn crud-btn-outline" type="button" data-export disabled>
                <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
            </button>
        <?php endif; ?>
    </div>
</form>
