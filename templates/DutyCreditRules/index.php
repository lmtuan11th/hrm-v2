<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'modules/attendance-configuration-fields', 'modules/duty-credit-rules',
], ['block' => true]);
?>
<div id="pageDutyCreditRules" class="crud-page" data-entity-label="quy tắc công trực và ra trực">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchDutyCreditRules" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo chính sách hoặc diễn giải…',
                'filterId' => 'DutyCreditRulesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'DutyCreditRulesFilters',
                'filterElement' => 'DutyCreditRules/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDutyCreditRules']) ?>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDutyCreditRule',
        'formId' => 'formDutyCreditRule',
        'title' => $pageTitle,
        'formElement' => 'DutyCreditRules/form',
    ]) ?>
</div>
<script id="DutyCreditRulesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'labels' => \App\Service\DutyFields::LABELS,
    'defaults' => [],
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
