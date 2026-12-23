<?php
declare(strict_types=1);

$definitions = [
    'code' => ['Mã bậc', 'text', 32, true],
    'salary_rank_id' => ['Ngạch lương', 'reference', 'salary_rank_id', true],
    'salary_rank_detail_name' => ['Tên chi tiết/bậc lương', 'text', 100, true],
    'amount' => ['Mức tiền 1', 'decimal', 0],
    'amount2' => ['Mức tiền 2', 'decimal', 0],
    'amount_ins' => ['Mức tiền bảo hiểm', 'decimal', 0],
    'rate_amount' => ['Hệ số/tỷ lệ tiền', 'decimal', 0],
    'rate_amount_ins' => ['Hệ số/tỷ lệ bảo hiểm', 'decimal', 0],
    'rank_type' => ['Loại bậc', 'text', 50],
    'description' => ['Mô tả', 'textarea', 100],
];
?>
<div class="row">
    <?php foreach ($definitions as $field => $definition) : ?>
        <?= $this->element('AttendanceConfiguration/field', [
            'prefix' => 'SalaryRankDetails', 'field' => $field, 'definition' => $definition,
        ]) ?>
    <?php endforeach; ?>
</div>
<small class="text-muted">Nhập số có dấu chấm thập phân, tối đa 4 chữ số lẻ.</small>
