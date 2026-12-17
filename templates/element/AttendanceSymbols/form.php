<section class="crud-form-section">
    <p class="text-muted">Chỉ sửa hoặc xóa phiên bản chờ hiệu lực. Tạo phiên bản mới để thay đổi quy định từ
        một ngày trong tương lai. Phiên bản trước kết thúc vào ngày liền kề trước đó.</p>
    <p id="symbolSupport" class="text-warning-emphasis" hidden></p>
    <datalist id="symbolCategories">
        <?php foreach ($categories as $category) : ?>
            <option value="<?= h($category) ?>"></option>
        <?php endforeach; ?>
    </datalist>
    <div class="row">
        <?php foreach (
        [
            'rule_key' => ['Mã nghiệp vụ cố định', 64, 5],
            'code' => ['Ký hiệu', 32, 3],
            'category' => ['Nhóm ký hiệu', 100, 4],
            'label' => ['Diễn giải', 255, 12],
        ] as $field => [$label, $length, $width]
) : ?>
            <div class="col-md-<?= $width ?> crud-field">
                <label for="symbol_<?= $field ?>"><?= h($label) ?> <span class="crud-required">*</span></label>
                <input id="symbol_<?= $field ?>" name="<?= $field ?>" type="text" maxlength="<?= $length ?>"
                       class="crud-input" <?= $field === 'category' ? 'list="symbolCategories"' : '' ?> required>
                <small class="text-danger" data-symbol-error="<?= $field ?>" hidden></small>
            </div>
        <?php endforeach; ?>
        <?php foreach (
        [
            'work_days' => 'Công',
            'leave_days' => 'Phép',
            'holiday_days' => 'Nghỉ lễ',
            'holiday_work_days' => 'Làm lễ',
        ] as $field => $label
) : ?>
            <div class="col-md-3 col-6 crud-field">
                <label for="symbol_<?= $field ?>"><?= h($label) ?> <span class="crud-required">*</span></label>
                <input id="symbol_<?= $field ?>" name="<?= $field ?>" type="number" class="crud-input"
                       min="0" max="9999.999999" step="0.000001" inputmode="decimal" required>
                <small class="text-danger" data-symbol-error="<?= $field ?>" hidden></small>
            </div>
        <?php endforeach; ?>
        <div class="col-md-4 crud-field">
            <label for="symbolOrder">Thứ tự</label>
            <input id="symbolOrder" name="sort_order" class="crud-input" type="number"
                   min="0" max="2147483647" required>
            <small class="text-danger" data-symbol-error="sort_order" hidden></small>
        </div>
        <?php foreach ([
            'date_effective' => 'Ngày hiệu lực *',
            'date_expiry' => 'Ngày hết hiệu lực',
        ] as $field => $label) : ?>
            <div class="col-md-4 crud-field">
                <label id="symbol_<?= $field ?>Label"><?= h($label) ?></label>
                <div id="symbol_<?= $field ?>" data-control="jqx-date" data-field="<?= $field ?>"
                     aria-labelledby="symbol_<?= $field ?>Label"></div>
                <small class="text-danger" data-symbol-error="<?= $field ?>" hidden></small>
            </div>
        <?php endforeach; ?>
        <div class="col-12 crud-field">
            <label for="symbolNote">Ghi chú</label>
            <textarea id="symbolNote" name="description" class="crud-input" rows="2" maxlength="255"></textarea>
            <small class="text-danger" data-symbol-error="description" hidden></small>
        </div>
    </div>
</section>
