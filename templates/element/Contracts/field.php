<?php
[$field, $label, $control] = $definition;
$required = $definition[3] ?? false;
$length = $definition[4] ?? null;
$id = $prefix . '-' . $field;
$filter = $prefix === 'ContractFilter';
$width = !$filter && ($control === 'employee' || $control === 'textarea') ? 6 : 3;
$column = $prefix === 'Appendix'
    ? 'col-12 col-md-6' . (isset($moneyPair) ? '' : ' col-xl-4')
    : ($moneyPair ?? 'col-12 col-sm-6 col-lg-' . $width);
$isWidget = !in_array($control, ['text', 'textarea', 'money', 'decimal'], true);
$description = $filter ? '' : ' aria-describedby="' . h($id) . '-error"';
?>
<div class="<?= h($column) ?> crud-field">
    <label id="<?= h($id) ?>-label"<?= $isWidget ? '' : ' for="' . h($id) . '"' ?>>
        <?= h($label) ?><?php if ($required): ?> <span class="text-danger" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <?php if ($control === 'employee'): ?>
        <?= $this->element('common/employee_lookup', compact('id', 'field', 'required')) ?>
    <?php elseif ($control === 'date'): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-date" aria-labelledby="<?= h($id) ?>-label"
             <?= $description ?><?= $required ? ' aria-required="true"' : '' ?>></div>
    <?php elseif ($control === 'textarea'): ?>
        <textarea id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input" rows="2"
                  maxlength="<?= h($length) ?>"<?= $description ?>></textarea>
    <?php elseif ($isWidget): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-dropdown" data-catalog="<?= h($control) ?>"
             data-placeholder="<?= $filter ? '-- Tất cả --' : '-- Chọn ' . h(mb_strtolower($label)) . ' --' ?>"
             aria-labelledby="<?= h($id) ?>-label"<?= $description ?><?= $required ? ' aria-required="true"' : '' ?>></div>
    <?php else: ?>
        <?php if (isset($currency)): ?><div class="contract-money-pair"><?php endif; ?>
        <input id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input" type="text" maxlength="<?= h($length) ?>"
               <?= $description ?><?= $control === 'money' ? ' data-contract-money' : '' ?>
               <?= in_array($control, ['money', 'decimal'], true) ? ' inputmode="decimal"' : '' ?>
               <?= $required ? ' required' : '' ?>>
        <?php if (isset($currency)): ?>
            <div id="<?= h($prefix . '-' . $currency) ?>" data-field="<?= h($currency) ?>" data-control="jqx-dropdown"
                 data-currency-field="<?= h($currency) ?>" data-placeholder="Tiền tệ"
                 aria-label="<?= h('Tiền tệ của ' . mb_strtolower($label)) ?>"
                 aria-describedby="<?= h($prefix . '-' . $currency) ?>-warning <?= h($prefix . '-' . $currency) ?>-error"></div>
            </div>
            <small id="<?= h($prefix . '-' . $currency) ?>-warning" class="text-muted" data-currency-warning hidden></small>
            <small id="<?= h($prefix . '-' . $currency) ?>-error" class="text-danger" role="alert" data-field-error="<?= h($currency) ?>" hidden></small>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!$filter): ?>
        <small class="text-danger" role="alert" id="<?= h($id) ?>-error" data-field-error="<?= h($field) ?>" hidden></small>
    <?php endif; ?>
</div>
