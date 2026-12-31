<?php
declare(strict_types=1);

use App\Service\DutyFields;
?>
<?php foreach ($day['turns'] ?? [] as $turn) : ?>
    <div class="time-record">
        <strong><?= h($turn['type'] ?: 'Trực') ?> · <?= h($turn['code'] ?: '—') ?></strong>
        <span class="personal-badge is-active"><?= h($turn['status']) ?></span>
        <?php foreach ($turn['windows'] as $part => $window) : ?>
            <p><?= h(DutyFields::LABELS['period'][$part]) ?> · <?= h($window['start']) ?> → <?= h($window['end']) ?></p>
        <?php endforeach; ?>
        <?php if (!$turn['windows']) : ?><p>Chưa xác định giờ trực.</p><?php endif; ?>
        <?php if ($turn['rest_date']) : ?><p>Ra trực <?= h($turn['rest_date']) ?></p><?php endif; ?>
        <?php if (!$plansOnly) : ?>
            <?= $this->element('Portal/time_fields', [
                'values' => $turn + ['log' => $turn['requires_log'] ? 'Bắt buộc' : 'Miễn log'],
                'labels' => ['unit' => 'Đơn vị', 'policy' => 'Chính sách', 'log' => 'Chấm công', 'confirmation' => 'Xác nhận'],
            ]) ?>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php foreach ($day['rests'] ?? [] as $rest) : ?>
    <div class="time-record">
        <strong><?= h($rest['rest_type']) ?></strong>
        <span class="personal-badge is-active">Đã duyệt</span>
        <p><?= h($rest['type']) ?> · Ngày trực <?= h($rest['duty_date']) ?> · <?= h($rest['policy']) ?></p>
    </div>
<?php endforeach; ?>
<?php if (!empty($day['conflict'])) : ?>
    <p class="personal-warning">Kết quả trực cần HR đối soát.</p>
<?php endif; ?>
<?php foreach ($day['adjustments'] ?? [] as $entry) : ?>
    <div class="time-record">
        <strong><?= h($entry['kind']) ?> · Kết quả đã lưu</strong>
        <?= $this->element('Portal/time_fields', [
            'values' => $entry,
            'labels' => ['base' => 'Công gốc', 'adjustment' => 'Điều chỉnh', 'result' => 'Sau điều chỉnh',
                'calculated_at' => 'Thời điểm tính', 'confirmation' => 'Xác nhận'],
        ]) ?>
    </div>
<?php endforeach; ?>
