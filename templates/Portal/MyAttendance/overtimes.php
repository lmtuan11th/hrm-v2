<?php
declare(strict_types=1);

$this->assign('title', 'Lịch sử tăng ca');
?>
<div class="personal-page time-page">
    <h1>Lịch sử tăng ca</h1>
    <?= $this->element('Portal/period', compact('month')) ?>
    <section class="personal-card">
        <h2><i class="feather icon-watch orange"></i>Đăng ký tăng ca</h2>
        <?php if (!$overtimes['requests']) : ?><p>Chưa có đơn tăng ca trong tháng.</p><?php endif; ?>
        <?php foreach ($overtimes['requests'] as $request) : ?>
            <div class="time-record">
                <strong><?= h($request['date']) ?></strong>
                <span class="personal-badge"><?= h($request['status']) ?></span>
                <?= $this->element('Portal/time_fields', [
                    'values' => $request,
                    'labels' => ['start' => 'Từ giờ', 'end' => 'Đến giờ', 'approved' => 'Giờ duyệt toàn đơn'],
                ]) ?>
                <?php foreach ($request['slots'] as $slot) : ?>
                    <p><?= h($slot['type'] ?? 'Chưa xác định loại') ?> · <?= h($slot['hours'] ?? '—') ?> giờ đăng ký</p>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
    <section class="personal-card">
        <h2><i class="feather icon-list teal"></i>Đối chiếu theo ngày và loại</h2>
        <p>Giờ duyệt được phân bổ theo loại. Giờ đã tính lấy từ chi tiết bảng công.</p>
        <?php if (!$overtimes['calculated']) : ?><p>Chưa có dữ liệu đối chiếu.</p><?php endif; ?>
        <?php foreach ($overtimes['calculated'] as $row) : ?>
            <div class="time-record">
                <strong><?= h($row['date']) ?> · <?= h($row['type']) ?></strong>
                <span class="personal-badge"><?= h($row['status'] ?: 'Chưa xác định') ?></span>
                <span class="personal-badge"><?= h($row['state']) ?></span>
                <?= $this->element('Portal/time_fields', [
                    'values' => $row,
                    'labels' => ['requested' => 'Giờ đăng ký', 'approved' => 'Giờ duyệt phân bổ', 'calculated' => 'Giờ đã tính'],
                ]) ?>
            </div>
        <?php endforeach; ?>
    </section>
</div>
