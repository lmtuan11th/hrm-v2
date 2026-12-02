<section id="DisciplineTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="DisciplineType-code">Mã <span class="text-danger">*</span></label>
            <input id="DisciplineType-code" name="code" class="crud-input" type="text"
                   aria-describedby="DisciplineType-code-error" maxlength="32" required>
            <small id="DisciplineType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="DisciplineType-discipline_type_name">Tên loại kỷ luật <span class="text-danger">*</span></label>
            <input id="DisciplineType-discipline_type_name" name="discipline_type_name" class="crud-input" type="text"
                   aria-describedby="DisciplineType-discipline_type_name-error" maxlength="50" required>
            <small id="DisciplineType-discipline_type_name-error" class="text-danger" data-field-error="discipline_type_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="DisciplineType-description">Ghi chú</label>
            <textarea id="DisciplineType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="DisciplineType-description-error"></textarea>
            <small id="DisciplineType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
