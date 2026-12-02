<section id="FaultTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="FaultType-code">Mã <span class="text-danger">*</span></label>
            <input id="FaultType-code" name="code" class="crud-input" type="text"
                   aria-describedby="FaultType-code-error" maxlength="32" required>
            <small id="FaultType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="FaultType-fault_type_name">Tên loại vi phạm <span class="text-danger">*</span></label>
            <input id="FaultType-fault_type_name" name="fault_type_name" class="crud-input" type="text"
                   aria-describedby="FaultType-fault_type_name-error" maxlength="150" required>
            <small id="FaultType-fault_type_name-error" class="text-danger" data-field-error="fault_type_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="FaultType-description">Ghi chú</label>
            <textarea id="FaultType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="FaultType-description-error"></textarea>
            <small id="FaultType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
