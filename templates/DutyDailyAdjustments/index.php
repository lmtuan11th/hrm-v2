<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/duty-daily-adjustments',
], ['block' => true]);
?>
<div id="pageDutyDailyAdjustments" class="crud-page" data-entity-label="đối soát công trực">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchDutyDailyAdjustments" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc tên nhân viên…',
                'filterId' => 'DutyDailyAdjustmentsFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'DutyDailyAdjustmentsFilters',
                'filterElement' => 'DutyDailyAdjustments/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDutyDailyAdjustments']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDutyDailyAdjustment',
        'formId' => 'formDutyDailyAdjustment',
        'title' => $pageTitle,
        'formElement' => 'DutyDailyAdjustments/form',
    ]) ?>
</div>
<script id="DutyDailyAdjustmentsConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'labels' => \App\Service\DutyFields::LABELS,
    'defaults' => [],
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
