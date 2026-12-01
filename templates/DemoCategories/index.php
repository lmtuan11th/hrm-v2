<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script('common/crud-ui', ['block' => true]);
$this->Html->script('modules/demo-categories', ['block' => true]);
?>
<div id="pageDemoCategories" class="crud-page" data-entity-label="danh mục mẫu">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $categoryPermissions['create'],
    ]) ?>

    <div class="crud-card">
        <?= $this->element('DemoCategories/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDemoCategories']) ?>
    </div>

    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDemoCategory',
        'formId' => 'formDemoCategory',
        'title' => 'Thông tin danh mục mẫu',
        'formElement' => 'DemoCategories/form',
    ]) ?>
</div>
<script type="application/json" id="demoCategoriesConfig">
    <?= json_encode([
        'permissions' => $categoryPermissions,
        'api' => [
            'list' => $this->Url->build(['controller' => 'DemoCategories', 'action' => 'getDemoCategories']),
            'view' => $this->Url->build(['controller' => 'DemoCategories', 'action' => 'view']),
            'add' => $this->Url->build(['controller' => 'DemoCategories', 'action' => 'add']),
            'edit' => $this->Url->build(['controller' => 'DemoCategories', 'action' => 'edit']),
            'delete' => $this->Url->build(['controller' => 'DemoCategories', 'action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
