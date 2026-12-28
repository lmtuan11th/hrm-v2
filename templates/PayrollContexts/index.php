<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/payroll-result-terms', 'modules/payroll-contexts',
], ['block' => true]);
$api = [];
foreach (['getList', 'getOptions', 'employeeLookup'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
if ($canDetail) {
    $api['detail'] = $this->Url->build(['action' => 'detail']);
}
if ($canExport) {
    $api['export'] = $this->Url->build(['action' => 'export']);
}
?>
<div class="crud-page" id="payrollContexts" data-entity-label="nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [['title' => 'Tiền lương', 'url' => null], ['title' => 'Tính lương', 'url' => null]],
    ]) ?>
    <div class="crud-card">
        <?= $this->element('PayrollContexts/filters', compact('states', 'canExport')) ?>
        <div class="px-3 pb-3">

            <?= $this->element('common/grid_container', ['gridId' => 'contextGrid']) ?>
            <nav class="d-flex align-items-center justify-content-end gap-2 mt-3" aria-label="Phân trang">
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1" disabled>Trước</button>
                <span data-page></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1" disabled>Sau</button>
            </nav>
        </div>
    </div>
    <?php if ($canDetail) : ?>
        <?= $this->element('PayrollContexts/detail') ?>
    <?php endif; ?>
</div>
<script type="application/json" id="contextConfig">
<?= json_encode(compact('api', 'month', 'states'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
