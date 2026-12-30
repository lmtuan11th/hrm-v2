<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'modules/contracts'], ['block' => true]);
?>
<div id="pageContracts" class="crud-page" data-entity-label="hợp đồng">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $contractPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchContracts" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hoặc số hợp đồng…',
                'filterId' => 'ContractsFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'ContractsFilters',
                'filterElement' => 'Contracts/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridContracts']) ?>
        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-2" aria-label="Phân trang">
            <label for="ContractsPageSize" class="mb-0">Số dòng</label>
            <select id="ContractsPageSize" class="form-select form-select-sm w-auto">
                <option>10</option><option selected>20</option><option>50</option><option>100</option>
            </select>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-page="previous" disabled>Trước</button>
            <span data-page-status role="status">Trang 1</span>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-page="next" disabled>Sau</button>
        </div>
    </div>
</div>
<script id="contractsConfig" type="application/json">
<?= json_encode([
    'permissions' => $contractPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'add' => $this->Url->build(['action' => 'add', '_method' => 'GET']),
        'edit' => $this->Url->build(['action' => 'edit', '_method' => 'GET']),
        'details' => $this->Url->build(['action' => 'details']),
        'print' => $this->Url->build(['action' => 'printContract', 'id' => 0]),
        'delete' => $this->Url->build(['action' => 'delete']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
