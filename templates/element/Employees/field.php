<?php
$id = 'Employee-' . $field;
$multiline = $kind === 'textarea';
$placeholder = '-- Chọn ' . mb_strtolower($caption) . ' --';
?>
<div class="crud-field<?= $multiline ? ' employee-field-wide' : '' ?>">
    <span class="employee-field-icon employee-tone-<?= h($tone) ?>" aria-hidden="true">
        <i class="feather icon-<?= h($icon) ?>"></i>
    </span>
    <label id="<?= h($id) ?>-label" for="<?= h($id) ?>">
        <?= h($caption) ?>
        <?php if ($required): ?><span class="text-danger" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <?php if ($kind === 'treeSingle'): ?>
        <?= $this->element('Employees/organization_picker', ['id' => $id, 'field' => $field, 'multiple' => false]) ?>
    <?php elseif ($source === 'genders'): ?>
        <select id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input" aria-describedby="<?= h($id) ?>-error">
            <option value=""><?= h($placeholder) ?></option>
            <option value="Male">Nam</option>
            <option value="Female">Nữ</option>
            <option value="Other">Khác</option>
        </select>
    <?php elseif ($kind === 'dropdown'): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-dropdown"
             data-option-type="<?= h($source) ?>" aria-labelledby="<?= h($id) ?>-label"
             data-placeholder="<?= h($placeholder) ?>" aria-describedby="<?= h($id) ?>-error"></div>
    <?php elseif ($kind === 'date'): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"
             aria-labelledby="<?= h($id) ?>-label" aria-describedby="<?= h($id) ?>-error"></div>
    <?php elseif ($kind === 'checkbox'): ?>
        <select id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input" aria-describedby="<?= h($id) ?>-error">
            <option value="">Chưa xác định</option>
            <option value="1">Có</option>
            <option value="0">Không</option>
        </select>
    <?php elseif ($multiline): ?>
        <textarea id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input h-auto" rows="2"
                  maxlength="<?= (int)$length ?>" aria-describedby="<?= h($id) ?>-error"></textarea>
    <?php else: ?>
        <input id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input"
               type="text"
               <?= $field === 'status' ? 'placeholder="Nhập trạng thái"' : '' ?>
               <?= $kind === 'number' ? 'inputmode="decimal"' : '' ?>
               <?= $length === null ? '' : 'maxlength="' . (int)$length . '"' ?>
               <?= $required ? 'required' : '' ?> aria-describedby="<?= h($id) ?>-error">
    <?php endif; ?>
    <small id="<?= h($id) ?>-error" class="text-danger" data-employee-error="<?= h($field) ?>" hidden></small>
</div>
