<?php
[$field, $label, $control] = $definition;
$required = $definition[3] ?? false;
$length = $definition[4] ?? null;
$id = $prefix . '-' . $field;
$filter = $prefix === 'ContractFilter';
$icon = $filter ? null : match ($field) {
    'employee_id' => ['user', 'teal'],
    'work_history_id' => ['briefcase', 'blue'],
    'code' => ['hash', 'indigo'],
    'contract_no' => ['file-text', 'blue'],
    'contract_type_id', 'appendix_contract_type_id' => ['layers', 'violet'],
    'status' => ['activity', 'teal'],
    'date_signed' => ['edit-2', 'cyan'],
    'date_start', 'date_effect' => ['calendar', 'green'],
    'date_end' => ['clock', 'orange'],
    'employee_signed_id' => ['user-check', 'indigo'],
    'description' => ['align-left', 'teal'],
    'file_attached' => ['paperclip', 'slate'],
    'salary_rank_id' => ['award', 'blue'],
    'salary_rank_detail_id' => ['bar-chart-2', 'green'],
    'personal_rate' => ['percent', 'violet'],
    'basic_salary' => ['credit-card', 'amber'],
    'insurance_salary' => ['shield', 'pink'],
    default => ['plus-circle', 'amber'],
};
$isWidget = !in_array($control, ['text', 'textarea', 'money', 'decimal'], true);
$description = $filter ? '' : ' aria-describedby="' . h($id) . '-error"';
?>
<div class="<?= $filter ? 'col-12 col-sm-6 col-lg-3 ' : '' ?>crud-field">
    <?php if ($icon): ?>
        <span class="employee-field-icon employee-tone-<?= h($icon[1]) ?>" aria-hidden="true">
            <i class="feather icon-<?= h($icon[0]) ?>"></i>
        </span>
    <?php endif; ?>
    <label id="<?= h($id) ?>-label"<?= $isWidget ? '' : ' for="' . h($id) . '"' ?>>
        <?= h($label) ?><?php if ($required): ?> <span class="text-danger" aria-hidden="true">*</span><?php endif; ?>
    </label>
    <?php if ($control === 'employee'): ?>
        <?= $this->element('common/employee_lookup', compact('id', 'field', 'required')) ?>
    <?php elseif ($control === 'date'): ?>
        <div id="<?= h($id) ?>" data-field="<?= h($field) ?>" data-control="jqx-date" aria-labelledby="<?= h($id) ?>-label"
             <?= $description ?><?= $required ? ' aria-required="true"' : '' ?>></div>
    <?php elseif ($control === 'textarea'): ?>
        <textarea id="<?= h($id) ?>" name="<?= h($field) ?>" class="crud-input h-auto" rows="2"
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
