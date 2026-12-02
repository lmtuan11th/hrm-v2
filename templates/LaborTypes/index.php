<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/labor-types', ['block' => true]);
?>
<div id="pageLaborTypes" class="crud-page" data-entity-label="loại lao động">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('LaborTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridLaborTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalLaborType',
        'formId' => 'formLaborType',
        'title' => 'Thông tin loại lao động',
        'formElement' => 'LaborTypes/form',
    ]) ?>
</div>
<script type="application/json" id="labor-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'LaborTypes', 'action' => 'getLaborTypes']),
            'view' => $this->Url->build(['controller' => 'LaborTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'LaborTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'LaborTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'LaborTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
