<section class="crud-form-section">
    <h6><i class="feather icon-list" aria-hidden="true"></i> Thông tin cơ bản</h6>
    <div class="row">
        <div class="col-md-6 crud-field">
            <label for="demoCategoryCode">Mã danh mục <span class="crud-required">*</span></label>
            <input id="demoCategoryCode" name="code" class="crud-input" type="text" maxlength="45" required>
        </div>
        <div class="col-md-6 crud-field">
            <label for="demoCategoryName">Tên danh mục <span class="crud-required">*</span></label>
            <input id="demoCategoryName" name="name" class="crud-input" type="text" maxlength="255" required>
        </div>
        <div class="col-12 crud-field">
            <label for="demoCategoryDescription">Mô tả</label>
            <textarea id="demoCategoryDescription" name="description" class="crud-input h-auto" rows="3" maxlength="500"></textarea>
        </div>
        <div class="col-md-6 crud-field">
            <label for="demoCategoryOrderNo">Thứ tự</label>
            <input id="demoCategoryOrderNo" name="order_no" class="crud-input" type="number" min="0" max="2147483647" step="1" required>
        </div>
        <div class="col-md-6 crud-field">
            <label for="demoCategoryIsActive">Trạng thái</label>
            <select id="demoCategoryIsActive" name="is_active" class="crud-input">
                <option value="1">Hoạt động</option>
                <option value="0">Ngừng sử dụng</option>
            </select>
        </div>
    </div>
</section>
