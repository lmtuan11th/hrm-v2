<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/report-grid'], ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/reports/report-grid', 'modules/reports/payroll',
], ['block' => true]);
$api = [];
foreach (['options', 'employees', 'data'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action, 'report' => $report]);
}
if ($canExport) {
    $api['export'] = $this->Url->build(['action' => 'export', 'report' => $report]);
}
if ($report === 'payslips') {
    $api['slip'] = $this->Url->build(['action' => 'slip', 'id' => 0]);
    if ($canPrint) {
        $api['print'] = $this->Url->build(['action' => 'printSlip', 'id' => 0]);
    }
}
if ($canDetail && $report === 'summary') {
    $api['detail'] = $this->Url->build(['action' => 'detail']);
}
$fields = [
    'payroll_group_id' => ['Nhóm lương', 'reference', 'payroll_group_id'],
    'status' => ['Trạng thái', 'enum', $states],
    'currency_id' => ['Tiền tệ', 'reference', 'currency_id'],
];
if ($report === 'performance') {
    $fields['mode'] = ['Hình thức thưởng', 'enum', [
        'Monthly' => 'Trong lương tháng', 'Transfer' => 'Chuyển kỳ', 'Separate' => 'Tính riêng',
    ]];
}
if ($report === 'summary') {
    $groups = ['unit' => 'Đơn vị', 'group' => 'Nhóm lương'];
    if ($canDetail) {
        $groups['employee'] = 'Nhân viên';
    }
    $fields['group'] = ['Tổng hợp theo', 'enum', $groups];
}
?>
<div class="crud-page" id="payrollReport" data-entity-label="dòng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Báo cáo lương']],
    ]) ?>
    <div class="crud-card p-3">
        <form id="reportFilters" autocomplete="off">
            <div class="row g-3">
                <?php $months = $report === 'payslips' ? ['from' => 'Tháng lương'] : ['from' => 'Từ tháng', 'to' => 'Đến tháng']; ?>
                <?php foreach ($months as $field => $label) : ?>
                    <div class="col-12 col-sm-6 col-lg-3 crud-field">
                        <label id="<?= h($field) ?>-label"><?= h($label) ?></label>
                        <div id="report-<?= h($field) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
                             aria-labelledby="<?= h($field) ?>-label"></div>
                    </div>
                <?php endforeach; ?>
                <div class="col-12 col-sm-6 col-lg-3 crud-field">
                    <label id="reportOrg-label">Đơn vị</label>
                    <?= $this->element('Employees/organization_picker', [
                        'id' => 'reportOrg', 'field' => 'org_structure_id', 'multiple' => false,
                    ]) ?>
                </div>
                <?php if ($report !== 'summary' || $canDetail) : ?>
                    <div class="col-12 col-sm-6 col-lg-3 crud-field">
                        <label id="reportEmployee-label">Nhân viên</label>
                        <?= $this->element('common/employee_lookup', [
                            'id' => 'reportEmployee', 'field' => 'employee_id', 'required' => false,
                        ]) ?>
                    </div>
                <?php endif; ?>
                <?php foreach ($fields as $field => $definition) : ?>
                    <?= $this->element('AttendanceConfiguration/field', [
                        'prefix' => 'Report', 'field' => $field, 'definition' => $definition, 'filter' => true,
                    ]) ?>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center my-3">
                <button type="submit" class="crud-btn crud-btn-primary">Tìm kiếm</button>
                <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search">Làm mới</button>
                <span class="me-auto" id="reportStatus" role="status"></span>
                <?php if ($canExport) : ?>
                    <button type="button" class="crud-btn crud-btn-outline" id="reportExport" disabled>
                        <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                    </button>
                <?php endif; ?>
            </div>
        </form>
        <div id="reportNotice" class="alert alert-warning" hidden></div>
        <div id="reportGrid" role="region" aria-label="Kết quả báo cáo"></div>
        <div id="reportTotals" class="mt-2" aria-live="polite"></div>
    </div>
    <?php if ($report === 'payslips') : ?>
        <div class="modal fade crud-modal" id="payslip" tabindex="-1" aria-labelledby="slipTitle">
            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="slipTitle" class="modal-title">Phiếu lương nhân viên</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body" data-slip-content></div>
                    <div class="modal-footer">
                        <?php if ($canPrint) : ?>
                            <a class="crud-btn crud-btn-outline" target="_blank" rel="noopener" data-print>In phiếu lương</a>
                            <a class="crud-btn crud-btn-primary" data-download>Tải HTML</a>
                        <?php endif; ?>
                        <button type="button" class="crud-btn crud-btn-outline" data-bs-dismiss="modal">Đóng</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script id="payrollReportConfig" type="application/json">
<?= json_encode(compact('api', 'report', 'month', 'states'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
