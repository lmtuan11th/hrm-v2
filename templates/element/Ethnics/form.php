<section class="crud-form-section">
    <h6><i class="feather icon-list" aria-hidden="true"></i> Thông tin dân tộc</h6>
    <div class="row">
        <div class="col-md-6 crud-field">
            <label for="ethnicCode">Mã dân tộc <span class="crud-required">*</span></label>
            <input id="ethnicCode" name="code" class="crud-input" type="text" maxlength="32"
                   aria-describedby="ethnicCodeError" required>
            <small id="ethnicCodeError" class="text-danger" data-ethnic-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ethnicName">Tên dân tộc <span class="crud-required">*</span></label>
            <input id="ethnicName" name="name" class="crud-input" type="text" maxlength="50"
                   aria-describedby="ethnicNameError" required>
            <small id="ethnicNameError" class="text-danger" data-ethnic-error="name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="ethnicDescription">Mô tả</label>
            <textarea id="ethnicDescription" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="ethnicDescriptionError"></textarea>
            <small id="ethnicDescriptionError" class="text-danger" data-ethnic-error="description" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ethnicOrderNo">Thứ tự hiển thị</label>
            <input id="ethnicOrderNo" name="order_no" class="crud-input" type="number" step="1"
                   aria-describedby="ethnicOrderError">
            <small id="ethnicOrderError" class="text-danger" data-ethnic-error="order_no" hidden></small>
        </div>
    </div>
</section>
