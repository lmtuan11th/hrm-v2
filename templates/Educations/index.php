<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/educations', ['block' => true]);
?>
<div id="pageEducations" class="crud-page" data-entity-label="trình độ học vấn">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('Educations/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEducations']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEducation',
        'formId' => 'formEducation',
        'title' => 'Thông tin trình độ học vấn',
        'formElement' => 'Educations/form',
    ]) ?>
</div>
<script type="application/json" id="educationsConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'Educations', 'action' => 'getEducations']),
            'options' => $this->Url->build(['controller' => 'Educations', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'Educations', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'Educations', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'Educations', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'Educations', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
