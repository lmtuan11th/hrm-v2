<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup',
    'modules/attendance-configuration-fields', 'modules/employee-duties',
], ['block' => true]);
?>
<div id="pageEmployeeDuties" class="crud-page" data-entity-label="phân công trực nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="mb-3">
        <a class="crud-btn crud-btn-outline" href="<?= h($this->Url->build(['action' => 'calendar'])) ?>">Lịch trực theo tháng</a>
    </div>
    <div class="crud-card">
        <form id="formSearchEmployeeDuties" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã đơn…',
                'filterId' => 'EmployeeDutiesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'EmployeeDutiesFilters',
                'filterElement' => 'EmployeeDuties/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployeeDuties']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalEmployeeDuty',
        'formId' => 'formEmployeeDuty',
        'title' => $pageTitle,
        'formElement' => 'EmployeeDuties/form',
    ]) ?>
</div>
<script id="EmployeeDutiesConfig" type="application/json">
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
