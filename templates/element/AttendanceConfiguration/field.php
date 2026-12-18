<?php
[$label, $kind, $format] = $definition;
$id = $prefix . '-' . $field;
$required = $definition[3] ?? false;
$filter ??= false;
$widget = in_array($kind, ['boolean', 'enum', 'reference', 'date', 'datetime', 'employee'], true);
$columns = $kind === 'textarea' ? 'col-12' : ($kind === 'employee' ? 'col-12 col-md-6' : 'col-12 col-sm-6 col-lg-4');
$placeholder = $filter ? 'Tất cả' : ($definition['placeholder'] ?? 'Chưa chọn');
$describedBy = $filter ? '' : ' aria-describedby="' . h($id) . '-error"';
?>
<div class="<?= h($columns) ?> crud-field">
    <label id="<?= h($id) ?>-label"<?= $widget ? '' : ' for="' . h($id) . '"' ?>>
        <?= h($label) ?><?php if ($required): ?> <span class="crud-required" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <?php if ($kind === 'employee'): ?>
        <?= $this->element('common/employee_lookup', compact('id', 'field', 'required')) ?>
    <?php elseif (in_array($kind, ['date', 'datetime'], true)): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-date"<?= $kind === 'datetime' ? ' data-format="datetime"' : '' ?>
             aria-labelledby="<?= h($id) ?>-label"<?= $describedBy ?><?= $required ? ' aria-required="true"' : '' ?>></div>
    <?php elseif ($widget): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-dropdown" data-att-option="<?= h($kind) ?>"
             <?php if ($kind === 'reference'): ?>data-source="<?= h($format) ?>"<?php else: ?>
             data-choices="<?= h(json_encode($kind === 'boolean' ? ['Không', 'Có'] : $format, JSON_THROW_ON_ERROR)) ?>"<?php endif; ?>
             data-placeholder="<?= h($placeholder) ?>"<?= $describedBy ?>
             aria-labelledby="<?= h($id) ?>-label"<?= $required ? ' aria-required="true"' : '' ?>></div>
    <?php elseif ($kind === 'textarea'): ?>
        <textarea class="crud-input h-auto" name="<?= h($field) ?>" id="<?= h($id) ?>"
                  rows="2" maxlength="<?= h($format) ?>"<?= $describedBy ?>></textarea>
    <?php elseif ($kind === 'time'): ?>
        <input class="crud-input" type="time" step="1" name="<?= h($field) ?>" id="<?= h($id) ?>"
               data-shift-time<?= $describedBy ?><?= $required ? ' required' : '' ?>>
    <?php else: ?>
        <input class="crud-input" type="text" name="<?= h($field) ?>" id="<?= h($id) ?>"<?= $describedBy ?>
               <?php if (!empty($suggestions)): ?>list="<?= h($id) ?>-suggestions"<?php endif; ?>
               <?php if ($kind === 'text'): ?>maxlength="<?= h($format) ?>"<?php elseif ($kind === 'decimal'): ?>
               inputmode="decimal"<?php else: ?>inputmode="numeric"<?php endif; ?><?= $required ? ' required' : '' ?>>
        <?php if (!empty($suggestions)): ?>
            <datalist id="<?= h($id) ?>-suggestions">
                <?php foreach ($suggestions as $value => $caption): ?>
                    <option value="<?= h($value) ?>" label="<?= h($caption) ?>"></option>
                <?php endforeach; ?>
            </datalist>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!$filter): ?>
        <small id="<?= h($id) ?>-error" class="text-danger" role="alert" data-field-error="<?= h($field) ?>" hidden></small>
    <?php endif; ?>
</div>
