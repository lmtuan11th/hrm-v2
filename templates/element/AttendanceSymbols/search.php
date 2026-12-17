<form id="formSearchAttendanceSymbols" autocomplete="off">
    <?= $this->element('common/crud_toolbar', [
        'placeholder' => 'Tìm mã nghiệp vụ, ký hiệu hoặc diễn giải...',
        'filterId' => 'attendanceSymbolsAdvancedFilters',
    ]) ?>
    <?= $this->element('common/search_panel', [
        'panelId' => 'attendanceSymbolsAdvancedFilters',
        'filterElement' => 'AttendanceSymbols/filters',
    ]) ?>
</form>
