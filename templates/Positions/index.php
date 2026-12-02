<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/positions', ['block' => true]);
?>
<div id="pagePositions" class="crud-page" data-entity-label="vị trí công việc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Positions/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridPositions']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalPosition',
        'formId' => 'formPosition',
        'title' => 'Thông tin vị trí công việc',
        'formElement' => 'Positions/form',
    ]) ?>
</div>
<script type="application/json" id="positionsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Positions', 'action' => 'getPositions']),
            'options' => $this->Url->build(['controller' => 'Positions', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'Positions', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Positions', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Positions', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Positions', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
