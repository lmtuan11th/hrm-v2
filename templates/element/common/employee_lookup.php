<div class="employee-lookup" data-employee-lookup>
    <input id="<?= h($id) ?>-search" type="search" class="crud-input mb-2" autocomplete="off"
           aria-label="Tìm theo mã hoặc họ tên nhân viên" placeholder="Tìm theo mã hoặc họ tên">
    <div id="<?= h($id) ?>" data-control="jqx-dropdown" data-field="<?= h($field ?? 'employee_id') ?>"
         aria-labelledby="<?= h($id) ?>-label"<?= $required ? ' aria-required="true"' : '' ?>></div>
    <small class="text-muted" data-employee-lookup-status role="status" hidden></small>
</div>
