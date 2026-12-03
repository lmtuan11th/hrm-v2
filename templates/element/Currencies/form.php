<?php use App\Model\Table\CurrenciesTable; ?>
<div class="row">
    <?php foreach ([
        ['code', 'Mã tiền tệ', CurrenciesTable::CODE_LENGTH],
        ['currency_name', 'Tên tiền tệ', CurrenciesTable::NAME_LENGTH],
    ] as [$field, $label, $length]): ?>
        <div class="col-md-6 crud-field">
            <label for="Currency-<?= h($field) ?>"><?= h($label) ?> <span class="crud-required">*</span></label>
            <input id="Currency-<?= h($field) ?>" type="text" name="<?= h($field) ?>" class="crud-input"
                   maxlength="<?= h($length) ?>" required aria-describedby="Currency-<?= h($field) ?>-error">
            <small id="Currency-<?= h($field) ?>-error" class="text-danger" data-field-error="<?= h($field) ?>" hidden></small>
        </div>
    <?php endforeach; ?>
    <div class="col-12 crud-field">
        <label for="Currency-description">Ghi chú</label>
        <textarea id="Currency-description" name="description" class="crud-input h-auto" rows="2"
                  maxlength="<?= CurrenciesTable::DESCRIPTION_LENGTH ?>" aria-describedby="Currency-description-error"></textarea>
        <small id="Currency-description-error" class="text-danger" data-field-error="description" hidden></small>
    </div>
    <div class="col-12">
        <div class="form-check">
            <input id="Currency-is_default" type="checkbox" name="is_default" class="form-check-input"
                   aria-describedby="Currency-is_default-error"<?= $canManageDefault ? '' : ' data-read-only disabled' ?>>
            <label for="Currency-is_default" class="form-check-label">Tiền tệ mặc định</label>
            <small id="Currency-is_default-error" class="text-danger" data-field-error="is_default" hidden></small>
        </div>
        <?php if (!$canManageDefault): ?>
            <small class="text-muted">Chính sách thiết lập mặc định đang chờ xác nhận.</small>
        <?php endif; ?>
    </div>
</div>
