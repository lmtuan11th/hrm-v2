<section id="EducationFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="Education-code">Mã <span class="text-danger">*</span></label>
            <input id="Education-code" name="code" class="crud-input" type="text"
                   aria-describedby="Education-code-error" maxlength="32" required>
            <small id="Education-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Education-order_no">Thứ tự</label>
            <input id="Education-order_no" name="order_no" class="crud-input" type="number" step="1" min="-2147483648" max="2147483647"
                   aria-describedby="Education-order_no-error">
            <small id="Education-order_no-error" class="text-danger" data-field-error="order_no" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Education-education_name">Tên trình độ học vấn <span class="text-danger">*</span></label>
            <input id="Education-education_name" name="education_name" class="crud-input" type="text"
                   aria-describedby="Education-education_name-error" maxlength="50" required>
            <small id="Education-education_name-error" class="text-danger" data-field-error="education_name" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="Education-graduation_id">Trình độ tốt nghiệp</label>
            <select id="Education-graduation_id" name="graduation_id" class="crud-input" aria-describedby="Education-graduation_id-error">
                <option value="">Chưa chọn</option>
            </select>
            <small id="Education-graduation_id-error" class="text-danger" data-field-error="graduation_id" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="Education-description">Ghi chú</label>
            <textarea id="Education-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="Education-description-error"></textarea>
            <small id="Education-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
