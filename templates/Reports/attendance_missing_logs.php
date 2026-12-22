<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/attendance-missing-logs'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/reports/attendance-missing-logs',
], ['block' => true]);
$api = [];
$actions = [
    'getAttendanceMissingLogs',
    'getAttendanceMissingLogsOptions',
    'missingLogsEmployees',
    'getAttendanceMissingLogDetail',
];
foreach ($actions as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canExport) {
    $api['exportAttendanceMissingLogs'] = $this->Url->build(['action' => 'exportAttendanceMissingLogs']);
}
?>
<div class="crud-page" id="missingLogs" data-entity-label="dòng ngày công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => 'Kiểm tra các mốc vào, ra theo từng ca. Chọn tên nhân viên hoặc trạng thái để xem chi tiết.',
    ]) ?>
    <div class="crud-card p-3">
        <?= $this->element('Reports/AttendanceMissingLogs/filters', compact('statuses', 'maxDays')) ?>
        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
            <span role="status" id="mlStatus" class="me-auto" data-crud-summary>
                Tìm kiếm để xem các ca thiếu chấm công.
            </span>
            <?php if ($canExport) : ?>
                <button type="button" id="mlExcel" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                </button>
            <?php endif; ?>
        </div>
        <div id="mlResult" hidden>
            <div id="mlSummary"></div>
            <div class="d-flex align-items-center flex-wrap gap-3 mb-2">
                <strong id="mlBasis" class="me-auto"></strong>
                <label class="mb-0"><input type="checkbox" id="mlProfiles"> Hiện thêm 3 cột nhân sự</label>
            </div>
            <p id="mlWarning" hidden class="alert alert-warning"></p>
            <div class="ml-scroll" tabindex="0" role="region" aria-label="Thiếu chấm công theo ca">
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $field => $label) : ?>
                                <th scope="col" data-column="<?= h($field) ?>">
                                    <?= h($label) ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                <small class="text-muted me-auto">Giờ ca theo danh mục hiện tại.
                    Dấu — là chưa xác định hoặc không áp dụng. (+1) là ngày kế tiếp.</small>
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1">Trước</button>
                <span id="mlPage"></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1">Sau</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="mlDetail" tabindex="-1" aria-labelledby="mlTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mlTitle">Chi tiết chấm công</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>
<script type="application/json" id="mlConfig">
<?= json_encode(
    compact('api', 'defaults', 'maxDays'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
