<div class="row">
    <div class="col-lg-3 col-sm-6 crud-field">
        <label for="filterEthnicCode">Mã dân tộc</label>
        <input id="filterEthnicCode" name="code" type="text" class="crud-input" maxlength="255">
    </div>
    <div class="col-lg-3 col-sm-6 crud-field">
        <label for="filterEthnicName">Tên dân tộc</label>
        <input id="filterEthnicName" name="name" type="text" class="crud-input" maxlength="255">
    </div>
    <div class="col-lg-3 col-sm-6 crud-field">
        <label id="filterEthnicDateFromLabel">Từ ngày tạo</label>
        <div id="filterEthnicDateFrom" data-control="jqx-date" data-field="date_from"
             aria-labelledby="filterEthnicDateFromLabel"></div>
    </div>
    <div class="col-lg-3 col-sm-6 crud-field">
        <label id="filterEthnicDateToLabel">Đến ngày tạo</label>
        <div id="filterEthnicDateTo" data-control="jqx-date" data-field="date_to"
             aria-labelledby="filterEthnicDateToLabel"></div>
    </div>
</div>
