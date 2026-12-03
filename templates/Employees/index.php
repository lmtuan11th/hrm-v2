<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css('common/crud-ui', ['block' => true]);
$this->Html->script(['common/tree-dropdown', 'common/crud-ui', 'modules/employees'], ['block' => true]);
?>
<div id="pageEmployees" class="crud-page" data-entity-label="nhân viên">
    <?= $this->element('common/page_header', [
        'title' => $pageTitle, 'description' => $pageDescription, 'breadcrumbs' => $breadcrumbs,
        'canCreate' => $crudPermissions['create'],
    ]) ?>
    <div class="crud-card">
        <?= $this->element('Employees/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployees']) ?>
        <div class="d-flex align-items-center justify-content-end gap-2 flex-wrap mt-2" aria-label="Phân trang nhân viên">
            <label for="employeePageSize" class="mb-0">Số dòng</label>
            <select id="employeePageSize" class="form-select form-select-sm w-auto">
                <option>20</option><option>50</option><option>100</option>
            </select>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-employee-page="previous" disabled>Trước</button>
            <span id="employeePageStatus" role="status">Trang 1</span>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-employee-page="next" disabled>Sau</button>
        </div>
    </div>
</div>
<script id="employeesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['controller' => 'Employees', 'action' => 'getList']),
        'options' => $this->Url->build(['controller' => 'Employees', 'action' => 'getOptions']),
        'add' => $this->Url->build(['controller' => 'Employees', 'action' => 'add']),
        'edit' => $this->Url->build(['controller' => 'Employees', 'action' => 'edit']),
        'view' => $this->Url->build(['controller' => 'Employees', 'action' => 'profile']),
        'delete' => $this->Url->build(['controller' => 'Employees', 'action' => 'delete']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
