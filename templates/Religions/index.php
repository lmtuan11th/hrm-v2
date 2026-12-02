<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/religions', ['block' => true]);
?>
<div id="pageReligions" class="crud-page" data-entity-label="tôn giáo">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Religions/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridReligions']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalReligion',
        'formId' => 'formReligion',
        'title' => 'Thông tin tôn giáo',
        'formElement' => 'Religions/form',
    ]) ?>
</div>
<script type="application/json" id="religionsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Religions', 'action' => 'getReligions']),
            'view' => $this->Url->build(['controller' => 'Religions', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Religions', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Religions', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Religions', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
