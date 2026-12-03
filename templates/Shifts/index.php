<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'modules/attendance-configuration-fields', 'modules/shifts',
], ['block' => true]);
?>
<div id="pageShifts" class="crud-page" data-entity-label="ca làm việc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchShifts" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc tên…',
                'filterId' => 'ShiftsFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'ShiftsFilters',
                'filterElement' => 'Shifts/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridShifts']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalShift',
        'formId' => 'formShift',
        'title' => $pageTitle,
        'formElement' => 'Shifts/form',
    ]) ?>
</div>
<script id="ShiftsConfig" type="application/json">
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
