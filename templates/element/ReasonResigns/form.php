<section id="ReasonResignFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="ReasonResign-code">Mã <span class="text-danger">*</span></label>
            <input id="ReasonResign-code" name="code" class="crud-input" type="text"
                   aria-describedby="ReasonResign-code-error" maxlength="32" required>
            <small id="ReasonResign-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="ReasonResign-reason_resign_name">Tên lý do nghỉ việc <span class="text-danger">*</span></label>
            <input id="ReasonResign-reason_resign_name" name="reason_resign_name" class="crud-input" type="text"
                   aria-describedby="ReasonResign-reason_resign_name-error" maxlength="50" required>
            <small id="ReasonResign-reason_resign_name-error" class="text-danger" data-field-error="reason_resign_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="ReasonResign-description">Ghi chú</label>
            <textarea id="ReasonResign-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="ReasonResign-description-error"></textarea>
            <small id="ReasonResign-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
