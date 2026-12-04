<div class="col-12 col-sm-6 col-lg-4 crud-field">
    <label id="<?= h($id) ?>-label">Đơn vị áp dụng</label>
    <?= $this->element('Employees/organization_picker', [
        'id' => $id, 'field' => 'org_structure_id', 'multiple' => false,
    ]) ?>
    <small id="<?= h($id) ?>-error" class="text-danger" data-field-error="org_structure_id" role="alert" hidden></small>
</div>
