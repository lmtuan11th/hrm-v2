<form id="formSearchPositions" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm theo mã hoặc tên vị trí công việc...',
        'filterId' => 'PositionsAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'PositionsAdvancedFilters',
        'filterElement' => 'Positions/filters',
    ]) ?>
</form>
