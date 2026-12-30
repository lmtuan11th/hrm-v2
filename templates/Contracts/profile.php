<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'employees-profile', 'contracts-profile'], ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'modules/contracts'], ['block' => true]);
$readOnly = $formMode === 'view';
$hasAppendices = $contractId !== null && $appendixPermissions['view'];
$detailPermissions = $hasAppendices
    ? ($readOnly ? [
        'view' => true, 'create' => false, 'edit' => false, 'delete' => false, 'print' => $appendixPermissions['print'],
    ] : $appendixPermissions)
    : [];
$appendixUrl = $hasAppendices
    ? $this->Url->build(['_name' => 'contract-appendices', 'contractId' => $contractId, '_method' => 'GET'])
    : null;
?>
<div id="pageContractProfile" class="crud-page contract-profile employee-ui employee-profile">
    <div class="employee-heading">
        <div class="contract-title">
            <?= $this->element('common/page_header', ['title' => $pageTitle, 'breadcrumbs' => $breadcrumbs]) ?>
            <div class="contract-meta" hidden>
                <span id="contractSummaryNumber"></span>
                <span id="contractSummaryStatus" class="employee-profile-status" hidden></span>
            </div>
        </div>
        <div class="employee-actions">
            <a class="crud-btn crud-btn-outline" href="<?= h($this->Url->build(['action' => 'index'])) ?>">
                <i class="feather icon-arrow-left" aria-hidden="true"></i> Quay lại danh sách
            </a>
            <?php if ($canPrint): ?>
                <a class="crud-btn crud-btn-outline" href="<?= h($this->Url->build(['action' => 'printContract', 'id' => $contractId])) ?>"
                   target="_blank" rel="noopener">
                    <i class="feather icon-printer" aria-hidden="true"></i> In hợp đồng
                </a>
            <?php endif; ?>
            <?php if (!$readOnly): ?>
                <button id="saveContract" type="submit" form="formContract" class="crud-btn crud-btn-primary" disabled>
                    <i class="feather icon-save" aria-hidden="true"></i> Lưu hợp đồng
                </button>
            <?php endif; ?>
        </div>
    </div>
    <p id="contractProfileStatus" role="status" aria-live="polite">Đang tải thông tin hợp đồng…</p>
    <section class="crud-card employee-profile-summary" aria-label="Tóm tắt hợp đồng" hidden>
        <div class="employee-profile-identity">
            <div class="employee-profile-avatar" aria-hidden="true">
                <i class="feather icon-user"></i>
            </div>
            <div class="employee-identity-body">
                <div class="employee-name-line"><h2 id="contractSummaryName"></h2></div>
                <span id="contractSummaryCode"></span>
            </div>
        </div>
        <dl class="employee-summary-details">
            <div><dt>Loại hợp đồng</dt><dd id="contractSummaryType"></dd></div>
            <div><dt>Quá trình công tác</dt><dd id="contractSummaryHistory"></dd></div>
            <div><dt>Ngày hiệu lực</dt><dd id="contractSummaryStart"></dd></div>
            <div><dt>Ngày kết thúc</dt><dd id="contractSummaryEnd"></dd></div>
        </dl>
    </section>
    <form id="formContract" class="crud-card<?= $readOnly ? ' contract-readonly' : '' ?>" autocomplete="off" novalidate hidden>
        <?= $this->element('Contracts/form', ['detailPermissions' => $detailPermissions]) ?>
    </form>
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
        'appendixPrint' => $hasAppendices && $appendixPermissions['print']
            ? $this->Url->build(['controller' => 'AppendixContracts', 'action' => 'printAppendix', 'id' => 0])
            : null,
        'save' => $readOnly ? null : $this->Url->build($contractId === null
            ? ['action' => 'saveNew', '_method' => 'POST']
            : ['action' => 'saveExisting', 'id' => $contractId, '_method' => 'PUT']),
        'edit' => $this->Url->build(['action' => 'edit', '_method' => 'GET']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
