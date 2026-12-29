<form id="formSearchEmployees" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm mã, họ tên hoặc điện thoại...',
        'filterId' => 'employeeAdvancedFilters',
    ]) ?>
    <?= $this->element('Employees/filters', ['primary' => true]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'employeeAdvancedFilters',
        'filterElement' => 'Employees/filters',
    ]) ?>
</form>
