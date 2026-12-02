<form id="formSearchLaborForms" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên hình thức lao động...',
        'filterId' => 'LaborFormsAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'LaborFormsAdvancedFilters',
        'filterElement' => 'LaborForms/filters',
    ]) ?>
</form>
