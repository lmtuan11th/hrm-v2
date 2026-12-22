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
    <div class="crud-card p-3">
        <?= $this->element('LeaveBudgets/filters', compact('defaults')) ?>
        <div class="d-flex flex-wrap align-items-center gap-2 my-3">
            <span id="lbStatus" role="status" class="me-auto" data-crud-summary>Tìm kiếm quỹ phép.</span>
            <?php if ($canAnalyse) : ?>
                <button type="button" class="crud-btn crud-btn-primary" id="lbOpenAnalysis" disabled>Phân tích</button>
            <?php endif; ?>
            <?php if ($canExport) : ?>
                <button type="button" class="crud-btn crud-btn-outline" id="lbExport" disabled>Xuất Excel</button>
            <?php endif; ?>
        </div>
        <?php if (!$writesEnabled && ($canAnalyse || $canEdit)) : ?>
            <p class="alert alert-info py-2">Chế độ xem trước. Chưa bật ghi quỹ phép năm.</p>
        <?php endif; ?>
        <div class="lb-scroll" tabindex="0" role="region" aria-label="Danh sách quỹ phép">
            <table class="lb-table">
                <thead>
                    <tr>
                        <th scope="col">Thao tác</th>
                        <?php foreach ($columns as $label) : ?>
                            <th scope="col"><?= h($label) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody id="lbRows"></tbody>
            </table>
        </div>
        <div class="d-flex gap-2 align-items-center mt-2">
            <small class="text-muted me-auto">Dấu — là chưa có số liệu. Chọn tên nhân viên để xem 12 tháng.</small>
            <button type="button" class="crud-btn crud-btn-outline" data-step="-1" disabled>Trước</button>
            <span id="lbPage"></span>
            <button type="button" class="crud-btn crud-btn-outline" data-step="1" disabled>Sau</button>
        </div>
    </div>
</div>
<?= $this->element('LeaveBudgets/detail', compact('months', 'canEdit', 'writesEnabled')) ?>
<?php if ($canAnalyse) : ?>
    <?= $this->element('LeaveBudgets/analysis', compact('defaults', 'writesEnabled')) ?>
<?php endif; ?>
<script type="application/json" id="lbConfig">
<?= json_encode(
    compact('api', 'columns', 'months', 'defaults', 'canAnalyse', 'canEdit', 'canExport', 'writesEnabled'),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
) ?>
</script>
