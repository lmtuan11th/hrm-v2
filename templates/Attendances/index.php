<?php
$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown', 'modules/attendances'], ['block' => true]);
?>
<div id="pageAttendances" class="crud-page" data-entity-label="bảng công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $attendancePermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchAttendances" autocomplete="off">
            <?= $this->element('Attendances/filters') ?>
            <div class="crud-toolbar pt-0">
                <div class="crud-toolbar-left">
                    <?php if ($attendancePermissions['calculate']): ?>
                        <button class="crud-btn crud-btn-outline" type="button" data-attendance-open-calculation>
                            <i class="feather icon-clock" aria-hidden="true"></i> Tính công
                        </button>
                        <a class="crud-btn crud-btn-outline" href="<?= h($this->Url->build(['controller' => 'Workdays', 'action' => 'index'])) ?>">
                            Phân tích ngày công
                        </a>
                    <?php endif; ?>
                </div>
                <div class="crud-toolbar-right">
                    <button class="crud-btn crud-btn-primary" type="submit">Tìm kiếm</button>
                    <button class="crud-btn crud-btn-outline" type="button" data-action="reset-search">Làm mới</button>
                </div>
            </div>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAttendances']) ?>
        <nav class="d-flex flex-wrap justify-content-end align-items-center gap-2 px-3 pb-3" aria-label="Phân trang bảng công">
            <label for="attendanceOrder" class="mb-0">Sắp xếp</label>
            <select id="attendanceOrder" class="form-select form-select-sm w-auto">
                <option value="attendance_month:DESC">Tháng mới nhất</option>
                <option value="attendance_month:ASC">Tháng cũ nhất</option>
                <option value="employee_name:ASC">Tên nhân viên A–Z</option>
                <option value="code:ASC">Mã bảng công A–Z</option>
                <option value="paid_work_day:DESC">Công hưởng lương giảm dần</option>
            </select>
            <label for="attendancePageSize" class="mb-0">Số dòng</label>
            <select id="attendancePageSize" class="form-select form-select-sm w-auto">
                <option value="20">20</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <button class="crud-btn crud-btn-outline" type="button" data-attendance-page="-1" disabled>Trước</button>
            <span data-attendance-page-label role="status"></span>
            <button class="crud-btn crud-btn-outline" type="button" data-attendance-page="1" disabled>Sau</button>
        </nav>
    </div>
    <?= $this->element('Attendances/detail') ?>
    <?php if ($attendancePermissions['create'] || $attendancePermissions['edit']): ?>
        <?= $this->element('common/modal_form', [
            'modalId' => 'modalAttendance',
            'formId' => 'formAttendance',
            'title' => $pageTitle,
            'formElement' => 'Attendances/form',
        ]) ?>
    <?php endif; ?>
    <?php if ($attendancePermissions['calculate']): ?>
        <?= $this->element('Attendances/calculation', compact('writeEnabled', 'currentMonth')) ?>
    <?php endif; ?>
</div>
<script id="AttendancesConfig" type="application/json">
<?= json_encode([
    'permissions' => $attendancePermissions,
    'currentMonth' => $currentMonth,
    'list' => $this->Url->build(['action' => 'getList']),
    'view' => $this->Url->build(['action' => 'view']),
    'add' => $this->Url->build(['action' => 'add']),
    'edit' => $this->Url->build(['action' => 'edit']),
    'delete' => $this->Url->build(['action' => 'delete']),
    'calculate' => $this->Url->build(['action' => 'calculate']),
    'options' => $this->Url->build(['action' => 'getOptions']),
    'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
