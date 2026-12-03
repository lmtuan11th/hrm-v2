<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'contracts-profile'], ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'modules/contracts'], ['block' => true]);
$readOnly = $formMode === 'view';
$hasAppendices = $contractId !== null && $appendixPermissions['view'];
$detailPermissions = $hasAppendices
    ? ($readOnly ? ['view' => true, 'create' => false, 'edit' => false, 'delete' => false] : $appendixPermissions)
    : [];
$appendixUrl = $hasAppendices
    ? $this->Url->build(['_name' => 'contract-appendices', 'contractId' => $contractId, '_method' => 'GET'])
    : null;
?>
<div id="pageContractProfile" class="crud-page contract-profile">
    <?= $this->element('common/page_header', ['title' => $pageTitle, 'breadcrumbs' => $breadcrumbs]) ?>
    <div class="crud-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 px-md-4 pt-3 pb-2">
            <a class="crud-btn" href="<?= h($this->Url->build(['action' => 'index'])) ?>">
                <i class="feather icon-arrow-left" aria-hidden="true"></i> Quay lại danh sách
            </a>
            <?php if (!$readOnly): ?>
                <button id="saveContract" type="submit" form="formContract" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-save" aria-hidden="true"></i> Lưu hợp đồng
                </button>
            <?php endif; ?>
        </div>
        <p id="contractProfileStatus" class="px-3 px-md-4 mb-3" role="status" aria-live="polite">Đang tải thông tin hợp đồng…</p>
        <form id="formContract" autocomplete="off" novalidate hidden>
            <?= $this->element('Contracts/form', ['detailPermissions' => $detailPermissions]) ?>
        </form>
    </div>
    <?php if ($hasAppendices): ?>
        <?= $this->element('common/modal_form', [
            'modalId' => 'modalAppendixContract',
            'formId' => 'formAppendixContract',
            'title' => 'Phụ lục hợp đồng',
            'formElement' => 'Contracts/appendix_form',
        ]) ?>
    <?php endif; ?>
</div>
<script id="contractsConfig" type="application/json">
<?= json_encode([
    'mode' => $formMode,
    'id' => $contractId,
    'appendixPermissions' => $detailPermissions,
    'api' => [
        'options' => $this->Url->build(['action' => 'getOptions']),
        'view' => $contractId === null ? null : $this->Url->build(['action' => 'view', $contractId]),
        'appendices' => $appendixUrl,
        'save' => $readOnly ? null : $this->Url->build($contractId === null
            ? ['action' => 'saveNew', '_method' => 'POST']
            : ['action' => 'saveExisting', 'id' => $contractId, '_method' => 'PUT']),
        'edit' => $this->Url->build(['action' => 'edit', '_method' => 'GET']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
