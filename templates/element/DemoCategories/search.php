<form id="formSearchDemoCategories" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên danh mục mẫu...',
        'filterId' => 'demoCategoryAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'demoCategoryAdvancedFilters',
        'filterElement' => 'DemoCategories/filters',
    ]) ?>
</form>
