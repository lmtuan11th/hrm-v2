<div class="row">
    <?php foreach ([
        'code' => ['Mã loại tăng ca', 'text', 32, true],
        'overtime_type_name' => ['Tên loại tăng ca', 'text', 100, true],
        'overtime_type' => [
            'Phân loại tăng ca', 'enum', $overtimeTypes, 'placeholder' => 'Chọn phân loại tăng ca',
        ],
        'payment_type' => [
            'Hình thức thanh toán', 'enum', $paymentTypes, 'placeholder' => 'Chọn hình thức thanh toán',
        ],
        'overtime_rate' => ['Hệ số tăng ca', 'decimal', 10],
        'cash_rate' => ['Hệ số tiền', 'decimal', 10],
        'compensatory_rate' => ['Hệ số nghỉ bù', 'decimal', 10],
        'tax_rate' => ['Tỷ lệ thuế', 'decimal', 10],
        'description' => ['Ghi chú', 'textarea', 100],
    ] as $field => $definition): ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'OvertimeType', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
<small class="text-muted">Dùng dấu chấm cho phần thập phân, tối đa 4 chữ số. Hệ số không làm thay đổi số giờ OT trên bảng chấm công.</small>
