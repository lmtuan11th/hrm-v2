<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/app-contract-types', ['block' => true]);
?>
<div id="pageAppContractTypes" class="crud-page" data-entity-label="loại phụ lục hợp đồng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('AppContractTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAppContractTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalAppContractType',
        'formId' => 'formAppContractType',
        'title' => 'Thông tin loại phụ lục hợp đồng',
        'formElement' => 'AppContractTypes/form',
    ]) ?>
</div>
<script type="application/json" id="app-contract-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'appContractTypes' => $appContractTypes,
        'api' => [
            'list' => $this->Url->build(['controller' => 'AppContractTypes', 'action' => 'getAppContractTypes']),
            'view' => $this->Url->build(['controller' => 'AppContractTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'AppContractTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'AppContractTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'AppContractTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
