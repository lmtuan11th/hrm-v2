<section id="RewardTypeFields">
    <div class="row g-3">
        <div class="col-md-6 crud-field">
            <label for="RewardType-code">Mã <span class="text-danger">*</span></label>
            <input id="RewardType-code" name="code" class="crud-input" type="text"
                   aria-describedby="RewardType-code-error" maxlength="32" required>
            <small id="RewardType-code-error" class="text-danger" data-field-error="code" hidden></small>
        </div>
        <div class="col-md-6 crud-field">
            <label for="RewardType-reward_type_name">Tên loại khen thưởng <span class="text-danger">*</span></label>
            <input id="RewardType-reward_type_name" name="reward_type_name" class="crud-input" type="text"
                   aria-describedby="RewardType-reward_type_name-error" maxlength="50" required>
            <small id="RewardType-reward_type_name-error" class="text-danger" data-field-error="reward_type_name" hidden></small>
        </div>
        <div class="col-12 crud-field">
            <label for="RewardType-description">Ghi chú</label>
            <textarea id="RewardType-description" name="description" class="crud-input h-auto" rows="3" maxlength="100"
                      aria-describedby="RewardType-description-error"></textarea>
            <small id="RewardType-description-error" class="text-danger" data-field-error="description" hidden></small>
        </div>
    </div>
</section>
