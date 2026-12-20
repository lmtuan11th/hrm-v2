<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/duty-policies',
], ['block' => true]);
?>
<div id="pageDutyPolicies" class="crud-page" data-entity-label="chính sách trực và ra trực">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchDutyPolicies" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc tên chính sách…',
                'filterId' => 'DutyPoliciesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'DutyPoliciesFilters',
                'filterElement' => 'DutyPolicies/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDutyPolicies']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDutyPolicy',
        'formId' => 'formDutyPolicy',
        'title' => $pageTitle,
        'formElement' => 'DutyPolicies/form',
    ]) ?>
</div>
<script id="DutyPoliciesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'labels' => \App\Service\DutyFields::LABELS,
    'defaults' => ['requires_attendance_log' => 1, 'is_active' => 1, 'night_end_next_day' => 1, 'auto_suggest_rest' => 1, 'default_rest_type' => 3, 'overtime_handling' => 'SEPARATE'],
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'options' => $this->Url->build(['action' => 'getOptions']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
