<section id="RegionFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="Region-code">Mã <span class="text-danger">*</span></label>
            <input id="Region-code" name="code" class="crud-input" type="text"
                   aria-describedby="Region-code-error" maxlength="32" required>
            <small id="Region-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Region-region_name">Tên vùng <span class="text-danger">*</span></label>
            <input id="Region-region_name" name="region_name" class="crud-input" type="text"
                   aria-describedby="Region-region_name-error" maxlength="50" required>
            <small id="Region-region_name-error" class="text-danger" data-field-error="region_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Region-order_number">Thứ tự</label>
            <input id="Region-order_number" name="order_number" class="crud-input" type="text" inputmode="numeric"
                   aria-describedby="Region-order_number-error">
            <small id="Region-order_number-error" class="text-danger" data-field-error="order_number" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="Region-description">Ghi chú</label>
            <textarea id="Region-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="Region-description-error"></textarea>
            <small id="Region-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
