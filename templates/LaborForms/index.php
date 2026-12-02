<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/labor-forms', ['block' => true]);
?>
<div id="pageLaborForms" class="crud-page" data-entity-label="hình thức lao động">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('LaborForms/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridLaborForms']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalLaborForm',
        'formId' => 'formLaborForm',
        'title' => 'Thông tin hình thức lao động',
        'formElement' => 'LaborForms/form',
    ]) ?>
</div>
<script type="application/json" id="labor-formsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'getLaborForms']),
            'options' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'LaborForms', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
