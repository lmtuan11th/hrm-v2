<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css(['common/crud-ui', 'reports/attendance-late-early'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/reports/attendance-late-early',
], ['block' => true]);
$api = [];
foreach (['getAttendanceLateEarly', 'getAttendanceLateEarlyOptions', 'lateEarlyEmployees'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canExport) {
    $api['exportAttendanceLateEarly'] = $this->Url->build(['action' => 'exportAttendanceLateEarly']);
}
?>
<div class="crud-page" id="lateEarly" data-entity-label="dòng ngày công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => 'Đối chiếu giờ gốc, giờ đã xử lý và số phút trước hoặc sau làm tròn theo từng ca.',
    ]) ?>
    <div class="crud-card p-3">
        <?= $this->element('Reports/AttendanceLateEarly/filters', compact('violations', 'bases', 'bands')) ?>
        <div class="mt-3 d-flex flex-wrap gap-2 align-items-center">
            <span role="status" id="leStatus" class="me-auto" data-crud-summary>
                Tìm kiếm để xem số phút đi trễ, về sớm.
            </span>
            <?php if ($canExport) : ?>
                <button type="button" id="leExcel" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                </button>
            <?php endif; ?>
        </div>
        <div id="leResult" hidden>
            <div id="leSummary"></div>
            <div class="d-flex align-items-center flex-wrap gap-3 mb-2">
                <strong id="leBasis" class="me-auto"></strong>
                <label class="mb-0"><input type="checkbox" id="leProfiles"> Hiện thêm 5 cột nhân sự</label>
            </div>
            <p id="leWarning" hidden class="alert alert-warning"></p>
            <div class="le-scroll" tabindex="0" role="region" aria-label="Đi trễ, về sớm theo ca">
                <table>
                    <thead>
                        <tr>
                            <?php foreach ($columns as $field => $label) : ?>
                                <th scope="col" data-column="<?= h($field) ?>">
                                    <?php if (in_array($field, $sorts, true)) : ?>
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
                <small class="text-muted me-auto">Tổng mọi trang chỉ cộng phút đã xác định.
                    Dấu — là chưa xác định hoặc không áp dụng. (+1) là ngày kế tiếp.</small>
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1">Trước</button>
                <span id="lePage"></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1">Sau</button>
            </div>
        </div>
    </div>
</div>
<script type="application/json" id="leConfig">
<?= json_encode(
    compact('api', 'defaults'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
