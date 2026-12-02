<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/reason-resigns', ['block' => true]);
?>
<div id="pageReasonResigns" class="crud-page" data-entity-label="lý do nghỉ việc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('ReasonResigns/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridReasonResigns']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalReasonResign',
        'formId' => 'formReasonResign',
        'title' => 'Thông tin lý do nghỉ việc',
        'formElement' => 'ReasonResigns/form',
    ]) ?>
</div>
<script type="application/json" id="reason-resignsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'ReasonResigns', 'action' => 'getReasonResigns']),
            'view' => $this->Url->build(['controller' => 'ReasonResigns', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'ReasonResigns', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'ReasonResigns', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'ReasonResigns', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
