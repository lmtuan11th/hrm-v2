<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/contract-types', ['block' => true]);
?>
<div id="pageContractTypes" class="crud-page" data-entity-label="loại hợp đồng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('ContractTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridContractTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalContractType',
        'formId' => 'formContractType',
        'title' => 'Thông tin loại hợp đồng',
        'formElement' => 'ContractTypes/form',
    ]) ?>
</div>
<script type="application/json" id="contract-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'printTemplates' => $printTemplates,
        'api' => [
            'list' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'getContractTypes']),
            'options' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'view']),
            'preview' => $this->Url->build(['action' => 'previewTemplate', 'key' => 'sample']),
            'add' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'ContractTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
