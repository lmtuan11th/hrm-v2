<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown', 'modules/attendance-logs',
], ['block' => true]);
?>
<div id="pageAttendanceLogs" class="crud-page" data-entity-label="nhật ký">
    <?= $this->element('common/page_header', ['title' => $pageTitle, 'breadcrumbs' => $breadcrumbs]) ?>
    <div class="crud-card">
        <form id="searchLogs" autocomplete="off">
            <div class="px-3 pt-3">
                <?= $this->element('AttendanceLogs/filters', ['prefix' => 'LogSearch', 'sync' => false]) ?>
            </div>
            <div class="crud-toolbar pt-0">
                <div class="crud-toolbar-left">
                    <?php if ($permissions['create']): ?>
                        <button type="button" class="crud-btn crud-btn-primary" data-crud-action="add">
                            <i class="feather icon-plus" aria-hidden="true"></i> Thêm nhật ký
                        </button>
                    <?php endif; ?>
                    <?php if ($permissions['sync']): ?>
                        <button type="button" class="crud-btn crud-btn-outline" data-open-sync disabled>
                            <i class="feather icon-download" aria-hidden="true"></i> Tải log từ máy chấm công
                        </button>
                    <?php endif; ?>
                </div>
                <div class="crud-toolbar-right">
                    <button type="submit" class="crud-btn crud-btn-primary">Tìm kiếm</button>
                    <button type="button" class="crud-btn crud-btn-outline" data-action="reset-search">Làm mới</button>
                </div>
            </div>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAttendanceLogs']) ?>
        <nav class="d-flex flex-wrap justify-content-end align-items-center gap-2 px-3 pb-3" aria-label="Phân trang nhật ký">
            <button type="button" class="crud-btn crud-btn-outline" data-log-page="-1" disabled>Trước</button>
            <span data-log-page-label role="status"></span>
            <button type="button" class="crud-btn crud-btn-outline" data-log-page="1" disabled>Sau</button>
        </nav>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'logModal',
        'formId' => 'logForm',
        'title' => 'Nhật ký chấm công',
        'formElement' => 'AttendanceLogs/form',
    ]) ?>
    <?php if ($permissions['sync']): ?>
        <?= $this->element('AttendanceLogs/sync_modal') ?>
    <?php endif; ?>
</div>
<script id="AttendanceLogsConfig" type="application/json">
<?= json_encode([
    'permissions' => $permissions,
    'dates' => ['date_from' => $dateFrom, 'date_to' => $dateTo],
    'list' => $this->Url->build(['action' => 'getList']),
    'options' => $this->Url->build(['action' => 'getOptions']),
    'lookup' => $this->Url->build(['action' => 'lookup']),
    'view' => $this->Url->build(['action' => 'view']),
    'add' => $this->Url->build(['action' => 'add']),
    'edit' => $this->Url->build(['action' => 'edit']),
    'delete' => $this->Url->build(['action' => 'delete']),
    'sync' => $this->Url->build(['action' => 'syncAttendanceLog']),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
