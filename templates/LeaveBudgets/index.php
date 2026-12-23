<?php
declare(strict_types=1);

$this->assign('title', $pageTitle);
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'leave-budgets'], ['block' => true]);
$this->Html->script([
    'common/crud-ui',
    'common/employee-lookup',
    'common/tree-dropdown',
    'modules/leave-budgets',
], ['block' => true]);
$api = [];
$actions = ['getList', 'getOptions', 'employees', 'view', 'resolveScope', 'analyse', 'edit', 'export'];
foreach ($actions as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
?>
<div class="crud-page" id="leaveBudgets" data-entity-label="nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'description' => 'Quỹ phép năm và số dư dự kiến đến cuối tháng đã chọn.',
    ]) ?>
    <div class="crud-card">
        <?= $this->element('LeaveBudgets/filters', compact('defaults', 'canAnalyse', 'canExport')) ?>
        <?php if (!$writesEnabled && ($canAnalyse || $canEdit)) : ?>
            <p class="alert alert-info py-2 mx-3 mb-3">Chế độ xem trước. Chưa bật ghi quỹ phép năm.</p>
        <?php endif; ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridLeaveBudgets']) ?>
        <nav class="d-flex flex-wrap gap-2 align-items-center px-3 py-3" aria-label="Phân trang quỹ phép">
            <small class="text-muted me-auto">Dấu — là chưa có số liệu. Chọn tên nhân viên để xem 12 tháng.</small>
            <button type="button" class="crud-btn crud-btn-outline" data-lb-page="-1" disabled>Trước</button>
            <span id="lbPage" role="status"></span>
            <button type="button" class="crud-btn crud-btn-outline" data-lb-page="1" disabled>Sau</button>
        </nav>
    </div>
    <?= $this->element('LeaveBudgets/detail', compact('canEdit', 'writesEnabled')) ?>
    <?php if ($canAnalyse) : ?>
        <?= $this->element('LeaveBudgets/analysis', compact('defaults', 'writesEnabled')) ?>
    <?php endif; ?>
</div>
<script type="application/json" id="lbConfig">
<?= json_encode(
    compact('api', 'columns', 'months', 'defaults', 'canAnalyse', 'canEdit', 'canExport', 'writesEnabled'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
