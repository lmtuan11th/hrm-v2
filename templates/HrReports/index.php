<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/report-grid', 'reports/hr'], ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/reports/report-grid', 'modules/reports/hr',
], ['block' => true]);
$api = [];
foreach (['options', 'employees', 'data'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action, 'report' => $report]);
}
if ($canExport) {
    $api['export'] = $this->Url->build(['action' => 'export', 'report' => $report]);
}
$statistics = in_array($report, ['employee-movements', 'workforce-structure'], true);
if ($statistics) {
    $api['detail'] = $this->Url->build(['action' => 'detail', 'report' => $report]);
}
if ($report === 'workforce-structure') {
    $this->Html->script(['/assets/jqwidgets/js/jqxdraw.js', '/assets/jqwidgets/js/jqxchart.js'], ['block' => true]);
}
if ($canProfile) {
    $api['profile'] = $this->Url->build(['controller' => 'Employees', 'action' => 'profile', 0]);
}
if ($canContract) {
    $api['contract'] = $this->Url->build(['controller' => 'Contracts', 'action' => 'details', 0]);
}
?>
<div class="crud-page" id="hrReport" data-entity-label="dòng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [['title' => 'Báo cáo'], ['title' => 'Nhân sự']],
    ]) ?>
    <div class="crud-card">
        <form id="reportFilters" autocomplete="off">
            <div class="row g-2">
                <?php foreach ($fields as $field => $definition) : ?>
                    <?php if ($field === 'org_structure_id') : ?>
                        <div class="col-12 col-sm-6 col-lg-3 crud-field">
                            <label id="reportOrg-label">Đơn vị</label>
                            <?= $this->element('Employees/organization_picker', [
                                'id' => 'reportOrg', 'field' => 'org_structure_id', 'multiple' => false,
                            ]) ?>
                        </div>
                    <?php else : ?>
                        <?= $this->element('AttendanceConfiguration/field', [
                            'prefix' => 'Report', 'field' => $field, 'definition' => $definition, 'filter' => true,
                        ]) ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center my-3">
                <button type="submit" class="crud-btn crud-btn-primary"><i class="feather icon-search" aria-hidden="true"></i> Tìm kiếm</button>
                <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search"><i class="feather icon-refresh-cw" aria-hidden="true"></i> Làm mới</button>
                <span class="me-auto" id="reportStatus" role="status"></span>
                <?php if ($canExport) : ?>
                    <button type="button" class="crud-btn crud-btn-outline" id="reportExport" disabled>
                        <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                    </button>
                <?php endif; ?>
            </div>
        </form>
        <div id="reportNotice" class="alert alert-warning" hidden></div>
        <div id="reportKpis" class="d-flex flex-wrap gap-2 mb-2"></div>
        <?php if ($report === 'employee-movements') : ?>
            <p class="text-muted mb-2">Tỷ lệ nghỉ việc = Số người nghỉ / ((Đầu kỳ + Cuối kỳ) / 2) × 100%.</p>
        <?php elseif ($report === 'workforce-structure') : ?>
            <div id="hrChart" aria-label="Cơ cấu nhân sự theo giới tính" hidden></div>
        <?php endif; ?>
        <div id="reportGrid" role="region" aria-label="Kết quả báo cáo"></div>
        <div id="reportTotals" class="mt-2" aria-live="polite"></div>
    </div>
    <?php if ($statistics) : ?>
        <div class="modal fade" id="hrDetail" tabindex="-1" aria-labelledby="hrDetailTitle">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="hrDetailTitle">Danh sách nhân viên</h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <div id="hrDetailStatus" role="status"></div>
                        <div id="hrDetailGrid"></div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script type="application/json" id="hrReportConfig"><?= json_encode(
        compact('api', 'defaults', 'report'),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
    ) ?></script>
</div>
