<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/att-grades',
], ['block' => true]);
?>
<div id="pageAttGrades" class="crud-page" data-entity-label="phân công phương thức tính công">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchAttGrades" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã phân công…',
                'filterId' => 'AttGradesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'AttGradesFilters',
                'filterElement' => 'AttGrades/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridAttGrades']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalAttGrade',
        'formId' => 'formAttGrade',
        'title' => $pageTitle,
        'formElement' => 'AttGrades/form',
    ]) ?>
</div>
<script id="AttGradesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
