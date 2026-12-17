<?php
declare(strict_types=1);

?>
<div class="row">
    <div class="col-lg-4 col-sm-6 crud-field">
        <label for="filterSymbolCategory">Nhóm ký hiệu</label>
        <input id="filterSymbolCategory" name="category" class="crud-input" list="symbolCategories"
               maxlength="100" placeholder="Tất cả nhóm">
    </div>
    <div class="col-lg-4 col-sm-6 crud-field">
        <label id="filterSymbolDateLabel">Tra cứu hiệu lực tại ngày</label>
        <div id="filterSymbolDate" data-control="jqx-date" data-field="effective_on"
             aria-labelledby="filterSymbolDateLabel"></div>
    </div>
    <div class="col-lg-4 col-sm-6 crud-field">
        <label id="filterSymbolStatusLabel">Trạng thái hôm nay</label>
        <div id="filterSymbolStatus" data-control="jqx-dropdown" data-field="status"
             aria-labelledby="filterSymbolStatusLabel"></div>
    </div>
</div>
