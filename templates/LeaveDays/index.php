<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/leave-days',
], ['block' => true]);
?>
<div id="pageLeaveDays" class="crud-page" data-entity-label="nghỉ phép">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchLeaveDays" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã đơn…',
                'filterId' => 'LeaveDaysFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'LeaveDaysFilters',
                'filterElement' => 'LeaveDays/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridLeaveDays']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalLeaveDay',
        'formId' => 'formLeaveDay',
        'title' => $pageTitle,
        'formElement' => 'LeaveDays/form',
    ]) ?>
</div>
<script id="LeaveDaysConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
