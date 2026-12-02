<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/employee-levels', ['block' => true]);
?>
<div id="pageEmployeeLevels" class="crud-page" data-entity-label="cấp bậc nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('EmployeeLevels/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployeeLevels']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEmployeeLevel',
        'formId' => 'formEmployeeLevel',
        'title' => 'Thông tin cấp bậc nhân viên',
        'formElement' => 'EmployeeLevels/form',
    ]) ?>
</div>
<script type="application/json" id="employee-levelsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'EmployeeLevels', 'action' => 'getEmployeeLevels']),
            'view' => $this->Url->build(['controller' => 'EmployeeLevels', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'EmployeeLevels', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'EmployeeLevels', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'EmployeeLevels', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
