<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/reward-types', ['block' => true]);
?>
<div id="pageRewardTypes" class="crud-page" data-entity-label="loại khen thưởng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('RewardTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridRewardTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalRewardType',
        'formId' => 'formRewardType',
        'title' => 'Thông tin loại khen thưởng',
        'formElement' => 'RewardTypes/form',
    ]) ?>
</div>
<script type="application/json" id="reward-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'RewardTypes', 'action' => 'getRewardTypes']),
            'view' => $this->Url->build(['controller' => 'RewardTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'RewardTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'RewardTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'RewardTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
