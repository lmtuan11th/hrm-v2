<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/employee-types', ['block' => true]);
?>
<div id="pageEmployeeTypes" class="crud-page" data-entity-label="loại nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('EmployeeTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployeeTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEmployeeType',
        'formId' => 'formEmployeeType',
        'title' => 'Thông tin loại nhân viên',
        'formElement' => 'EmployeeTypes/form',
    ]) ?>
</div>
<script type="application/json" id="employee-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'EmployeeTypes', 'action' => 'getEmployeeTypes']),
            'view' => $this->Url->build(['controller' => 'EmployeeTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'EmployeeTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'EmployeeTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'EmployeeTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
