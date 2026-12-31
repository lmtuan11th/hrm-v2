<?php
declare(strict_types=1);

$term = $contract['indefinite'] ? 'Không xác định thời hạn' : null;
if (!$contract['indefinite'] && $contract['duration_month'] !== null) {
    $term = preg_replace('/(\.\d*?)0+$/', '$1', (string)$contract['duration_month']);
    $term = rtrim($term, '.') . ' tháng';
}
?>
<h2><i class="feather icon-file-text blue" aria-hidden="true"></i><?= h($contract['contract_no'] ?: '—') ?></h2>
<?= $this->element('Portal/status', ['status' => $contract['status']]) ?>
<?= $this->element('Portal/fields', [
    'values' => $contract + ['term' => $term],
    'labels' => [
        'type_name' => 'Loại hợp đồng', 'type' => 'Phân loại', 'date_signed' => 'Ngày ký',
        'date_start' => 'Ngày bắt đầu', 'date_end' => 'Ngày hết hạn', 'term' => 'Thời hạn',
    ],
]) ?>
