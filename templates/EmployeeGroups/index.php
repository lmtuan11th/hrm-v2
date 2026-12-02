<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/employee-groups', ['block' => true]);
?>
<div id="pageEmployeeGroups" class="crud-page" data-entity-label="nhóm nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('EmployeeGroups/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployeeGroups']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEmployeeGroup',
        'formId' => 'formEmployeeGroup',
        'title' => 'Thông tin nhóm nhân viên',
        'formElement' => 'EmployeeGroups/form',
    ]) ?>
</div>
<script type="application/json" id="employee-groupsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'EmployeeGroups', 'action' => 'getEmployeeGroups']),
            'view' => $this->Url->build(['controller' => 'EmployeeGroups', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'EmployeeGroups', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'EmployeeGroups', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'EmployeeGroups', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
