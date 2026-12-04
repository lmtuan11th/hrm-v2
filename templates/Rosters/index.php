<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/rosters',
], ['block' => true]);
?>
<div id="pageRosters" class="crud-page" data-entity-label="lịch làm việc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchRosters" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã lịch…',
                'filterId' => 'RostersFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'RostersFilters',
                'filterElement' => 'Rosters/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridRosters']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalRoster',
        'formId' => 'formRoster',
        'title' => $pageTitle,
        'formElement' => 'Rosters/form',
    ]) ?>
</div>
<script id="RostersConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'rosterTypes' => \App\Model\Table\RostersTable::TYPES,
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
