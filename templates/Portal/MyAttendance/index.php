<?php
declare(strict_types=1);

use App\Service\DutyFields;

$this->assign('title', 'Bảng công');
$totals = $sheet['totals'] ?? [];
$labels = [
    'std_work_day' => 'Công chuẩn', 'real_work_day' => 'Công thực tế', 'paid_work_day' => 'Công hưởng lương',
    'duty_days' => 'Ngày trực', 'duty_turns' => 'Ca trực', 'duty_adjustment' => 'Công điều chỉnh trực và ra trực',
    'paid_leave_hours' => 'Nghỉ có lương (giờ)', 'un_paid_leave_hours' => 'Nghỉ không lương (giờ)',
    'late_hours' => 'Trễ (giờ)', 'early_hours' => 'Sớm (giờ)', 'late_early_count' => 'Lần trễ/sớm',
    'night_shift_hours' => 'Giờ đêm', 'weekend_hours' => 'Giờ ngày nghỉ', 'weekend_night_hours' => 'Giờ đêm ngày nghỉ',
    'holiday_hours' => 'Giờ ngày lễ', 'holiday_night_hours' => 'Giờ đêm ngày lễ',
];
$minutes = [
    'late_min' => 'Trễ gốc (phút)', 'early_min' => 'Sớm gốc (phút)',
    'late_min_round' => 'Trễ sau xử lý (phút)', 'early_min_round' => 'Sớm sau xử lý (phút)',
];
$types = DutyFields::LABELS['day_type'];
?>
<div class="personal-page time-page">
    <h1>Bảng công</h1>
    <?= $this->element('Portal/period', compact('month')) ?>
    <?php if ($sheet['duplicate']) : ?>
        <p class="personal-warning">Nhiều bảng công cùng kỳ. Vui lòng liên hệ HR để đối soát.</p>
    <?php else : ?>
        <section class="personal-card">
            <h2><i class="feather icon-list teal"></i><?= h($sheet['from']) ?> → <?= h($sheet['to']) ?></h2>
            <?php if ($totals) : ?>
                <p>Đã tính bảng công<?= $sheet['updated'] ? ' · Cập nhật ' . h($sheet['updated']) : '' ?></p>
                <?php if ($sheet['duty_conflict']) : ?>
                    <p class="personal-warning">Kết quả trực cần HR đối soát.</p>
                <?php endif; ?>
                <?= $this->element('Portal/time_fields', ['values' => $totals, 'labels' => $labels]) ?>
                <?php foreach ($sheet['overtime'] as $slot) : ?>
                    <p>Tăng ca · <?= h($slot['type']) ?> · <?= h($slot['hours'] ?? '—') ?> giờ</p>
                <?php endforeach; ?>
            <?php else : ?>
                <p>Chưa tính bảng công kỳ này.</p>
            <?php endif; ?>
        </section>
        <h2>Chi tiết ngày công</h2>
        <?php if (!$sheet['days']) : ?><p>Chưa có dữ liệu ngày công.</p><?php endif; ?>
        <?php foreach ($sheet['days'] as $day => $entry) : ?>
            <details class="personal-card">
                <summary>
                    <strong><?= h($day) ?></strong>
                    <span><?= h($entry['unit'] ?? '—') ?></span>
                    <?php if (isset($entry['symbol'])) : ?>
                        <span class="personal-badge is-active"><?= h($entry['symbol']) ?></span>
                    <?php endif; ?>
                    <?php foreach ($entry['workdays'] ?? [] as $work) : ?>
                        <span class="personal-badge<?= $work['missing'] ? ' is-missing' : '' ?>"><?= h($work['status']) ?></span>
                    <?php endforeach; ?>
                </summary>
                <?php foreach ($entry['workdays'] ?? [] as $work) : ?>
                    <div class="time-record">
                        <strong>Ngày công · <?= h($work['shift'] ?: '—') ?></strong>
                        <?php if (!$work['analyzed']) : ?>
                            <p>Chưa có kết quả phân tích ngày công.</p>
                        <?php else : ?>
                            <?= $this->element('Portal/time_fields', [
                                'values' => $work + ['kind' => $types[$work['type']] ?? null],
                                'labels' => ['kind' => 'Loại ngày', 'in' => 'Giờ vào', 'out' => 'Giờ ra',
                                    'hours' => 'Giờ làm', 'leave' => 'Nghỉ phép'] + $minutes,
                            ]) ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!empty($entry['note'])) : ?><p><?= h($entry['note']) ?></p><?php endif; ?>
                <?php foreach ($entry['items'] ?? [] as $item) : ?>
                    <div class="time-record">
                        <strong>Bảng công đã lưu · <?= h($item['shift_name'] ?: '—') ?></strong>
                        <?= $this->element('Portal/time_fields', [
                            'values' => $item + ['kind' => $types[$item['workday_type']] ?? null],
                            'labels' => [
                                'kind' => 'Loại ngày', 'first_time_in' => 'Giờ vào', 'last_time_out' => 'Giờ ra',
                                'work_hours' => 'Giờ làm', 'work_paid_hours' => 'Giờ hưởng lương',
                                'formula' => 'Công sau công thức ngày', 'leave' => 'Loại nghỉ',
                                'paid_leave_hours' => 'Nghỉ có lương (giờ)', 'un_paid_leave_hours' => 'Nghỉ không lương (giờ)',
                            ] + $minutes,
                        ]) ?>
                        <?php foreach ($item['overtime'] as $slot) : ?>
                            <p>Tăng ca · <?= h($slot['type']) ?> · <?= h($slot['hours'] ?? '—') ?> giờ</p>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <?= $this->element('Portal/duty', ['day' => $entry, 'plansOnly' => false]) ?>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
