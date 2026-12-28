<?php
declare(strict_types=1);

$fields = [
    'code' => ['Mã', 'text', 32, true],
    'efficiency_year' => ['Năm', 'integer', null, true],
    'seniority_month' => ['Thâm niên (tháng)', 'integer', null, true],
    'date_from' => ['Từ ngày', 'date', null, true],
    'date_to' => ['Đến ngày', 'date', null, true],
    'month1' => ['Bắt đầu tháng 1', 'decimal', null],
    'month2' => ['Bắt đầu tháng 2', 'decimal', null],
    'month3' => ['Bắt đầu tháng 3', 'decimal', null],
    'month4' => ['Bắt đầu tháng 4', 'decimal', null],
    'month5' => ['Bắt đầu tháng 5', 'decimal', null],
    'month6' => ['Bắt đầu tháng 6', 'decimal', null],
    'month7' => ['Bắt đầu tháng 7', 'decimal', null],
    'month8' => ['Bắt đầu tháng 8', 'decimal', null],
    'month9' => ['Bắt đầu tháng 9', 'decimal', null],
    'month10' => ['Bắt đầu tháng 10', 'decimal', null],
    'month11' => ['Bắt đầu tháng 11', 'decimal', null],
    'month12' => ['Bắt đầu tháng 12', 'decimal', null],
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
<p>Mức yêu cầu tính theo sản lượng mỗi giờ. Cột tháng là tháng bắt đầu tính thâm niên.</p>
