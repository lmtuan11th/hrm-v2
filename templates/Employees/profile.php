<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'employees-profile'], ['block' => true]);
$this->Html->script(['common/tree-dropdown', 'modules/employees-profile'], ['block' => true]);
$indexUrl = $this->Url->build(['controller' => 'Employees', 'action' => 'index']);
$pageAction = $profileMode === 'edit' ? ['action' => 'edit', $employeeId] : ['action' => 'add'];
$title = match ($profileMode) {
    'add' => 'Thêm nhân viên mới',
    'edit' => 'Chỉnh sửa hồ sơ nhân viên',
    default => $pageTitle,
};
$breadcrumbs[array_key_last($breadcrumbs)]['title'] = $title;
$canEdit = $profileMode === 'view' && $this->getRequest()->getAttribute('identity')?->can(
    'edit',
    \Cake\Datasource\FactoryLocator::get('Table')->get('Employees'),
);
?>
<div class="crud-page employee-ui employee-profile employee-profile-<?= h($profileMode) ?>">
    <div class="employee-heading">
        <?= $this->element('common/page_header', [
            'title' => $title, 'breadcrumbs' => $breadcrumbs, 'canCreate' => false,
        ]) ?>
        <div class="employee-actions">
            <a class="crud-btn crud-btn-outline" href="<?= h($indexUrl) ?>">
                <i class="feather icon-arrow-left" aria-hidden="true"></i> Quay lại danh sách
            </a>
            <?php if ($profileMode !== 'view'): ?>
                <button type="submit" class="crud-btn crud-btn-primary" id="saveEmployee" form="employeeProfileForm" disabled>
                    <i class="feather icon-save" aria-hidden="true"></i> Lưu hồ sơ
                </button>
            <?php elseif ($canEdit): ?>
                <a class="crud-btn crud-btn-primary" href="<?= h($this->Url->build(['action' => 'edit', $employeeId])) ?>">
                    <i class="feather icon-edit-2" aria-hidden="true"></i> Chỉnh sửa hồ sơ
                </a>
            <?php endif; ?>
        </div>
    </div>
    <section class="crud-card employee-profile-summary" aria-label="Tóm tắt hồ sơ">
        <div class="employee-profile-identity">
            <div class="employee-profile-avatar" aria-hidden="true">
                <i class="feather icon-user" id="employeeAvatarPlaceholder"></i>
                <img id="employeeAvatar" alt="" hidden>
            </div>
            <div class="employee-identity-body">
                <div class="employee-name-line">
                    <h2 id="employeeSummaryName">Nhân viên</h2>
                    <span id="employeeSummaryStatus" class="employee-profile-status" hidden></span>
                </div>
                <span id="employeeSummaryCode" hidden></span>
                <div class="employee-role">
                    <span id="employeeSummaryOrg" hidden></span>
                    <span id="employeeSummaryJob" hidden></span>
                    <span id="employeeSummaryPosition" hidden></span>
                </div>
            </div>
        </div>
        <dl class="employee-summary-details">
            <div><dt>Ngày vào làm</dt><dd id="employeeSummaryDate">—</dd></div>
            <div><dt>Loại nhân viên</dt><dd id="employeeSummaryType">—</dd></div>
            <div><dt>Địa điểm làm việc</dt><dd id="employeeSummaryLocation">—</dd></div>
            <div><dt>Quản lý trực tiếp</dt><dd id="employeeSummaryManager">—</dd></div>
        </dl>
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
