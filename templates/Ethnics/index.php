<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/ethnics', ['block' => true]);
?>
<div id="pageEthnics" class="crud-page" data-entity-label="dân tộc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $ethnicPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Ethnics/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEthnics']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEthnic',
        'formId' => 'formEthnic',
        'title' => 'Thông tin dân tộc',
        'formElement' => 'Ethnics/form',
    ]) ?>
</div>
<script type="application/json" id="ethnicsConfig">
    <?= json_encode([
        'permissions' => $ethnicPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Ethnics', 'action' => 'getEthnics']),
            'view' => $this->Url->build(['controller' => 'Ethnics', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Ethnics', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Ethnics', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Ethnics', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
