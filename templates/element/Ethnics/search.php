<form id="formSearchEthnics" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên dân tộc...',
        'filterId' => 'ethnicsAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'ethnicsAdvancedFilters',
        'filterElement' => 'Ethnics/filters',
    ]) ?>
</form>
