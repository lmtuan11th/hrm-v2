<section id="GraduationFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="Graduation-code">Mã <span class="text-danger">*</span></label>
            <input id="Graduation-code" name="code" class="crud-input" type="text"
                   aria-describedby="Graduation-code-error" maxlength="32" required>
            <small id="Graduation-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Graduation-order_number">Thứ tự</label>
            <input id="Graduation-order_number" name="order_number" class="crud-input" type="number" step="1" min="-2147483648" max="2147483647"
                   aria-describedby="Graduation-order_number-error">
            <small id="Graduation-order_number-error" class="text-danger" data-field-error="order_number" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Graduation-graduation_name">Tên trình độ tốt nghiệp <span class="text-danger">*</span></label>
            <input id="Graduation-graduation_name" name="graduation_name" class="crud-input" type="text"
                   aria-describedby="Graduation-graduation_name-error" maxlength="50" required>
            <small id="Graduation-graduation_name-error" class="text-danger" data-field-error="graduation_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="Graduation-description">Ghi chú</label>
            <textarea id="Graduation-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="Graduation-description-error"></textarea>
            <small id="Graduation-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
