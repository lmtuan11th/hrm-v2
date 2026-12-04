<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/org-rosters',
], ['block' => true]);
?>
<div id="pageOrgRosters" class="crud-page" data-entity-label="lịch làm việc đơn vị">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchOrgRosters" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã lịch…',
                'filterId' => 'OrgRostersFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'OrgRostersFilters',
                'filterElement' => 'OrgRosters/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridOrgRosters']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalOrgRoster',
        'formId' => 'formOrgRoster',
        'title' => $pageTitle,
        'formElement' => 'OrgRosters/form',
    ]) ?>
</div>
<script id="OrgRostersConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'options' => $this->Url->build(['action' => 'getOptions']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
