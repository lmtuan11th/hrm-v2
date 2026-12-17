<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/attendance-timesheet'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
'modules/reports/attendance-timesheet',
], ['block' => true]);
$api = [];
foreach (
    [
    'getAttendanceTimesheet',
    'getAttendanceTimesheetOptions',
    'getAttendanceTimesheetLegend',
    'getAttendanceDayDetail',
    'timesheetEmployees',
    ] as $action
) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canExport) {
    $api['exportAttendanceTimesheet'] = $this->Url->build(['action' => 'exportAttendanceTimesheet']);
}
?>
<div class="crud-page" id="timesheet" data-entity-label="nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => 'Tra cứu kết quả đã lưu theo kỳ. Chọn ô ngày để xem chi tiết và đối soát.',
    ]) ?>
    <div class="crud-card">
        <?= $this->element('Reports/AttendanceTimesheet/filters', compact('states', 'contracts', 'canExport')) ?>
        <div class="px-3 pb-3">
            <div id="tsPeriod" hidden class="mb-3">
                <label for="tsRange">Kỳ công trong kết quả</label>
                <select id="tsRange" class="form-select w-auto"></select>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 justify-content-between">
                <strong id="tsHeading"></strong>
                <span id="tsStatus" role="status" data-crud-summary>Tìm kiếm để xem bảng chấm công.</span>
            </div>
            <div id="tsResult" hidden>
                <div id="tsKpi" class="ts-kpi"></div>
                <div class="ts-scroll" tabindex="0" role="region" aria-label="Bảng chấm công">
                    <table class="ts-table"><thead></thead><tbody></tbody></table>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
                    <small class="text-muted me-auto" id="tsStamp"></small>
                    <button type="button" class="crud-btn crud-btn-outline" data-step="-1">Trước</button>
                    <span id="tsPage"></span>
                    <button type="button" class="crud-btn crud-btn-outline" data-step="1">Sau</button>
                </div>
                <small class="text-muted d-block mt-2">
                    Tổng chỉ cộng số đã biết trên mọi trang. Dấu — biểu thị chưa xác định.
                    Chưa có quy tắc quy đổi công trừ. Hợp đồng xét theo ngày cuối kỳ.
                    OFF là nghỉ theo lịch. Chọn tên nhân viên để xem cảnh báo và chênh lệch.
                </small>
            </div>
        </div>
    </div>
    <?= $this->element('Reports/AttendanceTimesheet/legend') ?>
    <div class="modal fade" id="tsDetail" tabindex="-1" aria-labelledby="tsDetailTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="tsDetailTitle" class="modal-title"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body"></div>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="tsConfig">
<?= json_encode(
    compact('api', 'month'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
