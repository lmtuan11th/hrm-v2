<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/attendance-in-out'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/reports/attendance-in-out',
], ['block' => true]);
$api = [];
foreach (['getAttendanceInOut', 'getAttendanceInOutOptions', 'inOutEmployees'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canExport) {
    $api['exportAttendanceInOut'] = $this->Url->build(['action' => 'exportAttendanceInOut']);
}
$columns = [
    'number' => 'STT',
    'employee_code' => 'Mã NV',
    'employee_name' => 'Tên nhân viên',
    'org_structure_name' => 'Bộ phận',
    'position_name' => 'Chức vụ',
    'job_title_name' => 'Chức danh',
    'location_name' => 'Nơi làm việc',
    'work_date' => 'Ngày công',
    'in_time' => 'Giờ vào',
    'out_time' => 'Giờ ra',
    'work_hours' => 'Số giờ',
    'status_label' => 'Trạng thái chấm công',
    'day_label' => 'Loại ngày',
    'leave_code' => 'Loại nghỉ',
    'shift_code' => 'Mã ca',
    'shift_hours' => 'Giờ chuẩn ca',
];
?>
<div class="crud-page" id="inOut" data-entity-label="dòng ngày công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => 'Tra cứu giờ đã phân tích theo từng ca. Chỉ hiển thị ngày công đã lưu.',
    ]) ?>
    <div class="crud-card p-3">
        <?= $this->element('Reports/AttendanceInOut/filters', compact('statuses', 'canExport')) ?>
        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
            <span role="status" id="ioStatus" class="me-auto" data-crud-summary>Tìm kiếm để xem giờ vào/ra.</span>
            <?php if ($canExport) : ?>
                <select id="ioLayout" class="form-select w-auto" aria-label="Định dạng Excel">
                    <option value="vertical">Theo dòng (dọc)</option>
                    <option value="horizontal">Theo ngày (ngang)</option>
                </select>
                <button type="button" id="ioExcel" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                </button>
            <?php endif; ?>
        </div>
        <div id="ioResult" hidden>
            <div id="ioSummary"></div>
            <p id="ioWarning" hidden class="alert alert-warning"></p>
            <div class="io-scroll" tabindex="0" role="region" aria-label="Giờ vào/ra theo ca">
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $field => $label) : ?>
                                <th scope="col" data-column="<?= h($field) ?>">
                                    <?php if (isset($sorts[$field])) : ?>
                                        <button type="button" data-sort="<?= h($field) ?>"><?= h($label) ?></button>
                                    <?php else : ?>
                                        <?= h($label) ?>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
                <small class="text-muted me-auto">Tổng trên mọi trang, chỉ cộng giờ đã biết. Dấu — là chưa xác định.
                    (+1) là ngày kế tiếp. Số giờ hiển thị theo hệ thập phân.</small>
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1">Trước</button>
                <span id="ioPage"></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1">Sau</button>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="ioConfig">
<?= json_encode(
    compact('api', 'defaults'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
