<div class="row">
    <?php foreach ([
        'overtime_type' => ['Phân loại tăng ca', 'enum', $overtimeTypes],
        'payment_type' => ['Hình thức thanh toán', 'enum', $paymentTypes],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'OvertimeTypeFilter',
            'field' => $field,
            'definition' => $definition,
            'filter' => true,
        ]) ?>
    <?php endforeach; ?>
</div>
