<form id="formSearchJobTitles" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên chức danh công việc...',
        'filterId' => 'JobTitlesAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'JobTitlesAdvancedFilters',
        'filterElement' => 'JobTitles/filters',
    ]) ?>
</form>
