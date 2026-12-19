<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'modules/attendance-configuration-fields', 'modules/overtime-types',
], ['block' => true]);
?>
<div id="pageOvertimeTypes" class="crud-page" data-entity-label="loại tăng ca">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchOvertimeTypes" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc tên…',
                'filterId' => 'OvertimeTypesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'OvertimeTypesFilters',
                'filterElement' => 'OvertimeTypes/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridOvertimeTypes']) ?>
        <nav class="d-flex justify-content-end align-items-center gap-2 px-3 pb-3" aria-label="Phân trang loại tăng ca">
            <button type="button" class="crud-btn crud-btn-outline" data-ot-page="-1" disabled>Trước</button>
            <span data-ot-status role="status"></span>
            <button type="button" class="crud-btn crud-btn-outline" data-ot-page="1" disabled>Sau</button>
        </nav>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalOvertimeType',
        'formId' => 'formOvertimeType',
        'title' => $pageTitle,
        'formElement' => 'OvertimeTypes/form',
    ]) ?>
</div>
<script id="OvertimeTypesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
