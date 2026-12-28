<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã định mức', 'text', 32, true],
    'efficiency_year' => ['Năm áp dụng', 'integer', null, true],
    'seniority_month' => ['Thâm niên (tháng)', 'integer', null, true],
    'date_from' => ['Hiệu lực từ ngày', 'date', null, true],
    'date_to' => ['Hiệu lực đến ngày', 'date', null, true],
    'month1' => ['Vào làm tháng 1', 'decimal', null],
    'month2' => ['Vào làm tháng 2', 'decimal', null],
    'month3' => ['Vào làm tháng 3', 'decimal', null],
    'month4' => ['Vào làm tháng 4', 'decimal', null],
    'month5' => ['Vào làm tháng 5', 'decimal', null],
    'month6' => ['Vào làm tháng 6', 'decimal', null],
    'month7' => ['Vào làm tháng 7', 'decimal', null],
    'month8' => ['Vào làm tháng 8', 'decimal', null],
    'month9' => ['Vào làm tháng 9', 'decimal', null],
    'month10' => ['Vào làm tháng 10', 'decimal', null],
    'month11' => ['Vào làm tháng 11', 'decimal', null],
    'month12' => ['Vào làm tháng 12', 'decimal', null],
    'description' => ['Ghi chú', 'textarea', 100],
];
?>
<div class="row g-3" data-product-record>

    <?php foreach ($fields as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'Efficiencies', 'field' => $field, 'definition' => $definition,
            'filter' => false,
        ]) ?>
    <?php endforeach; ?>
</div>
<p>Định mức là khối lượng công việc cần hoàn thành trong một giờ hưởng lương.
    Chọn mức theo thâm niên và tháng nhân viên bắt đầu làm việc, ví dụ “Vào làm tháng 3”.</p>
