<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/discipline-types', ['block' => true]);
?>
<div id="pageDisciplineTypes" class="crud-page" data-entity-label="loại kỷ luật">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('DisciplineTypes/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDisciplineTypes']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDisciplineType',
        'formId' => 'formDisciplineType',
        'title' => 'Thông tin loại kỷ luật',
        'formElement' => 'DisciplineTypes/form',
    ]) ?>
</div>
<script type="application/json" id="discipline-typesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'DisciplineTypes', 'action' => 'getDisciplineTypes']),
            'view' => $this->Url->build(['controller' => 'DisciplineTypes', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'DisciplineTypes', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'DisciplineTypes', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'DisciplineTypes', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
