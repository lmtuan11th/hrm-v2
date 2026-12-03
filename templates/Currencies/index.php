<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
if ($catalogAvailable) {
    $this->Html->script(['common/crud-ui', 'modules/currencies'], ['block' => true]);
}
?>
<div id="pageCurrencies" class="crud-page" data-entity-label="tiền tệ">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $catalogAvailable && $crudPermissions['create'],
    ]) ?>
    <?php if ($catalogAvailable): ?>
        <div class="crud-card">
            <form id="formSearchCurrencies" autocomplete="off">
                <?= $this->element('common/crud_toolbar', ['placeholder' => 'Tìm theo mã hoặc tên tiền tệ…']) ?>
            </form>
            <?= $this->element('common/grid_container', ['gridId' => 'gridCurrencies']) ?>
        </div>
        <?= $this->element('common/modal_form', [
            'modalId' => 'modalCurrency',
            'formId' => 'formCurrency',
            'title' => 'Tiền tệ',
            'formElement' => 'Currencies/form',
        ]) ?>
    <?php else: ?>
        <div class="alert alert-warning" role="status">Danh mục tiền tệ chưa được cài đặt trên cơ sở dữ liệu.</div>
    <?php endif; ?>
</div>
<?php if ($catalogAvailable): ?>
    <script id="currenciesConfig" type="application/json">
    <?= json_encode([
        'permissions' => $crudPermissions,
        'api' => [
            'list' => $this->Url->build(['action' => 'getCurrencies']),
            'view' => $this->Url->build(['action' => 'view']),
            'add' => $this->Url->build(['action' => 'add']),
            'edit' => $this->Url->build(['action' => 'edit']),
            'delete' => $this->Url->build(['action' => 'delete']),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
    </script>
<?php endif; ?>
