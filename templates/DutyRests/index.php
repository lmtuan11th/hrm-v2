<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/duty-rests',
], ['block' => true]);
?>
<div id="pageDutyRests" class="crud-page" data-entity-label="đăng ký ra trực">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchDutyRests" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo lịch nguồn hoặc ghi chú…',
                'filterId' => 'DutyRestsFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'DutyRestsFilters',
                'filterElement' => 'DutyRests/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDutyRests']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDutyRest',
        'formId' => 'formDutyRest',
        'title' => $pageTitle,
        'formElement' => 'DutyRests/form',
    ]) ?>
</div>
<script id="DutyRestsConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'labels' => \App\Service\DutyFields::LABELS,
    'defaults' => [],
    'transitions' => \App\Service\DutyFields::TRANSITIONS,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'submit' => $this->Url->build(['action' => 'submit']),
        'approve' => $this->Url->build(['action' => 'approve']),
        'reject' => $this->Url->build(['action' => 'reject']),
        'cancel' => $this->Url->build(['action' => 'cancel']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
