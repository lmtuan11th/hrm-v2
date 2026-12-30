<?php
$this->assign('useCrudPageHeader', '1');
$this->Html->css(['common/crud-ui', 'employees-profile'], ['block' => true]);
$this->Html->script(['common/tree-dropdown', 'common/crud-ui', 'modules/employees'], ['block' => true]);
?>
<div id="pageEmployees" class="crud-page employee-ui" data-entity-label="nhân viên">
    <div class="employee-heading">
        <?= $this->element('common/page_header', [
            'title' => $pageTitle, 'breadcrumbs' => $breadcrumbs, 'canCreate' => false,
        ]) ?>
        <?php if ($crudPermissions['create'] || $canExport): ?>
            <div class="employee-actions">
                <?php if ($canExport): ?>
                    <button type="button" class="crud-btn crud-btn-outline" data-crud-action="export">
                        <i class="feather icon-download" aria-hidden="true"></i> Xuất Excel
                    </button>
                <?php endif; ?>
                <?php if ($crudPermissions['create']): ?>
                    <button type="button" class="crud-btn crud-btn-primary" data-crud-action="add">
                        <i class="feather icon-user-plus" aria-hidden="true"></i> Thêm nhân viên
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="crud-card">
        <?= $this->element('Employees/search') ?>
        <?= $this->element('common/grid_container', ['gridId' => 'gridEmployees']) ?>
        <div class="employee-pager d-flex align-items-center justify-content-end gap-2 flex-wrap" aria-label="Phân trang nhân viên">
            <label for="employeePageSize" class="mb-0">Số dòng</label>
            <select id="employeePageSize" class="form-select form-select-sm w-auto">
                <option>20</option><option>50</option><option>100</option>
            </select>
            <button type="button" class="crud-btn crud-btn-outline" data-employee-page="previous" disabled>
                <i class="feather icon-chevron-left" aria-hidden="true"></i> Trước
            </button>
            <span id="employeePageStatus" role="status">Trang 1</span>
            <button type="button" class="crud-btn crud-btn-outline" data-employee-page="next" disabled>
                Sau <i class="feather icon-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</div>
<script id="employeesConfig" type="application/json">
<?= json_encode([
    'permissions' => $crudPermissions,
    'api' => [
        'list' => $this->Url->build(['controller' => 'Employees', 'action' => 'getList']),
        'export' => $canExport ? $this->Url->build(['controller' => 'Employees', 'action' => 'exportExcel']) : null,
        'options' => $this->Url->build(['controller' => 'Employees', 'action' => 'getOptions']),
        'add' => $this->Url->build(['controller' => 'Employees', 'action' => 'add']),
        'edit' => $this->Url->build(['controller' => 'Employees', 'action' => 'edit']),
        'view' => $this->Url->build(['controller' => 'Employees', 'action' => 'profile']),
        'delete' => $this->Url->build(['controller' => 'Employees', 'action' => 'delete']),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
</script>
