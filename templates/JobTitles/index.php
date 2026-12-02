<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/job-titles', ['block' => true]);
?>
<div id="pageJobTitles" class="crud-page" data-entity-label="chức danh công việc">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('JobTitles/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridJobTitles']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalJobTitle',
        'formId' => 'formJobTitle',
        'title' => 'Thông tin chức danh công việc',
        'formElement' => 'JobTitles/form',
    ]) ?>
</div>
<script type="application/json" id="job-titlesConfig">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'getJobTitles']),
            'options' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'getOptions']),
            'view' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'JobTitles', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
