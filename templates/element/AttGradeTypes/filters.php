<div class="row">
    <?php foreach ([
        'tracking_method_type' => ['Ghi nhận công', 'enum', ['InOut' => 'Có quẹt thẻ', 'NoInOut' => 'Không quẹt thẻ']],
        'method_count_type' => ['Cách tính công', 'enum', ['Addition' => 'Cộng công', 'Subtraction' => 'Trừ công']],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'AttGradeTypeFilter', 'field' => $field, 'definition' => $definition, 'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
