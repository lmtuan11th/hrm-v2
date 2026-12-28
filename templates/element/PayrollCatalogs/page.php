<?php
declare(strict_types=1);

$resultsMenu = require CONFIG . 'payroll_results_menu.php';
$resultScreen = $resultsMenu['children'][$module] ?? null;
if ($resultScreen !== null) {
    $pageTitle = $resultScreen['title'];
    $entityLabel = $resultScreen['entityLabel'];
    $breadcrumbs = [
        ['title' => 'Tiền lương', 'url' => null],
        ['title' => $resultsMenu['title'], 'url' => null],
    ];
}

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css('common/crud-ui', ['block' => true]);
$employeeHistory ??= false;
$this->Html->script([
    'common/crud-ui',
    ...($employeeHistory || $module === 'ProductGroups' ? ['common/employee-lookup', 'common/tree-dropdown'] : []),
    'modules/attendance-configuration-fields',
    ...($resultScreen || $module === 'PayrollFormulas' ? ['modules/payroll-result-terms'] : []),
    'modules/payroll-catalog',
    'modules/' . $scriptName,
], ['block' => true]);
$api = [];
$actions = ['list' => 'getList', 'view' => 'view', 'add' => 'add', 'edit' => 'edit', 'delete' => 'delete'];
foreach ($actions as $key => $action) {
    $api[$key] = $this->Url->build(['action' => $action]);
}
if ($employeeHistory) {
    $api['employeeLookup'] = $this->Url->build(['action' => 'employeeLookup']);
}
if ($module === 'ProductGroups') {
    $actions = ['detail', 'employeeLookup'];
    if ($crudPermissions['edit']) {
        $actions = [...$actions, 'member', 'removeMember', 'populate'];
    }
    if ($canPreview) {
        $actions[] = 'preview';
    }
    if ($canCalculate) {
        $actions[] = 'calculate';
    }
    foreach ($actions as $action) {
        $api[$action] = $this->Url->build(['action' => $action]);
    }
}
if ($canConfirm ?? false) {
    $api['confirm'] = $this->Url->build(['action' => 'confirm']);
}
if ($canExport ?? false) {
    $api['export'] = $this->Url->build(['action' => 'export']);
}
if ($module === 'PayrollFormulas') {
    foreach (['getFormulaMetadata', 'validateFormula', 'testFormula', 'testSet'] as $action) {
        $api[$action] = $this->Url->build(['action' => $action]);
    }
}
if ($hasReferences) {
    $api['options'] = $this->Url->build(['action' => 'getOptions']);
}
?>
<div id="page<?= h($module) ?>" class="crud-page" data-entity-label="<?= h($entityLabel) ?>">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearch<?= h($module) ?>" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => $searchPlaceholder,
                'filterId' => $hasFilters ? $module . 'Filters' : null,
            ]) ?>
            <?php if ($module === 'PayrollFormulas' && $canTest) : ?>
                <div class="d-flex justify-content-end px-3 pb-2">
                    <button type="button" class="crud-btn crud-btn-outline" data-payroll-test-set>
                        Chạy thử bộ công thức
                    </button>
                </div>
            <?php endif; ?>
            <?php if (isset($api['export'])) : ?>
                <div class="d-flex justify-content-end px-3 pb-2">
                    <button type="button" class="crud-btn crud-btn-outline" data-payroll-export>
                        <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                    </button>
                </div>
            <?php endif; ?>
            <?php if ($hasFilters) : ?>
                <?= $this->element('common/search_panel', [
                    'panelId' => $module . 'Filters',
                    'filterElement' => $module . '/filters',
                ]) ?>
            <?php endif; ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'grid' . $module]) ?>
        <nav class="d-flex justify-content-end align-items-center gap-2 px-3 pb-3" aria-label="Phân trang">
            <button type="button" class="crud-btn crud-btn-outline" data-payroll-page="-1" disabled>Trước</button>
            <span data-payroll-status role="status"></span>
            <button type="button" class="crud-btn crud-btn-outline" data-payroll-page="1" disabled>Sau</button>
        </nav>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modal' . $module,
        'formId' => 'form' . $module,
        'title' => $pageTitle,
        'formElement' => $module . '/form',
    ]) ?>
</div>
<script id="<?= h($module) ?>Config" type="application/json">
<?= json_encode(
    [
        'permissions' => $crudPermissions, 'api' => $api, 'columns' => $columns,
        'label' => $entityLabel, 'resultScreen' => $resultScreen !== null,
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
