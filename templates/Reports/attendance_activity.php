<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/attendance-activity'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/reports/attendance-activity',
], ['block' => true]);
$api = [];
$actions = ['options', 'employees', 'data', 'detail'];
if ($canExport) {
    $actions[] = 'export';
}
foreach ($actions as $action) {
    $api[$action] = $this->Url->build(['action' => 'activity' . ucfirst($action), 'report' => $report]);
}
?>
<div class="crud-page" id="activityReport" data-entity-label="dòng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => $description,
    ]) ?>
    <div class="crud-card p-3">
        <?= $this->element('Reports/AttendanceActivity/filters', compact('fields', 'maxDays')) ?>
        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
            <span role="status" id="arStatus" class="me-auto" data-crud-summary>
                Tìm kiếm để xem báo cáo.
            </span>
            <?php if ($canExport) : ?>
                <button type="button" id="arExcel" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                </button>
            <?php endif; ?>
        </div>
        <div id="arResult" hidden>
            <div id="arSummary"></div>
            <p id="arWarning" hidden class="alert alert-warning"></p>
            <div class="nav nav-tabs mb-2" id="arTabs" aria-label="Bảng kết quả"></div>
            <div id="arGrouping" class="mb-2" hidden>
                <button type="button" class="crud-btn crud-btn-outline" data-tab="employees">Theo nhân viên</button>
                <button type="button" class="crud-btn crud-btn-outline" data-tab="types">Theo loại</button>
            </div>
            <div class="ar-scroll" tabindex="0" role="region" aria-label="Dữ liệu báo cáo">
                <table>
                    <thead></thead>
                    <tfoot></tfoot>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                <small class="text-muted me-auto">Chọn dòng chi tiết để xem nguồn.
                    Dấu — là chưa xác định hoặc không áp dụng. Tổng chỉ cộng số đã biết trên mọi trang.</small>
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1">Trước</button>
                <span id="arPage"></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1">Sau</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="arDetail" tabindex="-1" aria-labelledby="arTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="arTitle">Chi tiết đối soát</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>
<script type="application/json" id="arConfig">
<?= json_encode(
    compact('api', 'defaults', 'maxDays', 'report'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
