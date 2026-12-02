<section id="ReligionFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="Religion-code">Mã <span class="text-danger">*</span></label>
            <input id="Religion-code" name="code" class="crud-input" type="text"
                   aria-describedby="Religion-code-error" maxlength="32" required>
            <small id="Religion-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Religion-order_number">Thứ tự</label>
            <input id="Religion-order_number" name="order_number" class="crud-input" type="number" step="1" min="-2147483648" max="2147483647"
                   aria-describedby="Religion-order_number-error">
            <small id="Religion-order_number-error" class="text-danger" data-field-error="order_number" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Religion-religion_name">Tên tôn giáo <span class="text-danger">*</span></label>
            <input id="Religion-religion_name" name="religion_name" class="crud-input" type="text"
                   aria-describedby="Religion-religion_name-error" maxlength="50" required>
            <small id="Religion-religion_name-error" class="text-danger" data-field-error="religion_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="Religion-description">Ghi chú</label>
            <textarea id="Religion-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="Religion-description-error"></textarea>
            <small id="Religion-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
