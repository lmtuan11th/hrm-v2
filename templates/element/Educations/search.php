<form id="formSearchEducations" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên trình độ học vấn...',
        'filterId' => 'EducationsAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'EducationsAdvancedFilters',
        'filterElement' => 'Educations/filters',
    ]) ?>
</form>
