<?php
declare(strict_types=1);

$definitions = [
    'employee_id' => ['Nhân viên', 'employee', null],
    'date_from' => ['Hiệu lực từ ngày', 'date', null],
    'date_to' => ['Hiệu lực đến ngày', 'date', null],
];
if ($gradeFilter) {
    $definitions['sal_grade_type_id'] = ['Phương thức lương', 'reference', 'sal_grade_type_id'];
}
$id = $prefix . '-org_structure_id';
?>
<div class="row gx-3">
    <div class="crud-field col-12 col-sm-6 col-lg-4">
        <label id="<?= h($id) ?>-label" for="<?= h($id) ?>">Bộ phận</label>
        <?= $this->element('Employees/organization_picker', [
            'id' => $id, 'field' => 'org_structure_id', 'multiple' => false,
        ]) ?>
    </div>
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => $prefix, 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
