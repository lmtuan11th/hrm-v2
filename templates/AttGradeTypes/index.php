<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'modules/attendance-configuration-fields', 'modules/attendance-formula-editor', 'modules/att-grade-types',
], ['block' => true]);
?>
<div id="pageAttGradeTypes" class="crud-page" data-entity-label="loại phương thức tính công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchAttGradeTypes" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc tên…',
                'filterId' => 'AttGradeTypesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'AttGradeTypesFilters',
                'filterElement' => 'AttGradeTypes/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAttGradeTypes']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalAttGradeType',
        'formId' => 'formAttGradeType',
        'title' => $pageTitle,
        'formElement' => 'AttGradeTypes/form',
    ]) ?>
</div>
<?= $this->element('AttGradeTypes/formula_editor') ?>
<script id="AttGradeTypesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'dailyFormulaAvailable' => $dailyFormulaAvailable,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'formulaMetadata' => $this->Url->build(['action' => 'getFormulaMetadata']),
        'testFormula' => $this->Url->build(['action' => 'testFormula']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
