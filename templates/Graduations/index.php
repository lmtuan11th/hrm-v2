<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/graduations', ['block' => true]);
?>
<div id="pageGraduations" class="crud-page" data-entity-label="trình độ tốt nghiệp">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Graduations/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridGraduations']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalGraduation',
        'formId' => 'formGraduation',
        'title' => 'Thông tin trình độ tốt nghiệp',
        'formElement' => 'Graduations/form',
    ]) ?>
</div>
<script type="application/json" id="graduationsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Graduations', 'action' => 'getGraduations']),
            'view' => $this->Url->build(['controller' => 'Graduations', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Graduations', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Graduations', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Graduations', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
