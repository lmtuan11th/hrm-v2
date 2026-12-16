<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'employees-profile'], ['block' => true]);
$this->Html->script(['common/tree-dropdown', 'modules/employees-profile'], ['block' => true]);
$indexUrl = $this->Url->build(['controller' => 'Employees', 'action' => 'index']);
$pageAction = $profileMode === 'edit' ? ['action' => 'edit', $employeeId] : ['action' => 'add'];
?>
<div class="crud-page employee-profile">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'description' => $pageDescription,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => false,
    ]) ?>
    <section class="crud-card employee-profile-summary mb-3" aria-label="Tóm tắt hồ sơ">
        <div class="d-flex align-items-center gap-3 employee-profile-identity">
            <div class="employee-profile-avatar" aria-hidden="true">
                <i class="feather icon-user" id="employeeAvatarPlaceholder"></i>
                <img id="employeeAvatar" alt="" hidden>
            </div>
            <div>
                <h2 class="h5 mb-1" id="employeeSummaryName">Nhân viên</h2>
                <div class="d-flex flex-wrap gap-2 text-muted">
                    <span id="employeeSummaryCode"></span>
                    <span id="employeeSummaryOrg"></span>
                    <span id="employeeSummaryJob"></span>
                    <span id="employeeSummaryStatus" class="employee-profile-status"></span>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="crud-btn crud-btn-outline" href="<?= h($indexUrl) ?>">Quay lại danh sách</a>
            <?php if ($profileMode !== 'view'): ?>
                <button type="submit" class="crud-btn crud-btn-primary" id="saveEmployee" form="employeeProfileForm" disabled>
                    Lưu hồ sơ
                </button>
            <?php endif; ?>
        </div>
    </section>
    <p id="employeeProfileStatus" role="status">Đang tải hồ sơ…</p>
    <form id="employeeProfileForm" class="crud-card" autocomplete="off" novalidate hidden>
        <?= $this->element('Employees/form') ?>
    </form>
    <?php if (!empty($historyPermissions['view'])): ?>
        <?= $this->element('WorkHistories/editor') ?>
    <?php endif; ?>
</div>
<script id="employeeProfileConfig" type="application/json">
<?= json_encode([
    'mode' => $profileMode,
    'id' => $employeeId,
    'index' => $indexUrl,
    'save' => $this->Url->build($pageAction),
    'view' => $employeeId === null ? null : $this->Url->build(['action' => 'view', $employeeId]),
    'options' => $this->Url->build(['action' => 'getOptions']),
    'webroot' => $this->request->getAttribute('webroot'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
