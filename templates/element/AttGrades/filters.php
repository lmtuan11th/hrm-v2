<div class="row">
    <?php foreach ([
        'employee_id' => ['Nhân viên', 'employee', null],
        'att_grade_type_id' => ['Phương thức tính công', 'reference', 'att_grade_types'],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'AttGradeFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
