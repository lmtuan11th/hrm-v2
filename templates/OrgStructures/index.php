<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    '/assets/jqwidgets/js/jqxdatatable.js',
    '/assets/jqwidgets/js/jqxtreegrid.js',
    'common/tree-dropdown',
    'common/crud-ui',
    'modules/org-structures',
], ['block' => true]);
?>
<div id="pageOrgStructures" class="crud-page" data-entity-label="đơn vị">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('OrgStructures/search', ['canCreate' => $crudPermissions['create']]) ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridOrgStructures']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalOrgStructure',
        'formId' => 'formOrgStructure',
        'title' => 'Thông tin đơn vị tổ chức',
        'formElement' => 'OrgStructures/form',
    ]) ?>
</div>
<script type="application/json" id="orgStructuresConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'tree' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'getTree']),
            'options' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'OrgStructures', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
