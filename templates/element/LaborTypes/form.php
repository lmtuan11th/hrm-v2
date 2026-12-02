<section id="LaborTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="LaborType-code">Mã <span class="text-danger">*</span></label>
            <input id="LaborType-code" name="code" class="crud-input" type="text"
                   aria-describedby="LaborType-code-error" maxlength="32" required>
            <small id="LaborType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="LaborType-labor_type_name">Tên loại lao động <span class="text-danger">*</span></label>
            <input id="LaborType-labor_type_name" name="labor_type_name" class="crud-input" type="text"
                   aria-describedby="LaborType-labor_type_name-error" maxlength="50" required>
            <small id="LaborType-labor_type_name-error" class="text-danger" data-field-error="labor_type_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="LaborType-description">Ghi chú</label>
            <textarea id="LaborType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="LaborType-description-error"></textarea>
            <small id="LaborType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
