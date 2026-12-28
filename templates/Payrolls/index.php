<?php
declare(strict_types=1);

$this->assign('useCrudPageHeader', '1');
$this->assign('title', $pageTitle);
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script([
    'common/crud-ui', 'common/employee-lookup', 'common/tree-dropdown',
    'modules/attendance-configuration-fields', 'modules/payroll-result-terms', 'modules/payrolls',
], ['block' => true]);
$workflow = array_filter($workflow ?? []);
$canAudit ??= false;
$api = [];
foreach (['getList', 'getOptions', 'employeeLookup'] as $action) {
    $api[$action] = $this->Url->build(['action' => $action]);
}
$actions = [
    'detail' => $canDetail,
    'preview' => $canPreview,
    'calculate' => $canCalculate,
    'recalculate' => $canRecalculate,
    'audit' => $canAudit,
    'workflowPreview' => (bool)$workflow,
    ...$workflow,
];
foreach ($actions as $action => $allowed) {
    if ($allowed) {
        $api[$action] = $this->Url->build(['action' => $action]);
    }
}

?>
<div class="crud-page" id="payrolls" data-entity-label="bảng lương">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => [['title' => 'Tiền lương', 'url' => null], ['title' => 'Tính lương', 'url' => null]],
    ]) ?>
    <div class="crud-card">
        <?= $this->element('PayrollContexts/filters', [
            'monthly' => true, 'states' => $states, 'canPreview' => $canPreview,
            'canCalculate' => $canCalculate, 'canRecalculate' => $canRecalculate,
        ]) ?>
        <div class="px-3 pb-3">
            <?php if ($workflow) : ?>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <div class="dropdown">
                        <button type="button" class="crud-btn crud-btn-outline dropdown-toggle"
                                data-bs-toggle="dropdown" data-workflow-menu disabled>Thao tác</button>
                        <div class="dropdown-menu">
                            <?php foreach ([
                                'approve' => 'Duyệt lương', 'revokeApproval' => 'Hủy duyệt',
                                'lock' => 'Khóa lương', 'unlock' => 'Mở khóa',
                            ] as $action => $label) : ?>
                                <?php if (isset($workflow[$action])) : ?>
                                    <button class="dropdown-item" type="button"
                                            data-workflow="<?= h($action) ?>"><?= h($label) ?></button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <span data-selection role="status"></span>
                </div>
            <?php endif; ?>

            <p class="small text-muted mb-2">Cột tổng hợp theo kết quả đã lưu. Tên cột theo danh mục hiện tại.
                Sắp xếp trong trang. Dấu — biểu thị chưa có giá trị.</p>
            <?= $this->element('common/grid_container', ['gridId' => 'contextGrid']) ?>
            <nav class="d-flex align-items-center justify-content-end gap-2 mt-3" aria-label="Phân trang">
                <button type="button" class="crud-btn crud-btn-outline" data-step="-1" disabled>Trước</button>
                <span data-page></span>
                <button type="button" class="crud-btn crud-btn-outline" data-step="1" disabled>Sau</button>
            </nav>
        </div>
    </div>
    <?php if ($workflow || $canAudit) : ?>
        <?= $this->element('Payrolls/workflow', compact('workflow', 'canAudit')) ?>
    <?php endif; ?>
    <?php if ($canPreview) : ?>
        <?= $this->element('Payrolls/calculation', compact('canCalculate', 'canRecalculate')) ?>
    <?php endif; ?>
    <?php if ($canDetail || $canPreview) : ?>
        <?= $this->element('Payrolls/detail') ?>
    <?php endif; ?>
</div>
<script type="application/json" id="contextConfig">
<?= json_encode(compact('api', 'month', 'states', 'all'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?>
</script>
