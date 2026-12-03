<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/crud-ui', 'common/employee-lookup', 'modules/disciplines'], ['block' => true]);
?>
<div id="pageDisciplines" class="crud-page" data-entity-label="hồ sơ">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle,
        'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <form id="formSearchDisciplines" autocomplete="off">
            <?= $this->element('common/crud_toolbar', [
                'placeholder' => 'Tìm theo mã hồ sơ…',
                'filterId' => 'DisciplinesFilters',
            ]) ?>
            <?= $this->element('common/search_panel', [
                'panelId' => 'DisciplinesFilters',
                'filterElement' => 'Disciplines/filters',
            ]) ?>
        </form>
        <?= $this->element('common/grid_container', ['gridId' => 'gridDisciplines']) ?>
        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-2" aria-label="Phân trang">
            <label for="DisciplinesPageSize" class="mb-0">Số dòng</label>
            <select id="DisciplinesPageSize" class="form-select form-select-sm w-auto">
                <option>10</option><option selected>20</option><option>50</option><option>100</option>
            </select>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-page="previous" disabled>Trước</button>
            <span data-page-status role="status">Trang 1</span>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-page="next" disabled>Sau</button>
        </div>
    </div>
    <?= $this->element('common/modal_form', [
        'modalId' => 'modalDiscipline',
        'formId' => 'formDiscipline',
        'title' => 'Kỷ luật',
        'formElement' => 'Disciplines/form',
    ]) ?>
</div>
<script id="DisciplineConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['action' => 'getList']),
        'options' => $this->Url->build(['action' => 'getOptions']),
        'view' => $this->Url->build(['action' => 'view']),
        'add' => $this->Url->build(['action' => 'add']),
        'edit' => $this->Url->build(['action' => 'edit']),
        'delete' => $this->Url->build(['action' => 'delete']),
        'download' => $this->Url->build(['action' => 'download']),
        'employeeLookup' => $this->Url->build(['controller' => 'Employees', 'action' => 'lookup']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
