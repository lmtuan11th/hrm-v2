<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/fault-types', ['block' => true]);
?>
<div id="pageFaultTypes" class="crud-page" data-entity-label="loại vi phạm">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('FaultTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridFaultTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalFaultType',
        'formId' => 'formFaultType',
        'title' => 'Thông tin loại vi phạm',
        'formElement' => 'FaultTypes/form',
    ]) ?>
</div>
<script type="application/json" id="fault-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'FaultTypes', 'action' => 'getFaultTypes']),
            'view' => $this->Url->build(['controller' => 'FaultTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'FaultTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'FaultTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'FaultTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
