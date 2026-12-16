<?php
declare(strict_types=1);

use App\Model\Table\WorkHistoriesTable;

$id = ($filter ? 'wh-filter-' : 'wh-') . $field;
$label = $spec[0];
$kind = $spec[1] ?? 'reference';
$required = !$filter && in_array($field, ['employee_id', 'date_effective'], true);
$column = $filter ? 'col-sm-6 col-lg-4 col-xxl-3' : ($kind === 'memo' ? '' : 'col-sm-6 col-lg-4');
?>
<div class="crud-field col-12 <?= h($column) ?>">
    <label id="<?= h($id) ?>-label" for="<?= h($id) ?>">
        <?= h($label) ?><?php if ($required): ?> <span class="text-danger">*</span><?php endif; ?>
    </label>
    <?php if ($kind === 'employee'): ?>
        <?= $this->element('common/employee_lookup', compact('id', 'field', 'required')) ?>
    <?php elseif ($kind === 'tree'): ?>
        <?= $this->element('Employees/organization_picker', ['id' => $id, 'field' => $field, 'multiple' => false]) ?>
    <?php elseif ($kind === 'status'): ?>
        <select class="crud-input" id="<?= h($id) ?>" name="status">
            <option value="">Tất cả trạng thái</option>
            <?php foreach (WorkHistoriesTable::STATUSES as $key => $caption): ?>
                <option value="<?= h($key) ?>"><?= h($caption) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($kind === 'date'): ?>
        <div id="<?= h($id) ?>" data-control="jqx-date" data-field="<?= h($field) ?>"
             aria-labelledby="<?= h($id) ?>-label" aria-required="<?= $required ? 'true' : 'false' ?>"></div>
    <?php elseif ($kind === 'reference'): ?>
        <div id="<?= h($id) ?>" data-control="jqx-dropdown" data-field="<?= h($field) ?>"
             data-history-reference data-placeholder="-- Chọn <?= h(mb_strtolower($label)) ?> --"
             aria-labelledby="<?= h($id) ?>-label"></div>
        <small hidden class="text-muted" data-history-note></small>
    <?php elseif ($kind === 'memo'): ?>
        <textarea class="crud-input h-auto" id="<?= h($id) ?>" name="<?= h($field) ?>"
                  rows="2" maxlength="<?= (int)$spec[2] ?>"></textarea>
    <?php elseif ($kind === 'snapshot'): ?>
        <input class="crud-input" type="text" id="<?= h($id) ?>" readonly placeholder="Theo nhân viên đã chọn">
    <?php else: ?>
        <input class="crud-input" type="text" id="<?= h($id) ?>" name="<?= h($field) ?>"
               maxlength="<?= (int)$spec[2] ?>" <?= $kind === 'number' ? 'inputmode="numeric" placeholder="Nhập mã số"' : '' ?>>
    <?php endif; ?>
</div>
