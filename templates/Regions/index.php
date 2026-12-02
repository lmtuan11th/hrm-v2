<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/regions', ['block' => true]);
?>
<div id="pageRegions" class="crud-page" data-entity-label="vùng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Regions/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridRegions']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalRegion',
        'formId' => 'formRegion',
        'title' => 'Thông tin vùng',
        'formElement' => 'Regions/form',
    ]) ?>
</div>
<script type="application/json" id="regionsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Regions', 'action' => 'getRegions']),
            'view' => $this->Url->build(['controller' => 'Regions', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Regions', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Regions', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Regions', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
